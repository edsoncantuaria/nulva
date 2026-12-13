<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>@yield('title') · Nulva</title>
</head>
<body class="min-h-screen lg:pt-14">
@php
    $nav = [
        ['charges.index', 'Cobranças', 'receipt', 'cobrancas*'],
        ['received', 'Recebidos', 'cash', 'recebidos'],
        ['reconciliation.index', 'Conferência', 'check', 'conferencia*'],
        ['settings.edit', 'Configurações', 'cog', 'configuracoes*'],
    ];
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[70] focus:rounded-md focus:bg-card focus:px-3 focus:py-2 focus:text-foreground">Pular para o conteúdo</a>

<aside class="fixed inset-x-0 top-0 z-30 hidden h-14 items-center gap-8 border-b border-border bg-card px-6 text-foreground lg:flex" aria-label="Menu principal">
    <a href="{{ route('charges.index') }}" class="flex items-center gap-3 px-2">
        @if (auth()->user()->merchant_logo)<img src="{{ auth()->user()->merchant_logo }}" alt="" class="size-9 rounded-md object-cover" width="36" height="36">@else<img src="/brand/mark-dark.svg" alt="" class="size-6" width="24" height="24">@endif
        <span class="leading-tight"><span class="block text-[15px] font-semibold tracking-tight">Nulva</span><span class="block text-xs text-muted-foreground">{{ auth()->user()->merchant_name }}</span></span>
    </a>
    <nav class="flex items-center gap-1">
        @foreach ($nav as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
               class="flex h-14 items-center gap-2 px-3 text-[13px] {{ request()->is($pattern) ? 'font-semibold text-foreground shadow-[inset_0_-2px_0_var(--n-primary)]' : 'font-medium text-muted-foreground hover:text-foreground' }}">
                @include('partials.icon', ['name' => $icon]) {{ $label }}
            </a>
        @endforeach
    </nav>
    <div class="ml-auto flex items-center gap-3">
        <p class="truncate text-[13px] font-medium">{{ auth()->user()->name }}</p>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="flex h-9 items-center gap-2 rounded-md border border-border bg-card px-3 text-[13px] font-medium text-foreground hover:bg-muted">@include('partials.icon', ['name' => 'out', 'class' => 'size-4']) Sair</button>
        </form>
    </div>
</aside>

<header class="sticky top-0 z-20 flex h-12 items-center justify-between border-b border-border bg-card px-4 text-foreground lg:hidden">
    <a href="{{ route('charges.index') }}" class="flex items-center gap-2"><img src="/brand/mark-dark.svg" alt="" class="size-6" width="24" height="24"><span class="text-[15px] font-semibold tracking-tight">Nulva</span></a>
    <span class="rounded-[4px] border border-border px-2 py-0.5 text-[11px] font-semibold tracking-wider text-muted-foreground">DEMO</span>
</header>

<main id="conteudo" class="sheet min-h-[calc(100vh-3.5rem)] px-4 pb-28 pt-5 lg:min-h-[calc(100vh-3.5rem)] lg:px-8 lg:pb-12 lg:pt-6">
    <div class="mx-auto max-w-7xl">
        @yield('content')
    </div>
</main>

@if (request()->routeIs('charges.index'))
    <a href="{{ route('charges.create') }}" x-data @click.prevent="$dispatch('open-charge-modal')" class="btn btn-primary fixed bottom-20 right-4 z-30 px-4 lg:hidden">@include('partials.icon', ['name' => 'plus', 'class' => 'size-5']) Nova cobrança</a>
@endif

<nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-4 border-t border-border bg-card text-foreground lg:hidden" aria-label="Menu principal">
    @foreach ($nav as [$route, $label, $icon, $pattern])
        <a href="{{ route($route) }}" @if (request()->is($pattern)) aria-current="page" @endif
           class="flex min-h-14 flex-col items-center justify-center gap-0.5 border-t-2 py-2 text-[11px] {{ request()->is($pattern) ? 'border-primary font-semibold text-primary' : 'border-transparent text-muted-foreground' }}">
            @include('partials.icon', ['name' => $icon]) {{ $label }}
        </a>
    @endforeach
</nav>

@include('partials.toast')
@include('partials.confirm-dialog')
</body>
</html>
