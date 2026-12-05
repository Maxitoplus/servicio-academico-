@extends('layouts.app')
@section('title','Editar usuario')
@section('content')
<div class="sa-page-heading"><div><p class="sa-overline">Administración / Usuarios</p><h1>Editar usuario</h1><p class="sub">Actualiza el nombre y correo de acceso.</p></div><a class="btn s" href="{{ route('escolar.usuarios') }}">Volver a usuarios</a></div>
@if($errors->any())<div class="sa-notice sa-bad" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<section class="card">
    <div class="sa-person"><div class="sa-avatar">{{ mb_substr($usuario->name,0,1) }}</div><div><h2>{{ $usuario->name }}</h2><p>{{ $usuario->nombre_rol }} · {{ $usuario->activo ? 'Activo' : 'Inactivo' }}</p></div></div>
    <form action="{{ route('escolar.usuarios.update',$usuario) }}" method="POST">
        @csrf @method('PUT')
        <div class="sa-fields">
            <div class="sa-field"><label for="name">Nombre completo</label><input id="name" name="name" value="{{ old('name',$usuario->name) }}" maxlength="255" required></div>
            <div class="sa-field"><label for="email">Correo de acceso</label><input id="email" type="email" name="email" value="{{ old('email',$usuario->email) }}" maxlength="255" required></div>
        </div>
        <p class="sa-prose">Verifica la identidad y el nuevo correo antes de guardar. El rol, la contraseña y la autenticación de dos factores se conservan para proteger el acceso y los vínculos escolares.</p>
        <div class="sa-actions"><button class="btn p" type="submit">Guardar cambios</button><a class="btn s" href="{{ route('escolar.usuarios') }}">Cancelar</a></div>
    </form>
</section>
@endsection
