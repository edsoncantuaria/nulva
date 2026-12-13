@extends('layouts.app')
@section('title', 'Recebidos')
@section('content')
@php use App\Support\Money; @endphp
<div class="flex flex-wrap items-center justify-between gap-3">
    <h1 class="page-title">Recebidos</h1>
    <div class="flex flex-wrap items-center gap-2">
        <nav aria-label="Período" class="inline-flex max-w-full gap-0.5 overflow-x-auto rounded-sm bg-muted p-1">
            @foreach (['mes' => 'Este mês', 'passado' => 'Mês passado', 'tudo' => 'Tudo'] as $key => $label)
                <a href="{{ route('received', ['periodo' => $key]) }}" @if ($period === $key) aria-current="page" @endif class="inline-flex min-h-11 shrink-0 items-center rounded-sm px-3.5 text-sm font-semibold {{ $period === $key ? 'bg-card text-foreground shadow-sm' : 'text-muted-foreground hover:text-foreground' }}">{{ $label }}</a>
            @endforeach
        </nav>
        <a href="{{ route('received.csv', ['periodo' => $period]) }}" class="btn btn-outline h-11">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Exportar CSV</a>
    </div>
</div>

<dl class="ficha mt-6 grid divide-y-2 divide-dashed divide-border sm:grid-cols-3 sm:divide-x-2 sm:divide-y-0">
    <div class="px-5 py-4"><dt class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-muted-foreground">Recebido no período</dt><dd class="money mt-1.5 text-3xl text-success">{{ Money::format($total) }}</dd></div>
    <div class="px-5 py-4"><dt class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-muted-foreground">Pagamentos</dt><dd class="money mt-1.5 text-3xl">{{ $count }}</dd></div>
    <div class="px-5 py-4"><dt class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-muted-foreground">Ticket médio</dt><dd class="money mt-1.5 text-3xl">{{ Money::format($average) }}</dd></div>
</dl>

@if ($groups->isEmpty())
    <div class="mt-6 rounded-lg border border-dashed border-input bg-card p-10 text-center">
        <p class="text-lg font-semibold">{{ $period === 'tudo' ? 'Nada recebido ainda.' : 'Nada recebido neste período.' }}</p>
        <p class="mt-1 text-muted-foreground">{{ $period === 'tudo' ? 'Quando uma cobrança for paga, ela aparece aqui com o recibo.' : 'Mude o período ou veja tudo.' }}</p>
        <a href="{{ $period === 'tudo' ? route('charges.create') : route('received', ['periodo' => 'tudo']) }}" class="btn btn-primary mt-5">{{ $period === 'tudo' ? 'Gerar cobrança' : 'Ver tudo' }}</a>
    </div>
@else
    <div class="mt-6 rounded-lg border border-border bg-card" style="box-shadow: var(--shadow-card)">
        @foreach ($groups as $day => $items)
            @php $d = \Illuminate\Support\Carbon::parse($day); @endphp
            <h2 class="flex items-center justify-between border-b border-border bg-muted px-5 py-2.5 font-mono text-xs font-bold uppercase tracking-wider {{ ! $loop->first ? 'border-t' : 'rounded-t-lg' }}">
                <span>{{ $d->isToday() ? 'Hoje · ' : '' }}{{ $d->translatedFormat('d M Y') }}</span><span>{{ Money::format((int) $items->sum('paid_amount_cents')) }}</span>
            </h2>
            <ul class="divide-y divide-border">
                @foreach ($items as $c)
                    <li class="flex flex-wrap items-center gap-x-4 gap-y-2 px-5 py-3.5">
                        <span class="w-16 font-mono text-xs font-bold text-muted-foreground">{{ $c->code() }}</span>
                        <span class="min-w-0 flex-1"><span class="block font-semibold">{{ $c->payer_name }}</span><span class="block truncate text-sm text-muted-foreground">{{ $c->description }}</span></span>
                        <span class="font-mono text-xs text-muted-foreground">{{ $c->paid_at->format('H:i') }}</span>
                        <span class="money w-28 text-right text-xl text-success">{{ Money::format((int) $c->paid_amount_cents) }}</span>
                        <span class="flex items-center gap-1.5">
                            @if ($c->status === 'paga')
                                <a href="{{ route('public.recibo', $c->public_token) }}" target="_blank" rel="noopener" class="btn btn-outline h-9 min-h-0 px-3">Recibo<span class="sr-only"> de {{ $c->code() }}</span></a>
                                <x-menu label="Mais ações de {{ $c->code() }}">
                                    <a role="menuitem" href="{{ route('public.recibo.pdf', $c->public_token) }}" class="menu-item">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar PDF<span class="sr-only"> de {{ $c->code() }}</span></a>
                                </x-menu>
                            @else
                                <a href="{{ route('charges.show', $c) }}" class="btn btn-outline h-11 px-3">Parcial · ver ficha</a>
                            @endif
                        </span>
                    </li>
                @endforeach
            </ul>
        @endforeach
        <p class="flex justify-between border-t border-border px-5 py-3 text-sm text-muted-foreground"><span>{{ $truncated ? 'Exibindo os 500 mais recentes. Exporte o CSV para o período completo.' : 'Exibindo '.$count.' '.($count === 1 ? 'recebimento' : 'recebimentos').' no período.' }}</span></p>
    </div>
@endif
@endsection
