@extends('layouts.app')
@section('title', 'Conferência')
@section('content')
@php use App\Support\Money; $diff = $received - $expected; @endphp
<div class="flex flex-wrap items-end justify-between gap-3">
    <div><p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">{{ now()->translatedFormat('d \d\e F \d\e Y') }}</p><h1 class="page-title">Conferência</h1></div>
    <a href="{{ route('statement.form') }}" class="btn btn-outline">@include('partials.icon', ['name' => 'upload', 'class' => 'size-4']) Importar extrato</a>
</div>
<div class="mt-4">@include('partials.demo-notice')</div>

<div class="mt-6 grid gap-6 lg:grid-cols-[1fr_22rem] lg:items-start">
    <section aria-labelledby="receb" class="ficha overflow-hidden">
        <div class="flex items-center justify-between border-b border-border px-5 py-4"><h2 id="receb" class="text-xl font-bold">Recebimentos a conferir</h2><span class="font-mono text-xs text-muted-foreground">{{ $events->count() }} eventos</span></div>
        @forelse ($events as $e)
            @php $ok = in_array($e->result, ['casou', 'aceito']); $warn = $e->result === 'valor_diferente'; @endphp
            <div class="border-b border-border px-5 py-4 last:border-0">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <p class="money text-2xl">{{ Money::format($e->amount_cents) }}</p>
                        <p class="text-sm text-muted-foreground">{{ $e->received_at->format('d/m H:i') }} · {{ $e->payer_name ?: 'Pagador não informado' }} · {{ $e->source === 'webhook' ? 'aviso do banco' : 'simulação' }}</p>
                        <p class="mt-1 break-all font-mono text-xs text-muted-foreground">{{ $e->txid }}</p>
                    </div>
                    @php
                        $targetRemaining = $e->installment ? $e->installment->remainingCents() : ($e->charge ? $e->charge->remainingCents() : 0);
                        $targetLabel = $e->charge ? $e->charge->code().($e->installment ? ' · Parcela '.$e->installment->number.'/'.$e->charge->installments_count : '') : '';
                        $willQuit = $e->amount_cents >= $targetRemaining;
                    @endphp
                    <div class="flex max-w-full flex-col items-start gap-1.5 sm:items-end">
                        <p class="badge {{ $ok ? 'badge-paid' : ($warn ? 'badge-open' : 'badge-unmatched') }}"><span class="dot" aria-hidden="true"></span>{{ $e->resultLabel() }}</p>
                        @if ($targetLabel !== '')
                            <p class="font-mono text-xs font-bold">{{ $targetLabel }}</p>
                        @endif
                        @if ($warn && $e->charge)
                            <p class="text-sm text-waiting-text">Esperado {{ Money::format($e->installment ? $e->installment->amount_cents : $e->charge->amount_cents) }}, recebido {{ Money::format($e->amount_cents) }}</p>
                        @endif
                    </div>
                </div>
                @if ($warn && $e->charge && $e->charge->status !== 'paga' && (! $e->installment || $e->installment->status !== 'paga'))
                    <form method="POST" action="{{ route('reconciliation.accept', $e) }}" class="mt-3"
                          data-confirm="Aceitar {{ Money::format($e->amount_cents) }} em {{ $targetLabel }}?"
                          data-confirm-text="{{ $willQuit ? 'O valor atinge o saldo restante e quita a cobrança.' : 'Como o valor é menor que o restante ('.Money::format($targetRemaining).'), será registrado como pagamento parcial.' }}"
                          data-confirm-label="Aceitar diferença">@csrf
                        <button class="btn btn-outline h-11">Aceitar diferença</button>
                    </form>
                @endif
            </div>
        @empty
            <div class="p-10 text-center"><p class="text-lg font-semibold">Nenhum recebimento ainda.</p><p class="mt-1 text-muted-foreground">Abra uma cobrança e use "Simular pagamento (demo)", ou envie um aviso assinado para o webhook.</p></div>
        @endforelse
    </section>

    <div class="space-y-6">
        <section aria-labelledby="resumo" class="ficha overflow-hidden">
            <div class="flex justify-between border-b border-border px-5 py-4"><h2 id="resumo" class="text-xl font-bold">Resumo do dia</h2></div>
            <dl class="space-y-2 px-5 py-4 text-sm">
                <div class="flex justify-between"><dt class="text-muted-foreground">Esperado nas cobranças pagas</dt><dd class="font-semibold">{{ Money::format($expected) }}</dd></div>
                <div class="flex justify-between"><dt class="text-muted-foreground">Total recebido hoje</dt><dd class="font-semibold">{{ Money::format($received) }}</dd></div>
            </dl>
            <div class="border-t border-border px-5 py-4">
                <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Diferença</p>
                <p class="money text-4xl {{ $diff === 0 ? 'text-success' : '' }}">{{ ($diff > 0 ? '+ ' : ($diff < 0 ? '- ' : '')).Money::format(abs($diff)) }}</p>
                <p class="mt-1 text-sm text-muted-foreground">{{ $pendingCount }} {{ $pendingCount === 1 ? 'recebimento pede' : 'recebimentos pedem' }} atenção.</p>
            </div>
        </section>
    </div>
</div>
@endsection
