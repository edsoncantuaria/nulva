<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\PaymentEvent;
use App\Models\User;
use App\Services\Reconciler;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReconciliationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $events = $user->paymentEvents()->with(['charge', 'installment'])->orderByDesc('received_at')->orderByDesc('id')->limit(50)->get();

        $todayEvents = $events->filter(fn (PaymentEvent $e) => $e->received_at->isToday());
        $expected = (int) $user->charges()->withStatusNow('pagas')->where('paid_at', '>=', Carbon::today())->sum('amount_cents');
        $received = (int) $todayEvents->sum('amount_cents');

        return view('reconciliation.index', [
            'events' => $events,
            'expected' => $expected,
            'received' => $received,
            'pendingCount' => $events->where('result', PaymentEvent::DIFFERENT)->count() + $events->where('result', PaymentEvent::UNKNOWN)->count(),
        ]);
    }

    public function accept(Request $request, PaymentEvent $event, Reconciler $reconciler): RedirectResponse
    {
        abort_unless($event->user_id === $request->user()->id, 404);
        $ok = $reconciler->acceptDifference($event);
        if (! $ok) {
            return back()->with('toast', 'Este recebimento não pode mais ser aceito.');
        }

        $charge = $event->charge?->fresh();
        $msg = $charge !== null && $charge->status === Charge::PAID
            ? 'Diferença aceita: cobrança quitada.'
            : 'Diferença aceita como pagamento parcial. Saldo restante atualizado.';

        return back()->with('toast', $msg);
    }

    public function received(Request $request): View
    {
        [$period, $query] = $this->paidQuery($request);
        $total = (int) (clone $query)->sum('paid_amount_cents');
        $count = (clone $query)->count();
        $charges = (clone $query)->limit(500)->get();

        return view('reconciliation.received', [
            'period' => $period,
            'groups' => $charges->groupBy(fn (Charge $c) => $c->paid_at?->toDateString()),
            'total' => $total,
            'count' => $count,
            'average' => $count > 0 ? intdiv($total, $count) : 0,
            'truncated' => $count > $charges->count(),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        [$period, $query] = $this->paidQuery($request);
        $name = 'nulva-recebidos-'.$period.'-'.now()->format('Ymd').'.csv';

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Código', 'Pagador', 'Descrição', 'Valor esperado', 'Valor recebido', 'Pago em', 'Origem', 'txid'], ';');
            $query->each(function (Charge $c) use ($out) {
                fputcsv($out, array_map($this->csvSafe(...), [
                    $c->code(), $c->payer_name, $c->description,
                    number_format($c->amount_cents / 100, 2, ',', ''),
                    number_format(((int) $c->paid_amount_cents) / 100, 2, ',', ''),
                    $c->paid_at?->format('d/m/Y H:i') ?? '', $c->paid_via === 'webhook' ? 'aviso do banco' : 'simulação', $c->txid,
                ]), ';');
            });
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutraliza fórmulas de planilha (=, +, -, @) vindas de texto digitado pelo usuário. */
    private function csvSafe(string $value): string
    {
        return $value !== '' && str_contains('=+-@', $value[0]) ? "'".$value : $value;
    }

    /** @return array{string, HasMany<Charge, User>} */
    private function paidQuery(Request $request): array
    {
        $period = in_array($request->query('periodo'), ['passado', 'tudo'], true) ? (string) $request->query('periodo') : 'mes';
        $query = $request->user()->charges()
            ->whereIn('status', [Charge::PAID, Charge::PARTIAL])
            ->where('paid_amount_cents', '>', 0)
            ->orderByDesc('paid_at');
        if ($period === 'mes') {
            $query->where('paid_at', '>=', Carbon::now()->startOfMonth());
        } elseif ($period === 'passado') {
            $query->whereBetween('paid_at', [Carbon::now()->subMonthNoOverflow()->startOfMonth(), Carbon::now()->startOfMonth()]);
        }

        return [$period, $query];
    }
}
