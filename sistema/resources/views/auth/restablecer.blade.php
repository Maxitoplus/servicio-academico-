@extends('auth.layout')
@section('title','Nueva contraseña')
@section('content')
<h1>Nueva contraseña</h1>
<p>Utiliza al menos 12 caracteres, mayúsculas, minúsculas y números. La verificación en dos pasos se conserva.</p>
<form method="POST" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <label for="email">Correo electrónico</label>
    <input id="email" name="email" type="email" value="{{ old('email',$email) }}" autocomplete="email" required>
    <label for="password">Nueva contraseña</label>
    <input id="password" name="password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    <label for="password_confirmation">Confirmar contraseña</label>
    <input id="password_confirmation" name="password_confirmation" type="password" minlength="12" maxlength="72" autocomplete="new-password" required>
    <button class="btn" type="submit">Guardar contraseña</button>
</form>
<a class="btn secondary" href="{{ route('password.request') }}">Solicitar otro enlace</a>
@endsection
