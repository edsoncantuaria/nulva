@extends('layouts.app')
@section('title', 'Configurações')
@section('content')
<h1 class="text-3xl font-bold tracking-tight">Configurações</h1>
<div class="mt-6 grid max-w-3xl gap-6">
    <x-card title="Quem recebe" id="rec" text="Aparece no QR das próximas cobranças. Sem chave informada, usamos a chave fictícia de demonstração.">
        <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="space-y-5">@csrf @method('PUT')
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="merchant_name" class="label">Nome do recebedor</label><input id="merchant_name" name="merchant_name" value="{{ old('merchant_name', $user->merchant_name) }}" maxlength="25" required class="field">@error('merchant_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="merchant_city" class="label">Cidade</label><input id="merchant_city" name="merchant_city" value="{{ old('merchant_city', $user->merchant_city) }}" maxlength="15" required class="field">@error('merchant_city')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
            <div>
                <label for="pix_key" class="label">Chave Pix <span class="font-normal text-muted-foreground">(opcional)</span></label>
                <input id="pix_key" name="pix_key" value="{{ old('pix_key', $user->pix_key) }}" maxlength="77" placeholder="CPF, CNPJ, e-mail, +5511999998888 ou chave aleatória" class="field" aria-describedby="pix-key-help">
                <p id="pix-key-help" class="mt-1.5 text-xs text-muted-foreground">Em demonstração, a chave padrão é fictícia ({{ config('nulva.pix_key') }}) e nenhum dinheiro real é movimentado.</p>
                @error('pix_key')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="merchant_logo" class="label">Logotipo de quem recebe <span class="font-normal text-muted-foreground">(opcional)</span></label>
                <div class="flex items-center gap-3">
                    <img id="merchant-logo-preview" src="{{ $user->merchant_logo }}" alt="Logotipo atual" class="size-14 rounded-md border border-border object-cover" @if (!$user->merchant_logo) hidden @endif>
                    <input id="merchant_logo" name="merchant_logo" type="file" accept="image/png,image/jpeg,image/webp" class="field">
                </div>
                <p class="mt-1.5 text-xs text-muted-foreground">Aparece no painel e na ficha pública. PNG, JPEG ou WebP até 512 KB.</p>
                @error('merchant_logo')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex justify-end"><button class="btn btn-primary">Salvar</button></div>
        </form>
    </x-card>

    <x-card title="Sua conta" id="conta">
        <form method="POST" action="{{ route('settings.account') }}" class="space-y-5">@csrf @method('PUT')
            <div class="grid gap-5 sm:grid-cols-2">
                <div><label for="name" class="label">Nome</label><input id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100" autocomplete="name" class="field">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="email" class="label">E-mail</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username" class="field">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="flex justify-end"><button class="btn btn-primary">Salvar conta</button></div>
        </form>
        <form method="POST" action="{{ route('settings.password') }}" class="mt-7 space-y-5 border-t border-border pt-6">@csrf @method('PUT')
            <h3 class="font-semibold text-muted-foreground">Alteração de senha</h3>
            <div class="grid gap-5 sm:grid-cols-3">
                <div><label for="current_password" class="label">Senha atual</label><input id="current_password" name="current_password" type="password" required autocomplete="current-password" class="field">@error('current_password')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="new_password" class="label">Nova senha</label><input id="new_password" name="password" type="password" required minlength="8" autocomplete="new-password" class="field">@error('password')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div><label for="new_password_confirmation" class="label">Repetir nova senha</label><input id="new_password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="field"></div>
            </div>
            <div class="flex justify-end"><button class="btn btn-outline">Alterar senha</button></div>
        </form>
    </x-card>

    <x-card title="Aviso de pagamento (webhook)" id="hook" text="Cada aviso é assinado com HMAC-SHA256 e conferido contra as suas cobranças. Reenviar o mesmo event_id não duplica nada.">
        <div x-data="copyCode(@js($webhookUrl))">
            <p class="label">Endereço (URL)</p>
            <div class="flex gap-2"><p class="min-w-0 flex-1 break-all rounded-md border border-border bg-sheet p-3 font-mono text-xs">{{ $webhookUrl }}</p>
                <button type="button" @click="copy()" class="btn btn-outline h-auto" x-text="done ? 'Copiado' : 'Copiar'">Copiar</button></div>
        </div>
        <div class="mt-4" x-data="{ show: false }">
            <p class="label">Segredo</p>
            <div class="flex gap-2"><p class="min-w-0 flex-1 break-all rounded-md border border-border bg-sheet p-3 font-mono text-xs"><span x-show="!show">••••••••••••••••••••••••</span><span x-show="show" x-cloak>{{ $user->webhook_secret }}</span></p>
                <button type="button" class="btn btn-outline h-auto" @click="show = !show" :aria-pressed="show" x-text="show ? 'Ocultar' : 'Mostrar'">Mostrar</button></div>
        </div>
        <p class="label mt-4">Exemplo de cabeçalho de assinatura</p>
        <pre class="overflow-x-auto rounded-md bg-muted p-4 font-mono text-xs leading-relaxed text-foreground">X-Nulva-Signature: t=&lt;unix&gt;,v1=HMAC_SHA256("&lt;unix&gt;.&lt;corpo&gt;", segredo)
{"event_id":"abc-1","txid":"NULVA…","amount_cents":2500}</pre>
        <form method="POST" action="{{ route('settings.webhook') }}" class="mt-5 flex justify-end" data-confirm="Renovar endereço e segredo do webhook?" data-confirm-text="O endereço e o segredo atuais param de funcionar na hora. Atualize quem envia os avisos." data-confirm-label="Renovar" data-confirm-tone="danger">@csrf
            <button class="btn btn-outline">Renovar endereço e segredo</button>
        </form>
    </x-card>

    <x-card title="Apagar minha conta" id="risco" :danger="true">
        <p class="text-muted-foreground">Ao apagar a conta, todas as cobranças emitidas, recibos e registros de conferência são removidos de forma permanente e não podem ser recuperados. Os links enviados aos pagadores deixam de funcionar.</p>
        <form method="POST" action="{{ route('settings.destroy') }}" class="mt-5 space-y-4" data-confirm="Apagar sua conta para sempre?" data-confirm-text="Todas as cobranças, recibos e conferências serão removidos. Isto não pode ser desfeito." data-confirm-label="Apagar minha conta" data-confirm-tone="danger">@csrf @method('DELETE')
            <div class="max-w-xs"><label for="del_password" class="label">Digite sua senha para confirmar</label><input id="del_password" name="current_password" type="password" required autocomplete="current-password" class="field">
                @if ($errors->has('current_password') && old('_form') === 'del')<p class="field-error">{{ $errors->first('current_password') }}</p>@endif</div>
            <input type="hidden" name="_form" value="del">
            <div class="flex justify-end"><button class="btn btn-danger">Apagar minha conta</button></div>
        </form>
    </x-card>
</div>
@endsection
