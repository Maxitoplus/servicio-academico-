@extends('auth.layout')
@section('title','Recuperar acceso')
@section('content')
<h1>Recuperar acceso</h1>
<p>Introduce el correo asociado a tu cuenta. Te enviaremos un enlace temporal si la cuenta está habilitada.</p>
@if(session('status'))
    <p role="status">{{ session('status') }}</p>
@endif
<form method="POST" action="{{ route('password.email') }}">
    @csrf
    <label for="email">Correo electrónico</label>
    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" maxlength="255" required autofocus>
    <button class="btn" type="submit">Enviar enlace</button>
</form>
<a class="btn secondary" href="{{ route('login') }}">Volver al inicio de sesión</a>
@endsection
