@extends('layouts.app')
@section('title', 'Prévia do extrato')
@section('content')
@php use App\Support\Money; @endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Conciliação</p>
        <h1 class="page-title">Prévia do extrato</h1>
        <p class="mt-1 text-sm text-muted-foreground">{{ $filename }}</p>
    </div>
    <div class="flex flex-wrap gap-2">
        <a href="{{ route('statement.report') }}" class="btn btn-outline">Baixar relatório CSV</a>
        <a href="{{ route('statement.form') }}" class="btn btn-outline">Enviar outro arquivo</a>
    </div>
</div>

<dl class="ficha mt-6 grid grid-cols-2 xl:grid-cols-4">
    @foreach ([['Créditos lidos', $summary['credits']], ['Débitos ignorados', $summary['debits_ignored']], ['Prontos para conferir', $summary['matchable']], ['Pedem atenção', $summary['ambiguous'] + $summary['none']]] as $i => [$label, $value])
    <div class="border-dashed border-border px-5 py-4 {{ ['', 'border-l-2', 'border-t-2 xl:border-l-2 xl:border-t-0', 'border-l-2 border-t-2 xl:border-t-0'][$i] }}">
        <dt class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-muted-foreground">{{ $label }}</dt>
        <dd class="money mt-1.5 text-3xl">{{ $value }}</dd>
    </div>
    @endforeach
</dl>

@if (!empty($report))
<section aria-labelledby="relatorio" class="ficha mt-6 overflow-hidden">
    <div class="border-b border-border px-5 py-4">
        <h2 id="relatorio" class="text-xl font-bold">Relatório da conciliação</h2>
        <p class="mt-1 text-sm text-muted-foreground">Tolerância usada: {{ $report['tolerance_days'] }} dia(s) de data e {{ Money::format($report['tolerance_cents']) }} de valor. Diferença total = créditos do extrato menos cobranças abertas.</p>
    </div>
    <dl class="grid grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['Conciliados sugeridos', $report['matched_count'], $report['matched_bank_total_cents']],
            ['Só no banco', $report['bank_only_count'], $report['bank_only_total_cents']],
            ['Só nas vendas', $report['sales_only_count'], $report['sales_only_total_cents']],
            ['Diferença total', null, $report['difference_cents']],
        ] as $i => [$label, $count, $total])
        <div class="border-dashed border-border px-5 py-4 {{ ['', 'border-l-2', 'border-t-2 xl:border-l-2 xl:border-t-0', 'border-l-2 border-t-2 xl:border-t-0'][$i] }}">
            <dt class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-muted-foreground">{{ $label }}</dt>
            <dd class="money mt-1.5 text-2xl">{{ Money::format($total) }}</dd>
            @if ($count !== null)<dd class="mt-1 text-sm text-muted-foreground">{{ $count }} {{ $count === 1 ? 'item' : 'itens' }}</dd>@endif
        </div>
        @endforeach
    </dl>
    @if ($report['sales_only_count'] > 0)
    <div class="border-t border-border px-5 py-4">
        <h3 class="font-semibold">Cobranças abertas sem lançamento no extrato</h3>
        <ul class="mt-2 space-y-1 text-sm text-muted-foreground">
            @foreach (array_slice($report['sales_only'], 0, 20) as $sale)
            <li>{{ $sale['code'] }} · {{ $sale['payer_name'] }} · {{ Money::format($sale['amount_cents']) }} · vence {{ \Carbon\Carbon::parse($sale['due_on'])->format('d/m/Y') }}</li>
            @endforeach
        </ul>
        @if ($report['sales_only_count'] > 20)<p class="mt-2 text-sm text-muted-foreground">E mais {{ $report['sales_only_count'] - 20 }} no relatório CSV.</p>@endif
    </div>
    @endif
</section>
@endif

<form method="POST" action="{{ route('statement.apply') }}" class="mt-6"
      x-data="{
        count: 0,
        total() {
            this.count = Array.from($root.querySelectorAll('input[name=\'lines[]\']:checked')).length;
            return this.count;
        },
        async confirmApply() {
            const n = this.total();
            if (n === 0) {
                window.dispatchEvent(new CustomEvent('nulva-confirm', { detail: { title: 'Nenhum lançamento selecionado', text: 'Marque ao menos um lançamento para aplicar.', confirmLabel: 'Entendi', cancelLabel: 'Fechar', resolve: () => {} } }));
                return;
            }
            const ok = await window.nulvaConfirm({
                title: 'Aplicar lançamentos selecionados?',
                text: n + (n === 1 ? ' cobrança será marcada como paga.' : ' cobranças serão marcadas como pagas.') + ' Isso não pode ser desfeito em lote.',
                confirmLabel: 'Aplicar selecionadas',
                tone: 'primary',
            });
            if (ok) $root.submit();
        }
      }" x-init="total()">
    @csrf
    <section aria-labelledby="previa" class="ficha overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-border px-5 py-4">
            <div>
                <h2 id="previa" class="text-xl font-bold">Lançamentos do extrato</h2>
                <p class="mt-1 text-sm text-muted-foreground">Forte e Provável já vêm marcados. Ambíguo precisa da sua escolha. Você também pode marcar um crédito como não é venda ou dividir um crédito entre cobranças cuja soma feche o valor. Nada é aplicado sem confirmação.</p>
            </div>
            <p class="font-mono text-xs text-muted-foreground"><span x-text="count">{{ $summary['matchable'] }}</span> selecionada(s)</p>
        </div>

        @if (count($lines) === 0)
            <div class="p-10 text-center">
                <p class="text-lg font-semibold">Nenhum crédito para conciliar.</p>
                <p class="mt-1 text-muted-foreground">O arquivo foi lido, mas não há créditos que possam ser casados com cobranças abertas.</p>
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="border-b border-border bg-sheet text-xs uppercase tracking-wider text-muted-foreground">
                        <tr>
                            <th class="px-4 py-3">Aplicar</th>
                            <th class="px-4 py-3">Data</th>
                            <th class="px-4 py-3">Valor</th>
                            <th class="px-4 py-3">Texto do extrato</th>
                            <th class="px-4 py-3">Confiança</th>
                            <th class="px-4 py-3">Cobrança sugerida</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach ($lines as $line)
                            @php
                                $confidence = $line['confidence'];
                                $badge = match ($confidence) {
                                    'forte' => 'bg-success-soft text-success',
                                    'provavel' => 'bg-success-soft text-success',
                                    'ambiguo' => 'bg-waiting-soft text-waiting-text',
                                    'ja_importado' => 'bg-muted text-muted-foreground',
                                    default => 'bg-muted text-muted-foreground',
                                };
                                $label = match ($confidence) {
                                    'forte' => 'Forte',
                                    'provavel' => 'Provável',
                                    'ambiguo' => 'Ambíguo',
                                    'ja_importado' => 'Já importado',
                                    default => 'Sem cobrança',
                                };
                                $canApply = in_array($confidence, ['forte', 'provavel', 'ambiguo'], true) || count($openCharges) >= 2;
                                $rowId = 'line-'.$line['index'];
                            @endphp
                            <tr class="align-top">
                                <td class="px-4 py-3">
                                    @if ($canApply)
                                        <input id="{{ $rowId }}" type="checkbox" name="lines[]" value="{{ $line['index'] }}" @checked($line['preselected']) @change="total()" class="mt-1 size-4 rounded border-input">
                                        <label for="{{ $rowId }}" class="sr-only">Aplicar lançamento de {{ Money::format($line['amount_cents']) }} em {{ \Carbon\Carbon::parse($line['date'])->format('d/m/Y') }}</label>
                                    @else
                                        <span class="text-muted-foreground">—</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-4 py-3 font-mono text-xs">{{ \Carbon\Carbon::parse($line['date'])->format('d/m/Y') }}</td>
                                <td class="whitespace-nowrap px-4 py-3 font-semibold">{{ Money::format($line['amount_cents']) }}</td>
                                <td class="max-w-[20rem] px-4 py-3 text-muted-foreground">
                                    <p class="break-words">{{ $line['memo'] !== '' ? $line['memo'] : '—' }}</p>
                                    @if ($line['external_id'])
                                        <p class="mt-1 break-all font-mono text-[11px]">ID: {{ $line['external_id'] }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-sm px-2.5 py-1 text-xs font-semibold {{ $badge }}">{{ $label }}</span>
                                    @if (!empty($line['reason']))
                                        <p class="mt-1 max-w-[14rem] text-xs text-muted-foreground">{{ $line['reason'] }}</p>
                                    @endif
                                    @if ($confidence !== 'ja_importado')
                                        <label for="mark-{{ $line['index'] }}" class="sr-only">Marcação manual do lançamento {{ $line['index'] + 1 }}</label>
                                        <select id="mark-{{ $line['index'] }}" name="mark[{{ $line['index'] }}]" class="field mt-2 h-11 max-w-[14rem] text-sm">
                                            <option value="">Marcação: normal</option>
                                            <option value="nao_e_venda">Não é venda</option>
                                        </select>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    @if ($confidence === 'ambiguo')
                                        <label for="choice-{{ $line['index'] }}" class="sr-only">Escolher cobrança para o lançamento {{ $line['index'] + 1 }}</label>
                                        <select id="choice-{{ $line['index'] }}" name="choice[{{ $line['index'] }}]" class="field h-11 max-w-[18rem] text-sm">
                                            <option value="">Escolha uma cobrança</option>
                                            @foreach ($line['candidates'] as $candidate)
                                                <option value="{{ $candidate['id'] }}">{{ $candidate['code'] }} · {{ $candidate['payer_name'] }} · {{ Money::format($candidate['amount_cents']) }} · vence {{ \Carbon\Carbon::parse($candidate['due_on'])->format('d/m') }}</option>
                                            @endforeach
                                        </select>
                                    @elseif (is_array($line['charge']))
                                        <p class="font-semibold">{{ $line['charge']['code'] }} · {{ $line['charge']['payer_name'] }}</p>
                                        <p class="text-xs text-muted-foreground">{{ Money::format($line['charge']['amount_cents']) }} · vence {{ \Carbon\Carbon::parse($line['charge']['due_on'])->format('d/m/Y') }}</p>
                                    @else
                                        <span class="text-muted-foreground">—</span>
                                    @endif
                                    @if (count($openCharges) >= 2 && $confidence !== 'ja_importado')
                                        <details class="mt-2 max-w-[18rem]">
                                            <summary class="cursor-pointer text-sm font-semibold">Dividir entre cobranças</summary>
                                            <p class="mt-1 text-xs text-muted-foreground">Marque duas ou mais cobranças abertas cuja soma seja {{ Money::format($line['amount_cents']) }} e marque também a caixa Aplicar desta linha.</p>
                                            <div class="mt-2 max-h-48 space-y-1 overflow-y-auto pr-1">
                                                @foreach ($openCharges as $open)
                                                <label class="flex items-start gap-2 text-xs">
                                                    <input type="checkbox" name="split[{{ $line['index'] }}][]" value="{{ $open['id'] }}" class="mt-0.5 size-4 rounded border-input">
                                                    <span>{{ $open['code'] }} · {{ $open['payer_name'] }} · {{ Money::format($open['amount_cents']) }}</span>
                                                </label>
                                                @endforeach
                                            </div>
                                        </details>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-5 py-4">
            <p class="text-sm text-muted-foreground">Só os lançamentos marcados serão aplicados. Os débitos foram ignorados.</p>
            <div class="flex gap-2">
                <a href="{{ route('statement.form') }}" class="btn btn-outline">Cancelar</a>
                <button type="button" class="btn btn-primary" @click="confirmApply()">Aplicar selecionadas</button>
            </div>
        </div>
    </section>
</form>
@endsection
