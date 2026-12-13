<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\User;
use App\Services\ChargeService;
use App\Services\Reconciler;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ChargeController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('filtro'), ['abertas', 'pagas', 'vencidas'], true) ? (string) $request->query('filtro') : 'todas';
        $q = trim((string) $request->query('q', ''));
        $user = $request->user();

        $charges = $user->charges()
            ->with('installments')
            ->withStatusNow($filter)
            ->when($q !== '', fn ($query) => $query->where(fn ($w) => $w
                ->where('payer_name', 'like', "%{$q}%")
                ->orWhere('description', 'like', "%{$q}%")))
            ->orderByDesc('seq')
            ->paginate(15)
            ->withQueryString();

        $remainingSum = fn (string $f): int => (int) $user->charges()
            ->withStatusNow($f)
            ->selectRaw('COALESCE(SUM(MAX(0, amount_cents - COALESCE(paid_amount_cents, 0))), 0) as total')
            ->value('total');
        $count = fn (string $f) => $user->charges()->withStatusNow($f)->count();

        $today = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();

        return view('charges.index', [
            'charges' => $charges,
            'filter' => $filter,
            'q' => $q,
            'totals' => [
                'open' => ['cents' => $remainingSum('abertas'), 'count' => $count('abertas')],
                'overdue' => ['cents' => $remainingSum('vencidas'), 'count' => $count('vencidas')],
                'paidToday' => $this->receivedTotalsSince($user, $today),
                'month' => $this->receivedTotalsSince($user, $monthStart)['cents'],
            ],
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('charges.index', ['nova' => 1]);
    }

    public function store(Request $request, ChargeService $service): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'string', 'max:20'],
            'description' => ['required', 'string', 'max:140'],
            'payer_name' => ['required', 'string', 'max:100'],
            'payer_contact' => ['nullable', 'string', 'max:120'],
            'due_on' => ['required', 'date', 'after_or_equal:today'],
            'payment_mode' => ['nullable', 'in:avista,parcelado'],
            'installments_count' => ['nullable', 'integer', 'min:1', 'max:12'],
        ], [
            'due_on.after_or_equal' => 'O vencimento não pode ser anterior a hoje.',
            'installments_count.min' => 'Informe entre 2 e 12 parcelas.',
            'installments_count.max' => 'O limite é de 12 parcelas.',
        ]);

        $cents = Money::parse($data['amount']);
        if ($cents === null || $cents < 100 || $cents > 99_999_999) {
            throw ValidationException::withMessages(['amount' => 'Informe um valor entre R$ 1,00 e R$ 999.999,99.']);
        }

        $mode = $data['payment_mode'] ?? 'avista';
        $installmentsCount = $mode === 'parcelado' ? (int) ($data['installments_count'] ?? 2) : 1;
        if ($mode === 'parcelado' && ($installmentsCount < 2 || $installmentsCount > 12)) {
            throw ValidationException::withMessages(['installments_count' => 'Escolha entre 2 e 12 parcelas.']);
        }
        if ($installmentsCount > 1 && $cents < $installmentsCount * 100) {
            throw ValidationException::withMessages(['amount' => 'O valor precisa dar ao menos R$ 1,00 por parcela.']);
        }

        $charge = $service->create($request->user(), [
            'amount_cents' => $cents,
            'description' => $data['description'],
            'payer_name' => $data['payer_name'],
            'payer_contact' => $data['payer_contact'] ?? null,
            'due_on' => $data['due_on'],
            'installments_count' => $installmentsCount,
        ]);

        return redirect()->route('charges.show', $charge)->with('toast', "Ficha {$charge->code()} gerada.");
    }

    public function show(Request $request, Charge $charge): View
    {
        $this->authorizeOwner($request, $charge);
        $charge->load([
            'user',
            'events',
            'installments',
            'payments' => fn ($q) => $q->where('status', ChargePayment::PAID)->with('installment')->orderByDesc('paid_at')->orderByDesc('id'),
        ]);

        return view('charges.show', ['charge' => $charge]);
    }

    public function destroy(Request $request, Charge $charge): RedirectResponse
    {
        $this->authorizeOwner($request, $charge);
        if ($charge->status === Charge::PAID || $charge->paidCents() > 0) {
            return back()->withErrors(['charge' => 'Cobrança paga não pode ser apagada.']);
        }
        $code = $charge->code();
        $charge->delete();

        return redirect()->route('charges.index')->with('toast', "Cobrança {$code} apagada.");
    }

    /** Botão "Simular pagamento (demo)": mesmo caminho do webhook, valor exato ou divergente. */
    public function simulate(Request $request, Charge $charge, Reconciler $reconciler): RedirectResponse
    {
        abort_unless(config('nulva.demo'), 404);
        $this->authorizeOwner($request, $charge);

        $remaining = $charge->remainingCents() ?: $charge->amount_cents;
        $cents = $request->boolean('diferente') ? max(100, intdiv($remaining, 2)) : $remaining;
        $reconciler->apply($request->user(), [
            'event_id' => 'demo-'.bin2hex(random_bytes(8)),
            'txid' => $charge->txid,
            'amount_cents' => $cents,
            'payer_name' => $charge->payer_name,
        ], 'demo');

        return redirect()->route('charges.show', $charge)->with('toast', $request->boolean('diferente')
            ? 'Pagamento de valor diferente simulado. Confira em Conferência.'
            : 'Pagamento simulado (demo). Nenhum dinheiro real.');
    }

    /** Simula pagamento de uma parcela específica (demo). */
    public function simulateInstallment(Request $request, Charge $charge, int $number, Reconciler $reconciler): RedirectResponse
    {
        abort_unless(config('nulva.demo'), 404);
        $this->authorizeOwner($request, $charge);

        $installment = $charge->installments()->where('number', $number)->firstOrFail();
        $remaining = $installment->remainingCents() ?: $installment->amount_cents;
        $cents = $request->boolean('diferente') ? max(100, intdiv($remaining, 2)) : $remaining;

        $reconciler->apply($request->user(), [
            'event_id' => 'demo-'.bin2hex(random_bytes(8)),
            'txid' => $installment->txid,
            'amount_cents' => $cents,
            'payer_name' => $charge->payer_name,
        ], 'demo');

        return redirect()->route('charges.show', $charge)->with('toast', $request->boolean('diferente')
            ? "Valor diferente simulado na parcela {$number}. Confira em Conferência."
            : "Parcela {$number}/{$charge->installments_count} marcada como paga (demo).");
    }

    /** Nova ficha com os mesmos dados (valor, parcelas, descrição, pagador), vencendo em 7 dias. */
    public function duplicate(Request $request, Charge $charge, ChargeService $service): RedirectResponse
    {
        $this->authorizeOwner($request, $charge);
        $copy = $service->create($request->user(), [
            'amount_cents' => $charge->amount_cents,
            'description' => $charge->description,
            'payer_name' => $charge->payer_name,
            'payer_contact' => $charge->payer_contact,
            'due_on' => Carbon::today()->addDays(7)->toDateString(),
            'installments_count' => $charge->installments_count,
        ]);

        return redirect()->route('charges.show', $copy)->with('toast', "Ficha {$copy->code()} criada a partir de {$charge->code()}, vencendo em 7 dias.");
    }

    /** @return array{cents:int, count:int} */
    private function receivedTotalsSince(User $user, Carbon $since): array
    {
        $paymentsCents = (int) ChargePayment::query()
            ->where('status', ChargePayment::PAID)
            ->where('paid_at', '>=', $since)
            ->whereHas('charge', fn ($q) => $q->where('user_id', $user->id))
            ->sum('amount_cents');
        $paymentsCount = ChargePayment::query()
            ->where('status', ChargePayment::PAID)
            ->where('paid_at', '>=', $since)
            ->whereHas('charge', fn ($q) => $q->where('user_id', $user->id))
            ->count();

        // Retrocompatibilidade para cobranças marcadas como pagas diretamente sem ChargePayment.
        $directQuery = $user->charges()
            ->whereIn('status', [Charge::PAID, Charge::PARTIAL])
            ->where('paid_at', '>=', $since)
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', ChargePayment::PAID));

        $directCents = (int) (clone $directQuery)->sum('paid_amount_cents');
        $directCount = (clone $directQuery)->count();

        return [
            'cents' => $paymentsCents + $directCents,
            'count' => $paymentsCount + $directCount,
        ];
    }

    private function authorizeOwner(Request $request, Charge $charge): void
    {
        abort_unless($charge->user_id === $request->user()->id, 404);
    }
}
