<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>@yield('title') · Nulva</title>
</head>
<body class="min-h-screen lg:pl-64">
@php
    $nav = [
        ['charges.index', 'Cobranças', 'receipt', 'cobrancas*'],
        ['received', 'Recebidos', 'cash', 'recebidos'],
        ['reconciliation.index', 'Conferência', 'check', 'conferencia*'],
        ['settings.edit', 'Configurações', 'cog', 'configuracoes*'],
    ];
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[70] focus:rounded-md focus:bg-card focus:px-3 focus:py-2 focus:text-foreground">Pular para o conteúdo</a>

<aside class="on-field fixed inset-y-0 left-0 z-30 hidden w-64 flex-col bg-field-deep px-4 py-6 text-field-ink lg:flex" aria-label="Menu principal">
    <a href="{{ route('charges.index') }}" class="flex items-center gap-3 px-2">
        @if (auth()->user()->merchant_logo)<img src="{{ auth()->user()->merchant_logo }}" alt="" class="size-9 rounded-md object-cover" width="36" height="36">@else<img src="/brand/mark-dark.svg" alt="" class="size-9" width="36" height="36">@endif
        <span class="leading-tight"><span class="block font-display text-xl font-bold tracking-tight">Nulva</span><span class="block text-xs text-field-muted">{{ auth()->user()->merchant_name }}</span></span>
    </a>
    <nav class="mt-8 flex flex-col gap-1">
        @foreach ($nav as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
               class="flex h-11 items-center gap-3 text-[15px] {{ request()->is($pattern) ? '-mr-4 rounded-l-md bg-sheet pl-3 font-bold text-foreground' : 'rounded-md px-3 font-medium text-field-muted hover:bg-background' }}">
                @include('partials.icon', ['name' => $icon]) {{ $label }}
            </a>
        @endforeach
    </nav>
    <div class="mt-auto border-t border-field-muted/30 pt-4">
        <p class="truncate px-2 text-sm font-semibold">{{ auth()->user()->name }}</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-2">@csrf
            <button class="flex h-11 w-full items-center gap-2 rounded-md px-2 text-sm text-field-muted hover:bg-background">@include('partials.icon', ['name' => 'out', 'class' => 'size-4']) Sair</button>
        </form>
    </div>
</aside>

<header class="on-field sticky top-0 z-20 flex items-center justify-between bg-field-deep px-4 py-3 text-field-ink lg:hidden">
    <a href="{{ route('charges.index') }}" class="flex items-center gap-2"><img src="/brand/mark-dark.svg" alt="" class="size-8" width="32" height="32"><span class="font-display text-lg font-bold tracking-tight">Nulva</span></a>
    <span class="rounded-[4px] border border-field-muted px-2 py-0.5 font-mono text-[11px] font-bold tracking-wider text-field-muted">DEMO</span>
</header>

<main id="conteudo" class="sheet min-h-[calc(100vh-3.5rem)] rounded-t-lg px-4 pb-28 pt-6 lg:mr-4 lg:mt-4 lg:min-h-[calc(100vh-1rem)] lg:px-10 lg:pb-12 lg:pt-10">
    <div class="mx-auto max-w-6xl">
        @yield('content')
    </div>
</main>

@if (request()->routeIs('charges.index'))
    <a href="{{ route('charges.create') }}" class="btn btn-primary fixed bottom-20 right-4 z-30 h-12 px-5 text-base lg:hidden">@include('partials.icon', ['name' => 'plus', 'class' => 'size-5']) Nova cobrança</a>
@endif

<nav class="on-field fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 bg-field-deep text-field-ink lg:hidden" aria-label="Menu principal">
    @foreach ($nav as [$route, $label, $icon, $pattern])
        <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
           class="flex min-h-14 flex-col items-center justify-center gap-0.5 border-t-[3px] py-2 text-[11px] {{ request()->is($pattern) ? 'border-field-ink font-bold text-field-ink' : 'border-transparent text-field-muted' }}">
            @include('partials.icon', ['name' => $icon]) {{ $label }}
        </a>
    @endforeach
</nav>

@include('partials.toast')
@include('partials.confirm-dialog')
</body>
</html>
