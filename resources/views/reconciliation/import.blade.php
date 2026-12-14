@extends('layouts.app')
@section('title', 'Importar extrato')
@section('content')
<div class="flex flex-wrap items-end justify-between gap-3">
    <div>
        <p class="font-mono text-xs uppercase tracking-wider text-muted-foreground">Conciliação</p>
        <h1 class="page-title">Importar extrato</h1>
    </div>
    <a href="{{ route('reconciliation.index') }}" class="btn btn-outline">Voltar à conferência</a>
</div>
<div class="mt-4">@include('partials.demo-notice')</div>

<div class="mt-6 grid max-w-3xl gap-6">
    <x-card title="Envie o extrato do banco" id="envio" text="O Nulva lê o arquivo e sugere quais cobranças abertas combinam com os créditos recebidos. Nada é marcado como pago sem a sua confirmação.">
        <form method="POST" action="{{ route('statement.preview') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div>
                <label for="statement" class="label">Arquivo do extrato (OFX ou CSV)</label>
                <input id="statement" name="statement" type="file" accept=".ofx,.qfx,.ofc,.csv,.txt,.xml,application/x-ofx,text/csv,text/plain" required class="field h-auto py-2 file:mr-3 file:rounded-md file:border-0 file:bg-muted file:px-3 file:py-2 file:text-sm file:font-semibold file:text-foreground">
                <p class="mt-2 text-sm text-muted-foreground">Limite de 2 MB e até 2.000 lançamentos. O arquivo não é guardado.</p>
                @error('statement')<p class="field-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="tolerance_days" class="label">Tolerância de data (dias)</label>
                    <input id="tolerance_days" name="tolerance_days" type="number" min="0" max="60" step="1" value="{{ old('tolerance_days', 5) }}" class="field">
                    <p class="mt-2 text-sm text-muted-foreground">Distância aceita entre o crédito e o vencimento para sugerir casamento.</p>
                    @error('tolerance_days')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tolerance_amount" class="label">Tolerância de valor (R$)</label>
                    <input id="tolerance_amount" name="tolerance_amount" type="text" inputmode="decimal" placeholder="0,00" value="{{ old('tolerance_amount') }}" class="field">
                    <p class="mt-2 text-sm text-muted-foreground">Diferença máxima para sugerir uma cobrança de valor próximo. A diferença continua pedindo a sua decisão ao aplicar.</p>
                    @error('tolerance_amount')<p class="field-error" role="alert">{{ $message }}</p>@enderror
                </div>
            </div>
            <p class="rounded-md border border-border bg-sheet p-4 text-sm text-muted-foreground"><strong class="text-foreground">Privacidade:</strong> não envie extrato real com saldo ou identificação em ambiente de demonstração. Para testar, use os arquivos de exemplo sintéticos abaixo. O arquivo enviado é lido só para montar a prévia e não é guardado.</p>
            <div class="flex flex-wrap items-center gap-3">
                <button class="btn btn-primary">@include('partials.icon', ['name' => 'upload', 'class' => 'size-4']) Ler extrato</button>
                <span class="text-sm text-muted-foreground">Você vai conferir a prévia antes de aplicar.</span>
            </div>
        </form>
    </x-card>

    <x-card title="Onde baixar o arquivo" id="onde">
        <ol class="list-decimal space-y-2 pl-5 text-sm text-muted-foreground">
            <li>Abra o aplicativo ou site do seu banco e entre no extrato da conta.</li>
            <li>Escolha o período que quer conferir.</li>
            <li>Procure por <strong class="text-foreground">Exportar</strong>, <strong class="text-foreground">Salvar</strong> ou <strong class="text-foreground">Baixar</strong> e escolha o formato <strong class="text-foreground">OFX</strong> (quando houver) ou <strong class="text-foreground">CSV</strong>.</li>
            <li>Envie o arquivo aqui. O Nulva não se conecta ao banco e não baixa o extrato sozinho.</li>
        </ol>
        <div class="mt-5 rounded-md border border-border bg-sheet p-4">
            <p class="text-sm font-semibold">Arquivos de exemplo para testar</p>
            <p class="mt-1 text-sm text-muted-foreground">São arquivos sintéticos, com dados fictícios, coerentes com as cobranças de demonstração.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <a href="{{ route('statement.example', 'exemplo.ofx') }}" class="btn btn-outline h-11">Baixar exemplo OFX</a>
                <a href="{{ route('statement.example', 'exemplo.csv') }}" class="btn btn-outline h-11">Baixar exemplo CSV</a>
            </div>
        </div>
    </x-card>
</div>
@endsection
