@extends('layouts.app')
@section('title', $charge->code())
@section('content')
@php
    use App\Support\Money;
    $now = $charge->statusNow();
    $badgeMap = ['aberta' => 'open', 'parcial' => 'partial', 'paga' => 'paid', 'expirada' => 'expired'];
@endphp
<a href="{{ route('charges.index') }}" class="text-sm text-muted-foreground underline underline-offset-4">Cobranças</a>
<div class="mt-2 flex flex-wrap items-end justify-between gap-3">
    <div><p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Ficha de cobrança</p><h1 class="page-title">Cobrança {{ $charge->code() }}</h1></div>
    <div class="flex items-center gap-2">
        @if ($now === 'paga')
            <a href="{{ route('public.recibo', $charge->public_token) }}" class="btn btn-primary" target="_blank" rel="noopener">@include('partials.icon', ['name' => 'receipt', 'class' => 'size-4']) Abrir recibo</a>
        @else
            <button type="button" x-data="copyCode(@js(route('public.ficha', $charge->public_token)))" @click="copy()" class="btn btn-primary">@include('partials.icon', ['name' => 'link', 'class' => 'size-4']) <span x-text="done ? 'Link copiado' : 'Copiar link para o pagador'">Copiar link para o pagador</span></button>
        @endif
        <x-menu label="Mais ações da cobrança">
            @if ($now === 'paga')
                <button type="button" role="menuitem" class="menu-item" x-data="copyCode(@js(route('public.ficha', $charge->public_token)))" @click="copy()">@include('partials.icon', ['name' => 'link', 'class' => 'size-4']) <span x-text="done ? 'Link copiado' : 'Copiar link para o pagador'">Copiar link para o pagador</span></button>
            @endif
            <a role="menuitem" href="https://wa.me/?text={{ rawurlencode(($now === 'paga' ? 'Recibo' : 'Cobrança').' '.$charge->code().' de '.auth()->user()->merchant_name.': '.route($now === 'paga' ? 'public.recibo' : 'public.ficha', $charge->public_token)) }}" target="_blank" rel="noopener" class="menu-item">@include('partials.icon', ['name' => 'share', 'class' => 'size-4']) Compartilhar por WhatsApp</a>
            <form method="POST" action="{{ route('charges.duplicate', $charge) }}">@csrf<button role="menuitem" class="menu-item">@include('partials.icon', ['name' => 'copy', 'class' => 'size-4']) Duplicar</button></form>
            @if ($now === 'paga')
                <a role="menuitem" href="{{ route('public.recibo.pdf', $charge->public_token) }}" class="menu-item">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar recibo (PDF)</a>
            @endif
        </x-menu>
    </div>
</div>
<div class="mt-4">@include('partials.demo-notice')</div>
@error('charge')<p class="field-error">{{ $message }}</p>@enderror

<div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,26rem)_1fr] lg:items-start">
    @include('partials.ficha', ['charge' => $charge])

    <div class="space-y-6">
        <section class="ficha p-5" aria-labelledby="andamento">
            <div class="flex flex-wrap items-center gap-1" x-data="{ tip: false }">
                <h2 id="andamento" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Andamento</h2>
                <button type="button" @click="tip = !tip" :aria-expanded="tip" aria-controls="dica-carimbo" aria-label="Sobre o carimbo Quitado" class="inline-flex size-7 items-center justify-center rounded-sm text-muted-foreground hover:text-foreground">@include('partials.icon', ['name' => 'info', 'class' => 'size-4'])</button>
                <p id="dica-carimbo" x-show="tip" x-cloak class="basis-full text-sm text-muted-foreground">Quando o pagamento é confirmado, a ficha recebe o carimbo Quitado.</p>
            </div>
            @if ($charge->paidCents() > 0 || $charge->isInstallment())
                <div class="mt-4 rounded-md border border-border bg-sheet p-3.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 text-sm font-semibold">
                        <span class="text-success">Pago {{ Money::format($charge->paidCents()) }} de {{ $charge->amount() }}</span>
                        <span class="font-mono text-xs text-muted-foreground">{{ $charge->remainingCents() > 0 ? 'Falta '.Money::format($charge->remainingCents()) : 'Quitado' }}</span>
                    </div>
                    <div class="progress mt-2" style="--fill: {{ $charge->progressPercent() }}%" aria-hidden="true">
                        <div class="track"><div class="fill"></div></div>
                    </div>
                </div>
            @endif
            <ol class="mt-4 space-y-5 border-l-2 border-border pl-5">
                <li class="relative"><span class="absolute -left-[27px] top-1 size-3 rounded-full bg-success"></span><p class="font-semibold">Criada</p><p class="text-sm text-muted-foreground">{{ $charge->created_at->format('d/m/Y H:i') }}@if ($charge->isInstallment()) · {{ $charge->installments_count }} parcelas @endif</p></li>
                <li class="relative"><span class="absolute -left-[27px] top-1 size-3 rounded-full {{ $now === 'paga' ? 'bg-success' : ($now === 'expirada' ? 'bg-destructive' : 'bg-success ring-4 ring-success-soft') }}"></span>
                    <p class="font-semibold">{{ $now === 'expirada' ? 'Vencida' : ($now === 'parcial' ? 'Parcialmente paga' : 'Aguardando pagamento') }}</p><p class="text-sm text-muted-foreground">{{ $charge->isInstallment() ? '1º vencimento em ' : 'Vence em ' }}{{ $charge->due_on->format('d/m/Y') }}</p></li>
                <li class="relative"><span class="absolute -left-[27px] top-1 size-3 rounded-full border-2 {{ $now === 'paga' ? 'border-success bg-success' : 'border-input bg-card' }}"></span>
                    <p class="font-semibold {{ $now === 'paga' ? 'text-success' : 'text-muted-foreground' }}">Pago (demo)</p><p class="text-sm text-muted-foreground">{{ $charge->paid_at ? $charge->paid_at->format('d/m/Y H:i').' · via '.($charge->paid_via === 'webhook' ? 'aviso do banco' : 'simulação') : 'Ainda não recebido' }}</p></li>
            </ol>
        </section>

        @if ($charge->isInstallment() && $charge->installments->isNotEmpty())
            <section class="ficha" aria-labelledby="parcelas-dono">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 id="parcelas-dono" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Parcelas</h2>
                    <span class="font-mono text-xs text-muted-foreground">{{ $charge->installments->where('status', 'paga')->count() }}/{{ $charge->installments_count }} pagas</span>
                </div>
                <ul class="divide-y divide-border">
                    @foreach ($charge->installments as $inst)
                        @php $st = $inst->statusNow(); @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3.5 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold">Parcela {{ $inst->number }}/{{ $charge->installments_count }} · <span class="money">{{ $inst->amount() }}</span></p>
                                <p class="font-mono text-xs text-muted-foreground">
                                    Vence {{ $inst->due_on->format('d/m/Y') }}
                                    @if ($inst->paid_amount_cents > 0 && $inst->remainingCents() > 0)
                                        · Pago {{ Money::format($inst->paid_amount_cents) }} · Falta {{ Money::format($inst->remainingCents()) }}
                                    @elseif ($inst->paid_at && $st === 'paga')
                                        · Pago em {{ $inst->paid_at->format('d/m H:i') }}
                                    @endif
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="badge badge-{{ $badgeMap[$st] }}"><span class="dot" aria-hidden="true"></span>{{ $inst->statusLabel() }}</span>
                                @if ($st === 'paga')
                                    <a href="{{ route('public.installment.recibo', [$charge->public_token, $inst->number]) }}" target="_blank" rel="noopener" class="btn btn-outline h-9 min-h-0 px-3 text-xs">Recibo<span class="sr-only"> da parcela {{ $inst->number }}</span></a>
                                    <x-menu label="Mais ações da parcela {{ $inst->number }}">
                                        <a role="menuitem" href="{{ route('public.installment.recibo.pdf', [$charge->public_token, $inst->number]) }}" class="menu-item">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar PDF<span class="sr-only"> da parcela {{ $inst->number }}</span></a>
                                    </x-menu>
                                @elseif (config('nulva.demo'))
                                    <x-menu label="Mais ações da parcela {{ $inst->number }}">
                                        <form method="POST" action="{{ route('charges.installment.simulate', [$charge, $inst->number]) }}">@csrf
                                            <button role="menuitem" class="menu-item">@include('partials.icon', ['name' => 'bolt', 'class' => 'size-4']) Simular parcela {{ $inst->number }} (demo)</button>
                                        </form>
                                    </x-menu>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($charge->payments->isNotEmpty())
            <section class="ficha" aria-labelledby="pags-dono">
                <div class="flex items-center justify-between border-b border-border px-5 py-4">
                    <h2 id="pags-dono" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Pagamentos recebidos</h2>
                    <span class="font-mono text-xs text-muted-foreground">{{ $charge->payments->count() }}</span>
                </div>
                <ul class="divide-y divide-border">
                    @foreach ($charge->payments as $pay)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-sm">
                            <div class="min-w-0">
                                <p class="font-semibold text-success">{{ $pay->amount() }}</p>
                                <p class="font-mono text-xs text-muted-foreground">
                                    {{ $pay->paid_at?->format('d/m/Y H:i') }}
                                    @if ($pay->installment) · Parcela {{ $pay->installment->number }}/{{ $charge->installments_count }} @endif
                                </p>
                            </div>
                            <div class="flex items-center gap-2">
                                <a href="{{ route('public.payment.recibo', [$charge->public_token, $pay->public_token]) }}" target="_blank" rel="noopener" class="btn btn-outline h-9 min-h-0 px-3 text-xs">Recibo<span class="sr-only"> do pagamento de {{ $pay->amount() }}</span></a>
                                <x-menu label="Mais ações do pagamento de {{ $pay->amount() }}">
                                    <a role="menuitem" href="{{ route('public.payment.recibo.pdf', [$charge->public_token, $pay->public_token]) }}" class="menu-item">@include('partials.icon', ['name' => 'download', 'class' => 'size-4']) Baixar PDF<span class="sr-only"> do pagamento de {{ $pay->amount() }}</span></a>
                                </x-menu>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($now === 'paga')
            <section class="ficha p-5" aria-labelledby="conf">
                <h2 id="conf" class="font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Conferência</h2>
                <dl class="mt-3 grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
                    <dt class="text-muted-foreground">Esperado</dt><dd class="text-right font-semibold">{{ $charge->amount() }}</dd>
                    <dt class="text-muted-foreground">Recebido</dt><dd class="text-right font-semibold">{{ Money::format($charge->paidCents()) }}</dd>
                    <dt class="text-muted-foreground">Diferença</dt><dd class="text-right font-semibold {{ $charge->paidCents() === $charge->amount_cents ? 'text-success' : 'text-waiting-text' }}">{{ Money::format($charge->paidCents() - $charge->amount_cents) }}</dd>
                    <dt class="text-muted-foreground">txid</dt><dd class="break-all text-right font-mono text-xs">{{ $charge->txid }}</dd>
                </dl>
            </section>
        @else
            @if (config('nulva.demo'))
            <details class="ficha">
                <summary class="flex list-none items-center justify-between px-5 py-3 font-mono text-xs font-bold uppercase tracking-wider text-muted-foreground">Simular pagamento (demo)<span aria-hidden="true">+</span></summary>
                <div class="border-t border-border p-5">
                    <p class="text-sm text-muted-foreground">Nenhum dinheiro real: dispara o mesmo caminho do aviso de pagamento para testar a conferência.</p>
                    <div class="mt-4 flex flex-wrap gap-2">
                        <form method="POST" action="{{ route('charges.simulate', $charge) }}">@csrf<button class="btn btn-primary">@include('partials.icon', ['name' => 'bolt', 'class' => 'size-4']) Pagar o valor exato</button></form>
                        <form method="POST" action="{{ route('charges.simulate', $charge) }}">@csrf<input type="hidden" name="diferente" value="1"><button class="btn btn-outline">Pagar valor diferente</button></form>
                    </div>
                </div>
            </details>
            @endif
            @if ($charge->paidCents() === 0)
                <form method="POST" action="{{ route('charges.destroy', $charge) }}" data-confirm="Apagar a cobrança {{ $charge->code() }}?" data-confirm-text="A ficha e o link do pagador deixam de funcionar. Isto não pode ser desfeito." data-confirm-label="Apagar cobrança" data-confirm-tone="danger">@csrf @method('DELETE')
                    <button class="btn btn-danger">@include('partials.icon', ['name' => 'trash', 'class' => 'size-4']) Apagar cobrança</button>
                </form>
            @endif
        @endif
    </div>
</div>
@endsection
