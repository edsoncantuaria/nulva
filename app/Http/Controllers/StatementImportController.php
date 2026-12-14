<?php

namespace App\Http\Controllers;

use App\Services\Statement\StatementImportService;
use App\Support\Money;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatementImportController extends Controller
{
    public function form(): View
    {
        return view('reconciliation.import');
    }

    public function preview(Request $request, StatementImportService $import): RedirectResponse
    {
        $request->validate([
            'statement' => ['required', 'file', 'max:2048'],
            'tolerance_days' => ['nullable', 'integer', 'min:0', 'max:60'],
            'tolerance_amount' => ['nullable', 'string', 'max:20'],
        ], [
            'tolerance_days.integer' => 'A tolerância de data precisa ser um número de dias.',
            'tolerance_days.min' => 'A tolerância de data não pode ser negativa.',
            'tolerance_days.max' => 'A tolerância de data vai até 60 dias.',
            'statement.required' => 'Escolha um arquivo de extrato para importar.',
            'statement.file' => 'O envio do arquivo falhou. Tente de novo.',
            'statement.max' => 'O arquivo é grande demais. O limite é 2 MB.',
        ]);

        $toleranceCents = 0;
        $toleranceAmount = trim((string) $request->input('tolerance_amount', ''));
        if ($toleranceAmount !== '') {
            $parsed = Money::parse($toleranceAmount);
            if ($parsed === null || $parsed > 100000) {
                return back()->withInput()->withErrors(['tolerance_amount' => 'Informe a tolerância de valor em reais, por exemplo 1,00 (máximo R$ 1.000,00).']);
            }
            $toleranceCents = $parsed;
        }

        /** @var UploadedFile $file */
        $file = $request->file('statement');
        try {
            $preview = $import->buildPreview($request->user(), $file, (int) $request->input('tolerance_days', 5), $toleranceCents);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['statement' => $e->getMessage()]);
        } catch (\Throwable) {
            return back()->withInput()->withErrors(['statement' => 'Não foi possível ler o arquivo. Confira se é um extrato OFX ou CSV válido.']);
        }

        $request->session()->put(StatementImportService::SESSION_KEY, $preview);

        return redirect()->route('statement.show');
    }

    public function show(Request $request): View|RedirectResponse
    {
        $preview = $request->session()->get(StatementImportService::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'Envie um extrato para ver a prévia.');
        }

        return view('reconciliation.preview', [
            'preview' => $preview,
            'lines' => $preview['lines'],
            'summary' => $preview['summary'],
            'report' => $preview['report'] ?? null,
            'openCharges' => $preview['open_charges'] ?? [],
            'filename' => $preview['filename'] ?? 'extrato',
        ]);
    }

    public function apply(Request $request, StatementImportService $import): RedirectResponse
    {
        $preview = $request->session()->get(StatementImportService::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'A prévia expirou. Envie o extrato de novo.');
        }

        $toast = $import->apply(
            $request->user(),
            $preview,
            array_map('intval', (array) $request->input('lines', [])),
            (array) $request->input('choice', []),
            (array) $request->input('mark', []),
            (array) $request->input('split', []),
        );
        $request->session()->forget(StatementImportService::SESSION_KEY);

        return redirect()->route('reconciliation.index')->with('toast', $toast);
    }

    public function report(Request $request): StreamedResponse|RedirectResponse
    {
        $preview = $request->session()->get(StatementImportService::SESSION_KEY);
        if (! is_array($preview) || empty($preview['lines'])) {
            return redirect()->route('statement.form')->with('toast', 'Envie um extrato para ver o relatório.');
        }

        $labels = [
            'forte' => 'Conciliado (forte)',
            'provavel' => 'Conciliado (provável)',
            'ambiguo' => 'Ambíguo — escolher cobrança',
            'ja_importado' => 'Já importado',
            'sem_cobranca' => 'Só no banco',
        ];
        $money = fn (int $cents) => number_format($cents / 100, 2, ',', '');
        $safe = function (string $value): string {
            return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
        };

        return response()->streamDownload(function () use ($preview, $labels, $money, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Tipo', 'Data', 'Valor (R$)', 'Texto do extrato', 'Cobrança', 'Pagador', 'Vencimento'], ';');
            foreach ($preview['lines'] as $line) {
                $charge = is_array($line['charge'] ?? null) ? $line['charge'] : null;
                fputcsv($out, array_map($safe, [
                    $labels[$line['confidence']] ?? $line['confidence'],
                    Carbon::parse($line['date'])->format('d/m/Y'),
                    $money((int) $line['amount_cents']),
                    (string) ($line['memo'] ?? ''),
                    $charge['code'] ?? '',
                    $charge['payer_name'] ?? '',
                    isset($charge['due_on']) ? Carbon::parse($charge['due_on'])->format('d/m/Y') : '',
                ]), ';');
            }
            $report = $preview['report'] ?? null;
            if (is_array($report)) {
                foreach (($report['sales_only'] ?? []) as $sale) {
                    fputcsv($out, array_map($safe, [
                        'Só nas vendas (cobrança aberta sem lançamento)',
                        '',
                        $money((int) $sale['amount_cents']),
                        '',
                        $sale['code'],
                        $sale['payer_name'],
                        Carbon::parse($sale['due_on'])->format('d/m/Y'),
                    ]), ';');
                }
                fputcsv($out, [], ';');
                fputcsv($out, ['Resumo', '', 'Valor (R$)'], ';');
                fputcsv($out, ['Créditos do extrato', (string) count($preview['lines']), $money((int) $report['credits_total_cents'])], ';');
                fputcsv($out, ['Conciliados sugeridos', (string) $report['matched_count'], $money((int) $report['matched_bank_total_cents'])], ';');
                fputcsv($out, ['Só no banco', (string) $report['bank_only_count'], $money((int) $report['bank_only_total_cents'])], ';');
                fputcsv($out, ['Só nas vendas', (string) $report['sales_only_count'], $money((int) $report['sales_only_total_cents'])], ';');
                fputcsv($out, ['Cobranças abertas (total)', (string) $report['open_charges_count'], $money((int) $report['open_charges_total_cents'])], ';');
                fputcsv($out, ['Diferença total (extrato - cobranças abertas)', '', $money((int) $report['difference_cents'])], ';');
            }
            fclose($out);
        }, 'nulva-conciliacao-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function example(string $file): BinaryFileResponse
    {
        $allowed = ['exemplo.ofx' => 'exemplo.ofx', 'exemplo.csv' => 'exemplo.csv'];
        $name = $allowed[$file] ?? null;
        abort_unless($name !== null, 404);
        $path = database_path('fixtures/extratos/'.$name);
        abort_unless(is_file($path), 404);

        return response()->file($path, [
            'Content-Type' => str_ends_with($name, '.csv') ? 'text/csv; charset=UTF-8' : 'application/x-ofx',
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ]);
    }
}
