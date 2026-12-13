<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>Nulva · Cobrança Pix com QR e conferência para MEI e autônomo</title>
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:url" content="{{ url('/') }}">
</head>
<body class="on-field desk-field overflow-x-hidden text-field-ink">
@include('partials.toast')
@php
    $testCount = 101;
    $assertCount = 446;
    $e2eCount = 14;
    $demoPayload = trim(file_get_contents(base_path('fixtures/pix-payload-demo.txt')));
    $qrSvg = \App\Support\PixBrCode::toSvg($demoPayload);
    $payloadShort = substr($demoPayload, 0, 26).'…'.substr($demoPayload, -12);
    $deck = [
        ['n' => '01', 't' => 'Emitir', 'short' => 'Emitir'],
        ['n' => '02', 't' => 'QR Pix', 'short' => 'QR'],
        ['n' => '03', 't' => 'Conferir', 'short' => 'Conferir'],
        ['n' => '04', 't' => 'Baixar', 'short' => 'Baixar'],
    ];
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-sm focus:bg-card focus:px-4 focus:py-2 focus:font-semibold focus:text-foreground">Pular para o conteúdo</a>

<header class="border-b border-field-ink/15 bg-field-deep text-field-ink">
    <div class="mx-auto flex h-14 max-w-5xl items-center justify-between px-4 sm:px-6">
        <a href="{{ route('landing') }}" class="flex items-center gap-2.5" aria-label="Nulva, página inicial">
            <img src="/brand/mark-dark.svg" alt="" class="size-7" width="28" height="28">
            <span class="font-display text-[17px] font-bold tracking-tight text-field-ink">Nulva</span>
        </a>
        <nav class="flex items-center gap-1 sm:gap-2" aria-label="Acesso">
            <a href="#pilha" class="hidden min-h-11 items-center rounded-sm px-3 text-[13px] font-semibold text-field-muted hover:bg-background/60 hover:text-field-ink sm:inline-flex">A pilha</a>
            <a href="#provas" class="hidden min-h-11 items-center rounded-sm px-3 text-[13px] font-semibold text-field-muted hover:bg-background/60 hover:text-field-ink sm:inline-flex">Provas</a>
            <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center rounded-sm border border-field-ink/35 px-3.5 text-[13px] font-semibold text-field-ink hover:bg-background/60">Entrar</a>
        </nav>
    </div>
</header>

<main id="conteudo">
    {{-- ABERTURA SOBRE A MESA VERDE: 1 CTA verbo+objeto, pouco texto e popover ⓘ --}}
    <section class="mx-auto max-w-4xl px-4 pb-7 pt-8 text-center sm:px-6 sm:pb-9 sm:pt-11" aria-labelledby="hero-t">
        <div class="reveal">
            <p class="font-mono text-[11px] font-bold uppercase tracking-[0.16em] text-field-muted">Cobrança Pix · MEI e autônomo</p>
            <h1 id="hero-t" class="mx-auto mt-3 max-w-2xl font-display text-[clamp(2.15rem,5vw,3.5rem)] font-bold leading-[1.04] tracking-[-0.03em] text-field-ink">
                Emitiu. Conferiu. Deu baixa.
            </h1>
            <div class="relative mx-auto mt-3.5 inline-flex max-w-xl flex-wrap items-center justify-center gap-2 text-[15px] leading-relaxed text-field-muted" x-data="infoPopover()" @keydown.escape.window="close()" @click.outside="close()">
                <p>Pilha de fichas Pix: QR, parcelas e conferência de valor.</p>
                <button type="button" class="info-trigger shrink-0" @click="toggle()" :aria-expanded="open" aria-controls="pop-demo" aria-label="Detalhes da demonstração">i</button>
                <div id="pop-demo" x-show="open" x-cloak
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="opacity-0 translate-y-1"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-1"
                     class="popover-card absolute left-1/2 top-full z-40 mt-2 w-[min(20rem,calc(100vw-2rem))] -translate-x-1/2">
                    <p class="font-mono text-[11px] font-bold uppercase tracking-[0.1em] text-primary">Demonstração local</p>
                    <p class="mt-1">Chave Pix fictícia, sem PSP e sem dinheiro real. Sem planilha nem print de comprovante.</p>
                </div>
            </div>
            <div class="mt-5 flex justify-center">
                <a href="{{ route('register') }}" class="btn btn-field h-12 px-6 text-[15px] font-bold">Criar cobrança Pix</a>
            </div>
        </div>
    </section>

    {{-- PILHA DE FICHAS MONUMENTAL: fichas de trás como navegação (01 Emitir -> 02 QR -> 03 Conferir -> 04 Baixar) --}}
    <section id="pilha" class="mx-auto max-w-4xl px-4 pb-16 sm:px-6 sm:pb-20" aria-labelledby="ficha-t" x-data="fichaDeck(1)">
        <div class="reveal">
            {{-- Abas da pilha de fichas atrás da ficha principal --}}
            <div class="deck-tabs" role="tablist" aria-label="Etapas na pilha de fichas">
                @foreach ($deck as $i => $tab)
                    <button type="button"
                            role="tab"
                            id="tab-ficha-{{ $i }}"
                            x-ref="tab{{ $i }}"
                            aria-controls="panel-ficha-{{ $i }}"
                            :aria-selected="active === {{ $i }} ? 'true' : 'false'"
                            :tabindex="active === {{ $i }} ? 0 : -1"
                            @click="select({{ $i }})"
                            @keydown="onKey($event, {{ $i }})"
                            class="deck-tab">
                        <span class="font-mono text-[11px] font-bold uppercase tracking-[0.12em] text-primary">{{ $tab['n'] }}</span>
                        <span class="mt-0.5 font-display text-[13px] font-bold leading-tight text-foreground sm:text-[15px]">
                            <span class="sm:hidden">{{ $tab['short'] }}</span>
                            <span class="hidden sm:inline">{{ $tab['t'] }}</span>
                        </span>
                    </button>
                @endforeach
            </div>

            {{-- Ficha monumental sobre a pilha de papel --}}
            <div class="deck-stack">
                <article class="ficha" aria-label="Ficha demonstrativa NV-0141">
                    {{-- Cabeçalho fixo da ficha: valor, pagador, vencimento, status --}}
                    <div class="flex flex-wrap items-start justify-between gap-4 p-5 sm:p-7">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold uppercase tracking-[0.12em] text-muted-foreground">Ficha NV-0141</span>
                                <span class="rounded-[4px] border border-border bg-sheet px-2 py-0.5 font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Exemplo</span>
                            </div>
                            <h2 id="ficha-t" class="mt-2 font-display text-2xl font-bold leading-tight tracking-tight text-foreground sm:text-3xl">Manutenção mensal do site</h2>
                            <p class="mt-1 text-sm text-muted-foreground">João Pereira · vence 10/10 · 3 parcelas de R$ 60,00</p>
                        </div>
                        <div class="flex flex-col items-start gap-2 sm:items-end">
                            <p class="money text-4xl text-foreground sm:text-5xl">R$ 180,00</p>
                            <span x-show="active <= 1" class="badge badge-open"><span class="dot" aria-hidden="true"></span>Aguardando</span>
                            <span x-show="active === 2" x-cloak class="badge badge-partial"><span class="dot" aria-hidden="true"></span>Em conferência</span>
                            <span x-show="active === 3" x-cloak class="badge badge-paid"><span class="dot" aria-hidden="true"></span>Quitado</span>
                        </div>
                    </div>

                    <div id="como" class="picote" style="--notch: var(--n-background)"></div>

                    {{-- Palco interativo da pilha: 1 ficha em foco por vez, reversível --}}
                    <div class="min-h-[16.5rem] p-5 sm:min-h-[15.5rem] sm:p-7">
                        {{-- 01 EMITIR --}}
                        <div id="panel-ficha-0" role="tabpanel" aria-labelledby="tab-ficha-0"
                             x-show="active === 0" x-cloak
                             x-transition:enter="deck-panel"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="space-y-5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-primary">01 · Emitir a ficha</p>
                                <div class="relative" x-data="infoPopover()" @keydown.escape.window="close()" @click.outside="close()">
                                    <button type="button" class="info-trigger info-trigger-paper" @click="toggle()" :aria-expanded="open" aria-controls="pop-emitir" aria-label="Regras de emissão">i</button>
                                    <div id="pop-emitir" x-show="open" x-cloak class="popover-card absolute right-0 top-full z-30 mt-2 w-64">
                                        À vista, em 2 a 12 parcelas mensais (centavos ajustados na última) ou pagamento parcial a partir de R$ 1,00.
                                    </div>
                                </div>
                            </div>
                            <dl class="grid gap-3 sm:grid-cols-4">
                                <div class="rounded-md border border-border bg-sheet p-3.5">
                                    <dt class="font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Valor</dt>
                                    <dd class="money mt-1 text-xl text-foreground">R$ 180,00</dd>
                                </div>
                                <div class="rounded-md border border-border bg-sheet p-3.5">
                                    <dt class="font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Pagador</dt>
                                    <dd class="mt-1 font-semibold text-foreground">João Pereira</dd>
                                </div>
                                <div class="rounded-md border border-border bg-sheet p-3.5">
                                    <dt class="font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">1º vencimento</dt>
                                    <dd class="mt-1 font-mono text-sm font-bold text-foreground">10/10</dd>
                                </div>
                                <div class="rounded-md border border-border bg-sheet p-3.5">
                                    <dt class="font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">Parcelamento</dt>
                                    <dd class="mt-1 font-semibold text-foreground">3x de R$ 60,00</dd>
                                </div>
                            </dl>
                            <p class="text-sm text-muted-foreground">Valor, pagador e vencimento geram a ficha com prévia imediata antes de enviar.</p>
                        </div>

                        {{-- 02 QR PIX (ativo ao carregar: QR objeto central rotulado) --}}
                        <div id="panel-ficha-1" role="tabpanel" aria-labelledby="tab-ficha-1"
                             x-show="active === 1"
                             x-transition:enter="deck-panel"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="grid items-center gap-6 sm:grid-cols-[auto_1fr]">
                            <div class="mx-auto flex flex-col items-center sm:mx-0">
                                <div class="w-44 rounded-md border-2 border-field-deep bg-card p-2.5 shadow-sm" role="img" aria-label="QR Pix de demonstração, com chave fictícia">
                                    {!! $qrSvg !!}
                                </div>
                                <span class="mt-2 inline-block rounded-[4px] bg-sheet px-2.5 py-1 font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-success">QR demo · chave fictícia</span>
                            </div>
                            <div class="min-w-0 space-y-3.5">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-primary">02 · QR Pix e link público</p>
                                    <div class="relative" x-data="infoPopover()" @keydown.escape.window="close()" @click.outside="close()">
                                        <button type="button" class="info-trigger info-trigger-paper" @click="toggle()" :aria-expanded="open" aria-controls="pop-qr" aria-label="Detalhes do BR Code Pix">i</button>
                                        <div id="pop-qr" x-show="open" x-cloak class="popover-card absolute right-0 top-full z-30 mt-2 w-64">
                                            BR Code EMV estático gerado no servidor com CRC16 conferido. Cada parcela ou pagamento parcial recebe QR e txid próprios.
                                        </div>
                                    </div>
                                </div>
                                <p class="text-[15px] leading-relaxed text-foreground">QR e copia-e-cola prontos no link público da ficha, sem instalar aplicativo.</p>
                                <div class="rounded-md border border-border bg-sheet px-3.5 py-2.5">
                                    <p class="font-mono text-[11px] font-bold uppercase tracking-[0.08em] text-muted-foreground">BR Code (fixture demo)</p>
                                    <p class="mt-1 truncate font-mono text-xs text-foreground">{{ $payloadShort }}</p>
                                </div>
                                <div class="flex flex-wrap gap-2 font-mono text-xs text-muted-foreground">
                                    <span class="rounded-[4px] border border-border px-2 py-0.5">CRC16 conferido</span>
                                    <span class="rounded-[4px] border border-border px-2 py-0.5">txid por parcela</span>
                                    <span class="rounded-[4px] border border-border px-2 py-0.5">Pagar parte</span>
                                </div>
                            </div>
                        </div>

                        {{-- 03 CONFERIR --}}
                        <div id="panel-ficha-2" role="tabpanel" aria-labelledby="tab-ficha-2"
                             x-show="active === 2" x-cloak
                             x-transition:enter="deck-panel"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-primary">03 · Conferir valor recebido</p>
                                <div class="relative" x-data="infoPopover()" @keydown.escape.window="close()" @click.outside="close()">
                                    <button type="button" class="info-trigger info-trigger-paper" @click="toggle()" :aria-expanded="open" aria-controls="pop-conf" aria-label="Como funciona a conferência">i</button>
                                    <div id="pop-conf" x-show="open" x-cloak class="popover-card absolute right-0 top-full z-30 mt-2 w-64">
                                        Recebe aviso via webhook assinado (HMAC-SHA256) ou importação de extrato OFX/CSV com prévia antes de aplicar.
                                    </div>
                                </div>
                            </div>
                            <dl class="divide-y divide-border rounded-md border border-border bg-sheet text-[15px]">
                                <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-muted-foreground">Esperado (parcela 1/3)</dt><dd class="money text-foreground">R$ 60,00</dd></div>
                                <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-muted-foreground">Recebido no aviso</dt><dd class="money text-foreground">R$ 60,00</dd></div>
                                <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-muted-foreground">Diferença</dt><dd class="money text-success">R$ 0,00</dd></div>
                            </dl>
                            <p class="text-sm text-muted-foreground">Valor exato fecha a parcela. Valor divergente fica retido na Conferência até decisão explícita.</p>
                        </div>

                        {{-- 04 BAIXAR --}}
                        <div id="panel-ficha-3" role="tabpanel" aria-labelledby="tab-ficha-3"
                             x-show="active === 3" x-cloak
                             x-transition:enter="deck-panel"
                             x-transition:enter-start="opacity-0 translate-y-2"
                             x-transition:enter-end="opacity-100 translate-y-0"
                             class="space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <p class="font-mono text-xs font-bold uppercase tracking-[0.14em] text-primary">04 · Baixar por tempos e emitir recibo</p>
                                <div class="relative" x-data="infoPopover()" @keydown.escape.window="close()" @click.outside="close()">
                                    <button type="button" class="info-trigger info-trigger-paper" @click="toggle()" :aria-expanded="open" aria-controls="pop-baixa" aria-label="Regras de baixa e recibo">i</button>
                                    <div id="pop-baixa" x-show="open" x-cloak class="popover-card absolute right-0 top-full z-30 mt-2 w-64">
                                        Estados sempre com ícone e rótulo: quitado em carimbo cheio, aguardando em ficha vazada, vencido riscado. Recibo HTML/PDF sai pronto.
                                    </div>
                                </div>
                            </div>
                            <ul class="divide-y divide-border rounded-md border border-border bg-sheet" aria-label="Tempos da cobrança parcelada em três vezes">
                                <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5"><span class="text-sm"><b>1º tempo · 1/3</b> · R$ 60,00 · <span class="font-mono text-xs text-muted-foreground">10/10</span></span><span class="badge badge-paid"><span class="dot" aria-hidden="true"></span>Paga</span></li>
                                <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5"><span class="text-sm"><b>2º tempo · 2/3</b> · R$ 60,00 · <span class="font-mono text-xs text-muted-foreground">10/11</span></span><span class="badge badge-expired"><span class="dot" aria-hidden="true"></span>Vencida</span></li>
                                <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-2.5"><span class="text-sm"><b>3º tempo · 3/3</b> · R$ 60,00 · <span class="font-mono text-xs text-muted-foreground">10/12</span></span><span class="badge badge-open"><span class="dot" aria-hidden="true"></span>Aguardando</span></li>
                            </ul>
                        </div>
                    </div>

                    {{-- Barra tátil de passagem da pilha --}}
                    <div class="flex items-center justify-between border-t border-border bg-sheet/70 px-5 py-2.5 sm:px-7">
                        <span class="font-mono text-xs font-bold uppercase tracking-[0.1em] text-muted-foreground" x-text="'Ficha 0' + (active + 1) + ' de 04'">Ficha 02 de 04</span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="step(-1)" class="btn btn-outline h-9 min-h-0 px-3 text-xs">Anterior</button>
                            <button type="button" @click="step(1)" class="btn btn-primary h-9 min-h-0 px-3 text-xs">Próxima ficha</button>
                        </div>
                    </div>

                    {{-- PICOTE FINAL E CANHOTO DE FECHAMENTO COM CARIMBO QUITADO --}}
                    <div class="picote" style="--notch: var(--n-background)"></div>
                    <div class="bg-sheet/55 px-5 py-5 sm:px-7">
                        <div class="grid gap-3 sm:grid-cols-3" aria-label="Resumo dos três tempos e conferência">
                            <div class="flex items-center justify-between rounded-md border border-border bg-card px-3.5 py-2.5 sm:flex-col sm:items-start sm:gap-1.5">
                                <span class="font-mono text-xs text-muted-foreground">Parcela 1/3 · 10/10</span>
                                <span class="badge badge-paid"><span class="dot" aria-hidden="true"></span>Paga</span>
                            </div>
                            <div class="flex items-center justify-between rounded-md border border-border bg-card px-3.5 py-2.5 sm:flex-col sm:items-start sm:gap-1.5">
                                <span class="font-mono text-xs text-muted-foreground">Parcela 2/3 · 10/11</span>
                                <span class="badge badge-expired"><span class="dot" aria-hidden="true"></span>Vencida</span>
                            </div>
                            <div class="flex items-center justify-between rounded-md border border-border bg-card px-3.5 py-2.5 sm:flex-col sm:items-start sm:gap-1.5">
                                <span class="font-mono text-xs text-muted-foreground">Parcela 3/3 · 10/12</span>
                                <span class="badge badge-open"><span class="dot" aria-hidden="true"></span>Aguardando</span>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-4 border-t border-border p-5 sm:p-7">
                        <div>
                            <p class="font-mono text-[11px] font-bold uppercase tracking-[0.12em] text-muted-foreground">Fechamento da pilha</p>
                            <p class="mt-1 max-w-md text-sm text-foreground">Soma das parcelas fechada: a ficha recebe o carimbo e o recibo em PDF fica pronto.</p>
                        </div>
                        <span id="hero-stamp" class="stamp stamp-observed" role="status">
                            <svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.8 8.6l3.4 3.4 7-7.4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            Quitado
                        </span>
                    </div>
                </article>
            </div>

            <p class="mt-7 text-center font-mono text-xs text-field-muted">Dados ilustrativos · Demonstração local: nenhum dinheiro real se move.</p>
        </div>
    </section>

    {{-- FICHA DE PROVAS & LIMITES CLAROS (papel quente sobre a mesa verde) --}}
    <section id="provas" class="mx-auto max-w-4xl px-4 pb-16 sm:px-6 sm:pb-20" aria-labelledby="rec-t">
        <article class="ficha reveal bg-sheet" style="--notch: var(--n-background)">
            <div class="flex flex-wrap items-end justify-between gap-4 p-5 sm:p-7">
                <div>
                    <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-primary">Verificável no código</p>
                    <h2 id="rec-t" class="mt-1.5 font-display text-2xl font-bold tracking-tight text-foreground sm:text-3xl">Regras cobertas por testes</h2>
                </div>
                <p class="rounded-sm border border-border bg-card px-3 py-1.5 font-mono text-xs text-muted-foreground">
                    <span class="counter font-bold text-foreground" data-target="{{ $testCount }}">{{ $testCount }}</span> PHPUnit ·
                    <span class="counter font-bold text-foreground" data-target="{{ $assertCount }}">{{ $assertCount }}</span> asserções ·
                    <span class="counter font-bold text-foreground" data-target="{{ $e2eCount }}">{{ $e2eCount }}</span> e2e
                </p>
            </div>

            <ul class="divide-y divide-border border-t border-border bg-card">
                @foreach ([
                    ['t' => 'BR Code com CRC16', 'd' => 'Payload EMV no servidor com vetor de validação e teste de adulteração.', 'p' => 'PixBrCodeTest'],
                    ['t' => 'Webhook assinado HMAC-SHA256', 'd' => 'Janela de 5 min; rejeita assinatura inválida, token desconhecido e replay.', 'p' => 'WebhookTest'],
                    ['t' => 'Divergência retida na Conferência', 'd' => 'Valor diferente não quita sozinho; aguarda decisão explícita.', 'p' => 'WebhookTest'],
                    ['t' => 'Parcelas (2–12x) e parcial', 'd' => 'Cada parcela ou parte gera QR próprio; quitação apenas pela soma fechada.', 'p' => 'InstallmentAndPartialPaymentTest'],
                    ['t' => 'Importação de extrato OFX/CSV', 'd' => 'Prévia e sugestão de casamento; nada marca pago sem confirmação.', 'p' => 'StatementImportTest'],
                    ['t' => 'Recibo HTML/PDF e CSV seguro', 'd' => 'Comprovante por cobrança, parcela ou parcial; exportação CSV neutralizada.', 'p' => 'AccountAndExportTest'],
                ] as $f)
                <li class="flex flex-col justify-between gap-1 px-5 py-3.5 sm:flex-row sm:items-center sm:gap-6 sm:px-7">
                    <div class="min-w-0">
                        <h3 class="font-display text-[15px] font-bold text-foreground">{{ $f['t'] }}</h3>
                        <p class="text-sm text-muted-foreground">{{ $f['d'] }}</p>
                    </div>
                    <span class="shrink-0 font-mono text-[11px] font-bold uppercase tracking-[0.06em] text-primary">{{ $f['p'] }}</span>
                </li>
                @endforeach
            </ul>

            <div class="picote" style="--notch: var(--n-background)"></div>

            <div class="p-5 sm:p-7" id="limites">
                <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-muted-foreground">Limites claros · O que o Nulva não faz</p>
                <ul class="mt-3 grid gap-2 text-sm text-foreground sm:grid-cols-2">
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">—</span><span>Não recebe dinheiro real nem fala com PSP/banco.</span></li>
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">—</span><span>Não é Open Finance e não baixa extrato sozinho.</span></li>
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">—</span><span>Não é PDV, estoque nem emissor de nota fiscal.</span></li>
                    <li class="flex gap-2.5"><span class="font-mono font-bold text-destructive" aria-hidden="true">—</span><span>Não envia régua automática nem cobrança recorrente.</span></li>
                </ul>
            </div>
        </article>
    </section>

    {{-- FAQ COMPACTO DIRETO SOBRE A MESA VERDE --}}
    <section class="mx-auto max-w-4xl px-4 pb-16 sm:px-6 sm:pb-20" aria-labelledby="faq-t">
        <div class="reveal">
            <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-field-muted">Perguntas rápidas</p>
            <h2 id="faq-t" class="mt-1.5 font-display text-2xl font-bold tracking-tight text-field-ink sm:text-3xl">Antes de testar</h2>
            <div class="mt-5 divide-y divide-field-ink/20 border-y border-field-ink/20">
                @foreach ([
                    ['q' => 'O Nulva movimenta dinheiro de verdade?', 'a' => 'Não. Esta é uma demonstração local com chave Pix fictícia; nenhum banco ou PSP é acionado.'],
                    ['q' => 'Como o pagamento chega na Conferência?', 'a' => 'Por webhook assinado (HMAC-SHA256), por importação de extrato OFX/CSV ou pelo botão de simulação na demo.'],
                    ['q' => 'E se o valor pago for diferente do esperado?', 'a' => 'A ficha não muda para paga sozinha. O evento fica pendente na Conferência até decisão explícita.'],
                    ['q' => 'Onde ficam os dados?', 'a' => 'Na instalação local (SQLite), sem telemetria. O extrato enviado serve apenas para montar a prévia.'],
                ] as $item)
                <details class="group py-3.5">
                    <summary class="flex min-h-11 list-none items-center justify-between gap-4 font-display text-[17px] font-bold text-field-ink">
                        <span>{{ $item['q'] }}</span>
                        <span class="font-mono text-xl text-field-muted transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                    </summary>
                    <p class="mt-2 max-w-2xl text-sm leading-relaxed text-field-muted">{{ $item['a'] }}</p>
                </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- FECHAMENTO SOBRE VERDE PROFUNDO --}}
    <section class="border-t border-field-ink/15 bg-field-deep" aria-labelledby="cta-final-t">
        <div class="mx-auto flex max-w-4xl flex-col items-start justify-between gap-5 px-4 py-10 sm:flex-row sm:items-center sm:px-6">
            <div>
                <p class="font-mono text-[11px] font-bold uppercase tracking-[0.14em] text-field-muted">Demonstração aberta · MIT</p>
                <h2 id="cta-final-t" class="mt-1 font-display text-2xl font-bold tracking-tight text-field-ink sm:text-3xl">Uma ficha. Um QR. Baixa conferida.</h2>
            </div>
            <a href="{{ route('register') }}" class="btn btn-field h-12 shrink-0 px-6 text-[15px] font-bold">Criar cobrança Pix</a>
        </div>
    </section>
</main>

<footer class="border-t border-field-ink/15 bg-field-deep text-field-muted">
    <div class="mx-auto flex max-w-5xl flex-col gap-3 px-4 py-6 text-sm sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <p>Copyright {{ date('Y') }} <a class="text-field-ink underline underline-offset-4 hover:text-field-muted" href="https://edsondev.com.br" rel="noopener">Edson Cantuária</a> · Nulva (MIT).</p>
        <nav class="flex flex-wrap gap-5" aria-label="Rodapé">
            <a class="inline-flex min-h-11 items-center text-field-ink underline underline-offset-4 hover:text-field-muted" href="{{ route('register') }}">Criar conta</a>
            <a class="inline-flex min-h-11 items-center text-field-ink underline underline-offset-4 hover:text-field-muted" href="{{ route('login') }}">Entrar</a>
            <a class="inline-flex min-h-11 items-center text-field-ink underline underline-offset-4 hover:text-field-muted" href="https://github.com/edsoncantuaria/nulva" rel="noopener">Código no GitHub</a>
        </nav>
    </div>
</footer>

<script>
(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canObserve = !reduce && 'IntersectionObserver' in window;
    const observe = (selector, threshold, reversible, apply) => {
        const els = document.querySelectorAll(selector);
        if (!canObserve) { els.forEach((el) => apply(el, true)); return; }
        const io = new IntersectionObserver((entries) => {
            entries.forEach((e) => {
                if (reversible) {
                    apply(e.target, e.isIntersecting);
                } else if (e.isIntersecting) {
                    apply(e.target, true);
                    io.unobserve(e.target);
                }
            });
        }, { threshold });
        els.forEach((el) => io.observe(el));
    };
    observe('.reveal', 0.02, false, (el, on) => { if (on) el.classList.add('is-visible'); });
    observe('#hero-stamp', 0.85, true, (el, on) => el.classList.toggle('is-stamped', on));
})();
</script>
</body>
</html>
