@extends('layouts.app')
@section('title', 'Cobranças')
@section('content')
@php
    use App\Support\Money;
    $badgeMap = ['aberta' => 'open', 'parcial' => 'partial', 'paga' => 'paid', 'expirada' => 'expired'];
@endphp
<div class="flex items-center justify-between gap-3">
    <h1 class="page-title">Cobranças</h1>
    <a href="{{ route('charges.create') }}" @click.prevent="$dispatch('open-charge-modal')" x-data class="btn btn-primary max-lg:hidden">@include('partials.icon', ['name' => 'plus', 'class' => 'size-4']) Nova cobrança</a>
</div>

<div class="mt-4 flex flex-wrap items-center gap-x-5 gap-y-2 text-[13px] text-muted-foreground">
    @if ($totals['overdue']['count'] > 0)
        <a href="{{ route('charges.index', ['filtro' => 'vencidas']) }}" class="kpi-alert" @if ($filter === 'vencidas') aria-current="page" @endif>
            Vencidas · {{ $totals['overdue']['count'] }} <span class="money">{{ Money::format($totals['overdue']['cents']) }}</span>
        </a>
    @endif
    <p>Em aberto <span class="money text-foreground">{{ Money::format($totals['open']['cents']) }}</span> · {{ $totals['open']['count'] }}</p>
    <p>Pagas hoje <span class="money text-success">{{ Money::format($totals['paidToday']['cents']) }}</span> · {{ $totals['paidToday']['count'] }}</p>
    <p>Recebido no mês <span class="money text-success">{{ Money::format($totals['month']) }}</span></p>
</div>

<div class="mt-6 flex flex-wrap items-center justify-between gap-3">
    <nav aria-label="Filtrar cobranças" class="inline-flex max-w-full gap-0.5 overflow-x-auto rounded-sm bg-muted p-1">
        @foreach (['todas' => 'Todas', 'abertas' => 'Abertas', 'pagas' => 'Pagas', 'vencidas' => 'Vencidas'] as $key => $label)
            <a href="{{ route('charges.index', array_filter(['filtro' => $key === 'todas' ? null : $key, 'q' => $q])) }}" @if ($filter === $key) aria-current="page" @endif
               class="inline-flex min-h-11 shrink-0 items-center rounded-sm px-3.5 text-sm font-semibold {{ $filter === $key ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">{{ $label }}</a>
        @endforeach
    </nav>
    <form method="GET" action="{{ route('charges.index') }}" role="search" class="flex w-full gap-2 sm:w-auto">
        @if ($filter !== 'todas')<input type="hidden" name="filtro" value="{{ $filter }}">@endif
        <label for="q" class="sr-only">Buscar por nome ou descrição</label>
        <input id="q" name="q" value="{{ $q }}" placeholder="Buscar por nome ou descrição" class="field h-11 w-full sm:w-72">
        <button class="btn btn-outline" aria-label="Buscar">@include('partials.icon', ['name' => 'search', 'class' => 'size-4'])</button>
    </form>
</div>

@if ($charges->isEmpty())
    <div class="mt-6 rounded-lg border border-dashed border-input bg-card p-10 text-center">
        <p class="text-lg font-semibold">{{ $q !== '' || $filter !== 'todas' ? 'Nenhuma cobrança nesse filtro.' : 'Nenhuma cobrança ainda.' }}</p>
        <p class="mt-1 text-muted-foreground">{{ $q !== '' || $filter !== 'todas' ? 'Limpe o filtro para ver todas.' : 'Gere a primeira ficha e mostre o QR ao pagador.' }}</p>
        @if ($q === '' && $filter === 'todas')<a href="{{ route('charges.create') }}" @click.prevent="$dispatch('open-charge-modal')" x-data class="btn btn-primary mt-5">Gerar primeira cobrança</a>@endif
    </div>
@else
    <div class="mt-4 hidden overflow-hidden rounded-lg border border-border bg-card md:block" style="box-shadow: var(--shadow-card)">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Lista de cobranças</caption>
            <thead class="border-b border-border bg-sheet text-muted-foreground"><tr>
                <th scope="col" class="px-4 py-3 font-mono text-[11px] font-bold uppercase tracking-[0.12em]">Código</th><th scope="col" class="px-4 py-3 font-mono text-[11px] font-bold uppercase tracking-[0.12em]">Pagador</th><th scope="col" class="px-4 py-3 font-mono text-[11px] font-bold uppercase tracking-[0.12em]">Descrição</th>
                <th scope="col" class="px-4 py-3 text-right font-mono text-[11px] font-bold uppercase tracking-[0.12em]">Valor</th><th scope="col" class="px-4 py-3 font-mono text-[11px] font-bold uppercase tracking-[0.12em]">Vencimento</th><th scope="col" class="px-4 py-3 font-mono text-[11px] font-bold uppercase tracking-[0.12em]">Status</th><th scope="col" class="px-4 py-3"><span class="sr-only">Ação</span></th>
            </tr></thead>
            <tbody>
            @foreach ($charges as $c)
                @php
                    $s = $c->statusNow();
                    $paidInst = $c->isInstallment() ? $c->installments->where('status', 'paga')->count() : 0;
                @endphp
                <tr class="border-b border-border last:border-0 hover:bg-sheet">
                    <td class="px-4 py-3 font-mono text-xs font-bold">{{ $c->code() }}</td>
                    <td class="px-4 py-3 font-medium">{{ $c->payer_name }}</td>
                    <td class="px-4 py-3 text-muted-foreground">
                        {{ $c->description }}
                        @if ($c->isInstallment())
                            <span class="ml-1.5 font-mono text-[11px] text-foreground">{{ $paidInst }}/{{ $c->installments_count }}x</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-right">
                        <span class="money block">{{ $c->amount() }}</span>
                        @if ($c->paidCents() > 0 && $c->remainingCents() > 0)
                            <span class="block whitespace-nowrap font-mono text-[11px] text-muted-foreground">Pago {{ Money::format($c->paidCents()) }}</span>
                            <span class="block whitespace-nowrap font-mono text-[11px] text-muted-foreground">Falta {{ Money::format($c->remainingCents()) }}</span>
                        @endif
                    </td>
                    <td class="px-4 py-3">{{ $c->due_on->isToday() ? 'Hoje' : $c->due_on->format('d/m/Y') }}</td>
                    <td class="px-4 py-3">@if ($s === 'paga')<span class="badge badge-stamp">@include('partials.icon', ['name' => 'tick', 'class' => 'size-3']) Quitado</span>@else<span class="badge badge-{{ $badgeMap[$s] }}"><span class="dot" aria-hidden="true"></span>{{ $c->statusLabel() }}</span>@endif</td>
                    <td class="whitespace-nowrap px-4 py-3 text-right"><a href="{{ route('charges.show', $c) }}" class="font-semibold underline underline-offset-4 hover:text-success">Abrir ficha<span class="sr-only"> {{ $c->code() }}</span></a></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <ul class="mt-4 grid gap-3 md:hidden">
        @foreach ($charges as $c)
            @php $s = $c->statusNow(); @endphp
            <li><a href="{{ route('charges.show', $c) }}" class="block rounded-lg border border-border bg-card p-4" style="box-shadow: var(--shadow-card)">
                <span class="flex items-center justify-between gap-2 pb-3"><span class="font-mono text-xs font-bold">{{ $c->code() }}@if ($c->isInstallment()) · {{ $c->installments_count }}x @endif</span>@if ($s === 'paga')<span class="badge badge-stamp">@include('partials.icon', ['name' => 'tick', 'class' => 'size-3']) Quitado</span>@else<span class="badge badge-{{ $badgeMap[$s] }}"><span class="dot" aria-hidden="true"></span>{{ $c->statusLabel() }}</span>@endif</span>
                <span class="block border-t border-border pt-3">
                    <span class="money block text-3xl {{ $s === 'paga' ? 'text-success' : ($s === 'expirada' ? 'text-destructive' : '') }}">{{ $c->amount() }}</span>
                    @if ($c->paidCents() > 0 && $c->remainingCents() > 0)
                        <span class="mt-1 block font-mono text-xs text-primary">Pago {{ Money::format($c->paidCents()) }} · Falta {{ Money::format($c->remainingCents()) }}</span>
                    @endif
                    <span class="mt-1 block font-medium">{{ $c->payer_name }} · {{ $c->description }}</span>
                    <span class="mt-1 block font-mono text-xs text-muted-foreground">{{ $s === 'paga' ? 'Pago em '.$c->paid_at?->format('d/m H:i') : ($s === 'expirada' ? 'Venceu em ' : 'Vencimento: ').($s === 'paga' ? '' : ($c->due_on->isToday() ? 'hoje' : $c->due_on->format('d/m/Y'))) }}</span>
                </span>
            </a></li>
        @endforeach
    </ul>
    <div class="mt-4">{{ $charges->links() }}</div>
@endif
@include('charges._modal')
@endsection
