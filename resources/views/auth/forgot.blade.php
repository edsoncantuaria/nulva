@extends('layouts.auth')
@section('title', 'Recuperar acesso')
@section('content')
    <h1 class="text-3xl font-bold tracking-tight">Segunda via da senha</h1>
    <p class="mt-2 text-muted-foreground">Informe o e-mail da conta. Um link para criar uma nova senha será enviado.</p>
    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">@csrf
        <div>
            <label for="email" class="label">E-mail</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username" autofocus class="field">
            @error('email')<p class="field-error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-primary w-full">Enviar link</button>
    </form>
    <p class="mt-8 text-center text-sm"><a href="{{ route('login') }}" class="font-semibold underline underline-offset-4">Voltar para entrar</a></p>
@endsection
