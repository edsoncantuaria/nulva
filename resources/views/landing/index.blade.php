<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('partials.head')
    <title>Nulva · Cobrança Pix com QR e conferência para MEI e autônomo</title>
    <meta name="twitter:card" content="summary_large_image">
    <meta property="og:url" content="{{ url('/') }}">
</head>
<body class="overflow-x-hidden bg-card text-foreground">
@include('partials.toast')
@php
    $testCount = 101;
    $assertCount = 446;
    $e2eCount = 13;
    $qrSvg = \App\Support\PixBrCode::toSvg(trim(file_get_contents(base_path('fixtures/pix-payload-demo.txt'))));
    $steps = [
        ['n' => '01', 't' => 'Emitir', 'd' => 'Valor, pagador e vencimento. À vista, em 2 a 12 parcelas ou com pagamento parcial. A prévia da ficha se monta enquanto você digita.'],
        ['n' => '02', 't' => 'QR', 'd' => 'QR Pix e código copia-e-cola gerados no servidor, com CRC16 conferido, e um link público que abre no celular do pagador.'],
        ['n' => '03', 't' => 'Conferir', 'd' => 'O aviso de pagamento é comparado à ficha. Valor igual fecha sozinho; valor diferente fica pendente até você decidir.'],
        ['n' => '04', 't' => 'Dar baixa', 'd' => 'A baixa é por parcela ou por pagamento parcial. Quando a soma fecha o valor, a ficha recebe o carimbo e o recibo sai pronto.'],
    ];
@endphp
<a href="#conteudo" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-sm focus:bg-card focus:px-4 focus:py-2 focus:font-semibold focus:text-foreground">Pular para o conteúdo</a>

<header class="border-b border-border bg-card"><div class="mx-auto flex h-14 max-w-6xl items-center justify-between px-5">
    <a href="{{ route('landing') }}" class="flex items-center gap-2.5" aria-label="Nulva, página inicial">
        <img src="/brand/mark-dark.svg" alt="" class="size-6" width="24" height="24">
        <span class="text-[15px] font-semibold tracking-tight">Nulva</span>
    </a>
    <nav class="flex items-center gap-2" aria-label="Acesso">
        <a href="#como" class="hidden min-h-9 items-center rounded-md px-3 text-[13px] font-medium text-muted-foreground hover:bg-muted hover:text-foreground sm:inline-flex">Como funciona</a>
        <a href="{{ route('login') }}" class="inline-flex min-h-9 items-center rounded-md px-3 text-[13px] font-medium text-muted-foreground hover:bg-muted hover:text-foreground">Entrar</a>
        <a href="{{ route('register') }}" class="btn btn-field">Criar conta</a>
    </nav></div>
</header>

<main id="conteudo">
    {{-- ABERTURA: texto sobre o campo; a ficha sobe de baixo e vira a página --}}
    <section class="border-t-[3px] border-primary bg-card" aria-labelledby="hero-t"><div class="mx-auto max-w-5xl px-4 pb-10 pt-12 sm:px-5">
        <div class="reveal">
            <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-primary">Cobrança Pix para MEI e autônomo</p>
            <h1 id="hero-t" class="mt-4 max-w-2xl text-[clamp(1.875rem,3.6vw,2.375rem)] font-semibold leading-[1.15] tracking-[-0.02em]">
                <span class="block sm:inline">Emitiu.</span> <span class="block sm:inline">Conferiu.</span> <span class="block sm:inline">Deu baixa.</span>
            </h1>
            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-muted-foreground">Gere a ficha de cobrança com QR Pix e confira se o valor que chegou é o valor que você pediu, por parcela ou em pagamento parcial. Sem planilha, sem print de comprovante.</p>
            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="btn btn-field px-4">Criar cobrança grátis</a>
                <a href="#ficha" class="btn btn-field-outline px-4">Ver a ficha por dentro</a>
            </div>
        </div></div>
    </section>

    {{-- A FICHA: peça central; cada etapa do fluxo é um campo separado por picote --}}
    <section id="ficha" class="mx-auto max-w-5xl px-4 pb-14 pt-10 sm:px-5" aria-labelledby="ficha-t">
        <article class="ficha reveal" style="--notch: var(--n-background)">
            <div class="flex flex-wrap items-start justify-between gap-3 p-5 sm:p-6">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-muted-foreground">Ficha NV-0141 · exemplo ilustrativo</p>
                    <h2 id="ficha-t" class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Manutenção mensal do site</h2>
                    <p class="mt-1 text-muted-foreground">João Pereira · 3 parcelas de R$ 60,00</p>
                </div>
                <p class="money text-4xl sm:text-5xl">R$ 180,00</p>
            </div>

            <div id="como" class="picote"></div>
            <div class="grid gap-x-10 gap-y-6 p-5 sm:p-6 lg:grid-cols-[14rem_1fr]">
                <div>
                    <p class="font-mono text-sm font-bold text-primary">{{ $steps[0]['n'] }}</p>
                    <h3 class="mt-1 text-2xl font-bold">{{ $steps[0]['t'] }}</h3>
                </div>
                <div>
                    <p class="max-w-xl text-muted-foreground">{{ $steps[0]['d'] }}</p>
                    <dl class="mt-5 grid max-w-xl gap-x-6 gap-y-3 sm:grid-cols-3">
                        <div><dt class="text-[11px] font-medium uppercase tracking-[0.04em] text-muted-foreground">Valor</dt><dd class="money mt-1 text-xl">R$ 180,00</dd></div>
                        <div><dt class="text-[11px] font-medium uppercase tracking-[0.04em] text-muted-foreground">Pagador</dt><dd class="mt-1 font-semibold">João Pereira</dd></div>
                        <div><dt class="text-[11px] font-medium uppercase tracking-[0.04em] text-muted-foreground">Forma</dt><dd class="mt-1 font-semibold">3 parcelas</dd></div>
                    </dl>
                </div>
            </div>

            <div class="picote"></div>
            <div class="grid gap-x-10 gap-y-6 p-5 sm:p-6 lg:grid-cols-[14rem_1fr]">
                <div>
                    <p class="font-mono text-sm font-bold text-primary">{{ $steps[1]['n'] }}</p>
                    <h3 class="mt-1 text-2xl font-bold">{{ $steps[1]['t'] }}</h3>
                </div>
                <div class="grid items-center gap-6 sm:grid-cols-[auto_1fr]">
                    <div class="w-40 rounded-md border border-border bg-card p-2" role="img" aria-label="QR Pix de demonstração, com chave fictícia">{!! $qrSvg !!}</div>
                    <div>
                        <p class="max-w-md text-muted-foreground">{{ $steps[1]['d'] }}</p>
                        <p class="mt-3 font-mono text-xs text-muted-foreground">QR de demonstração, chave Pix fictícia.</p>
                    </div>
                </div>
            </div>

            <div class="picote"></div>
            <div class="grid gap-x-10 gap-y-6 p-5 sm:p-6 lg:grid-cols-[14rem_1fr]">
                <div>
                    <p class="font-mono text-sm font-bold text-primary">{{ $steps[2]['n'] }}</p>
                    <h3 class="mt-1 text-2xl font-bold">{{ $steps[2]['t'] }}</h3>
                </div>
                <div>
                    <p class="max-w-xl text-muted-foreground">{{ $steps[2]['d'] }}</p>
                    <dl class="mt-5 max-w-md divide-y divide-border rounded-md border border-border text-[15px]">
                        <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-muted-foreground">Esperado (parcela 1/3)</dt><dd class="money">R$ 60,00</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-muted-foreground">Recebido</dt><dd class="money">R$ 60,00</dd></div>
                        <div class="flex justify-between gap-4 px-4 py-2.5"><dt class="text-muted-foreground">Diferença</dt><dd class="money text-success">R$ 0,00</dd></div>
                    </dl>
                </div>
            </div>

            <div class="picote"></div>
            <div class="grid gap-x-10 gap-y-6 p-5 sm:p-6 lg:grid-cols-[14rem_1fr]">
                <div>
                    <p class="font-mono text-sm font-bold text-primary">{{ $steps[3]['n'] }}</p>
                    <h3 class="mt-1 text-2xl font-bold">{{ $steps[3]['t'] }}</h3>
                </div>
                <div>
                    <p class="max-w-xl text-muted-foreground">{{ $steps[3]['d'] }}</p>
                    <ul class="mt-5 max-w-xl divide-y divide-border rounded-md border border-border" aria-label="Exemplo de cobrança parcelada em três vezes">
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3"><span class="text-[15px]"><b>Parcela 1/3</b> · R$ 60,00 · 10/10</span><span class="badge badge-paid"><span class="dot" aria-hidden="true"></span>Paga</span></li>
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3"><span class="text-[15px]"><b>Parcela 2/3</b> · R$ 60,00 · 10/11</span><span class="badge badge-expired"><span class="dot" aria-hidden="true"></span>Vencida</span></li>
                        <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3"><span class="text-[15px]"><b>Parcela 3/3</b> · R$ 60,00 · 10/12</span><span class="badge badge-open"><span class="dot" aria-hidden="true"></span>Aguardando</span></li>
                    </ul>
                    <p class="mt-3 max-w-xl text-sm text-muted-foreground">Estados sempre com ícone e rótulo: quitado em carimbo cheio, aguardando em ficha vazada, vencido riscado.</p>
                </div>
            </div>

            <div class="picote"></div>
            <div class="flex flex-wrap items-center justify-between gap-4 p-5 sm:p-6">
                <p class="max-w-sm text-muted-foreground">Fechou a soma das parcelas? A ficha recebe o carimbo e o recibo em PDF fica pronto.</p>
                <span id="hero-stamp" class="stamp stamp-observed" role="status"><svg viewBox="0 0 16 16" aria-hidden="true"><path d="M2.8 8.6l3.4 3.4 7-7.4" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>Quitado</span>
            </div>
        </article>
        <p class="mt-4 text-center font-mono text-xs text-muted-foreground">Dados de exemplo. Demonstração: nenhum dinheiro real se move.</p>
    </section>

    {{-- RECURSOS COM PROVA --}}
    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="rec-t">
        <div class="reveal grid gap-10 lg:grid-cols-[0.8fr_1.2fr]">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-primary text-muted-foreground">Recursos com prova</p>
                <h2 id="rec-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">O que você pode verificar no código e nos testes.</h2>
                <p class="mt-6 font-mono text-sm text-muted-foreground"><span class="counter text-foreground" data-target="{{ $testCount }}">{{ $testCount }}</span> testes PHPUnit · <span class="counter text-foreground" data-target="{{ $assertCount }}">{{ $assertCount }}</span> asserções · <span class="counter text-foreground" data-target="{{ $e2eCount }}">{{ $e2eCount }}</span> fluxos e2e</p>
            </div>
            <ul class="border-t border-border">
                @foreach ([
                    ['t' => 'BR Code com CRC16', 'd' => 'Payload EMV gerado no servidor; CRC16 conferido por teste de vetor e de adulteração.', 'p' => 'PixBrCodeTest'],
                    ['t' => 'Webhook assinado', 'd' => 'HMAC-SHA256 com carimbo de tempo e tolerância de 5 min. Rejeita assinatura ruim, token desconhecido e replay.', 'p' => 'WebhookTest'],
                    ['t' => 'Valor divergente não some', 'd' => 'Pagamento com valor diferente fica pendente na Conferência até você aceitar. Nada vira "pago" sozinho.', 'p' => 'WebhookTest'],
                    ['t' => 'Parcela e pagamento parcial', 'd' => 'Baixa por parcela e por parte do valor. A cobrança só fecha quando a soma dos pagamentos fecha o total.', 'p' => 'InstallmentAndPartialPaymentTest'],
                    ['t' => 'Importação de extrato', 'd' => 'OFX/CSV com prévia, sugestão de casamento e confirmação antes de aplicar. Nada marca pago sem você ver.', 'p' => 'StatementImportTest'],
                    ['t' => 'Idempotência real', 'd' => 'Mesmo event_id ou mesmo lançamento do extrato não duplica efeito. Reimportar é seguro.', 'p' => 'WebhookTest / StatementImportTest'],
                    ['t' => 'Recibo e exportação', 'd' => 'Recibo HTML/PDF para cobrança paga e CSV dos recebidos por período, com fórmula de planilha neutralizada.', 'p' => 'AccountAndExportTest'],
                ] as $f)
                <li class="border-b border-border py-5">
                    <h3 class="text-lg font-bold tracking-tight">{{ $f['t'] }}</h3>
                    <p class="mt-1.5 max-w-2xl text-[15px] leading-relaxed text-muted-foreground">{{ $f['d'] }}</p>
                    <p class="mt-2 text-[11px] font-medium uppercase tracking-[0.04em] text-muted-foreground">Prova: {{ $f['p'] }}</p>
                </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- LIMITES E PLANOS --}}
    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="nao-t">
        <div class="grid gap-10 lg:grid-cols-2">
            <div class="reveal">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-primary text-muted-foreground">Limites claros</p>
                <h2 id="nao-t" class="mt-3 text-3xl font-bold leading-tight tracking-tight sm:text-4xl">O que o Nulva não faz.</h2>
                <ul class="mt-6 grid gap-3 text-[15px] text-muted-foreground">
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não recebe dinheiro de verdade nem fala com PSP/banco.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não é Open Finance e não baixa extrato sozinho.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não é caixa/PDV, não controla estoque, não emite nota fiscal.</li>
                    <li class="flex gap-3"><span class="font-mono" aria-hidden="true">—</span>Não envia régua automática de cobrança nem faz recorrência.</li>
                </ul>
            </div>
            <div class="reveal ficha p-6" id="planos" style="--delay: 100ms">
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-primary text-muted-foreground">Como contratar / piloto</p>
                <h3 class="mt-3 text-2xl font-bold tracking-tight">Demonstração aberta. Piloto sob medida.</h3>
                <p class="mt-3 text-muted-foreground">O código está publicado para avaliação local. Para usar com integração real (PSP/banco, chave Pix própria, regras do seu negócio), o trabalho é feito sob encomenda.</p>
                <ul class="mt-5 grid gap-2 text-sm">
                    <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">+</span><span>Demo local: grátis, você roda na sua máquina.</span></li>
                    <li class="flex gap-3"><span class="font-mono font-bold text-success" aria-hidden="true">+</span><span>Piloto/integração: escopo e preço definidos em conversa (sem tabela inventada).</span></li>
                </ul>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="https://edsondev.com.br" class="btn btn-primary px-5" rel="noopener">Falar com o Edson</a>
                    <a href="{{ route('register') }}" class="btn btn-outline px-5">Testar a demo</a>
                </div>
            </div>
        </div>
    </section>

    {{-- FAQ --}}
    <section class="mx-auto max-w-6xl px-5 pb-20" aria-labelledby="faq-t">
        <div class="reveal grid gap-8 lg:grid-cols-[0.8fr_1.2fr]">
            <h2 id="faq-t" class="text-3xl font-bold leading-tight tracking-tight sm:text-4xl">Perguntas antes de testar.</h2>
            <div class="border-t border-border">
                @foreach ([
                    ['q' => 'O Nulva recebe o dinheiro por mim?', 'a' => 'Não. O Pix cairia direto na sua conta. O Nulva gera a ficha com QR e copia-e-cola e confere o aviso de pagamento contra a cobrança. Nesta demo a chave é fictícia.'],
                    ['q' => 'De onde vem o aviso de que o cliente pagou?', 'a' => 'De um webhook assinado (HMAC-SHA256) que seu banco ou PSP envia, ou da importação de um extrato OFX/CSV. Na demonstração você também pode simular pelo botão.'],
                    ['q' => 'E se o cliente pagar um valor diferente?', 'a' => 'A cobrança não vira paga sozinha. O aviso fica na Conferência como "valor diferente" e você decide se aceita.'],
                    ['q' => 'Posso usar com dinheiro de verdade?', 'a' => 'Ainda não nesta versão de demonstração. A chave Pix da demo é fictícia e não há integração com PSP. Para uso real, fale sobre um piloto.'],
                    ['q' => 'Meus dados ficam onde?', 'a' => 'Na sua instalação local (SQLite). O extrato importado é lido para montar a prévia e não é guardado. Não há telemetria.'],
                ] as $item)
                <details class="group border-b border-border py-4">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">{{ $item['q'] }}<span class="font-mono text-xl text-muted-foreground transition-transform group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-2 max-w-2xl text-muted-foreground">{{ $item['a'] }}</p>
                </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- CTA FINAL --}}
    <section class="mx-auto max-w-6xl px-5 pb-20">
        <div class="reveal flex flex-col items-start justify-between gap-6 border-t-2 border-field-ink pt-8 sm:flex-row sm:items-center">
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-primary text-muted-foreground">Pronto para testar</p>
                <h2 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Uma ficha. Um QR. Uma resposta clara.</h2>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('register') }}" class="btn btn-field px-4">Criar cobrança grátis</a>
                <a href="https://edsondev.com.br" class="btn btn-field-outline px-4" rel="noopener">Falar com o Edson</a>
            </div>
        </div>
    </section>
</main>

<footer class="mx-auto flex max-w-6xl flex-col gap-4 px-5 py-8 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between">
    <p>Copyright {{ date('Y') }} <a class="underline underline-offset-4 hover:text-foreground" href="https://edsondev.com.br" rel="noopener">Edson Cantuária</a>. Nulva é demonstração open source (MIT).</p>
    <nav class="flex flex-wrap gap-4" aria-label="Rodapé">
        <a class="inline-flex min-h-11 items-center underline underline-offset-4 hover:text-foreground" href="{{ route('register') }}">Criar conta</a>
        <a class="inline-flex min-h-11 items-center underline underline-offset-4 hover:text-foreground" href="{{ route('login') }}">Entrar</a>
        <a class="inline-flex min-h-11 items-center underline underline-offset-4 hover:text-foreground" href="https://github.com/edsoncantuaria/cobranca-pix">Código no GitHub</a>
    </nav>
</footer>

<script>
(() => {
    const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const canObserve = !reduce && 'IntersectionObserver' in window;
    const once = (selector, threshold, apply) => {
        const els = document.querySelectorAll(selector);
        if (!canObserve) { els.forEach(apply); return; }
        const io = new IntersectionObserver((entries) => {
            entries.forEach((e) => { if (e.isIntersecting) { apply(e.target); io.unobserve(e.target); } });
        }, { threshold });
        els.forEach((el) => io.observe(el));
    };
    // Entrada ao rolar e carimbo que encosta na ficha quando ela chega ao fim (assinatura).
    once('.reveal', 0.02, (el) => el.classList.add('is-visible'));
    once('#hero-stamp', 0.9, (el) => el.classList.add('is-stamped'));
})();
</script>
</body>
</html>
