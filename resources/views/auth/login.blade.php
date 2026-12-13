@extends('layouts.auth')
@section('title', 'Entrar')
@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Entrar no Nulva</h1>
    <p class="mt-2 text-muted-foreground">Suas fichas de cobrança e a conferência dos pagamentos.</p>
    <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">@csrf
        <div>
            <label for="email" class="label">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus class="field" @error('email') aria-invalid="true" aria-describedby="email-erro" @enderror>
            @error('email')<p id="email-erro" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div>
            <div class="flex items-baseline justify-between"><label for="password" class="label">Senha</label><a href="{{ route('password.request') }}" class="text-sm font-medium underline underline-offset-4">Recuperar senha</a></div>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="field">
        </div>
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" class="size-4 accent-primary"> Manter conectado neste aparelho</label>
        <button class="btn btn-primary w-full">Entrar</button>
    </form>
    <p class="mt-8 text-center text-sm text-muted-foreground">Ainda não tem conta? <a href="{{ route('register') }}" class="font-semibold text-foreground underline underline-offset-4">Criar conta</a></p>
@endsection
