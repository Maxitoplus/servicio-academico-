@extends('layouts.app')
@section('title','Configuración institucional')
@section('content')
<div class="sa-page-heading"><div><h1>Configuración institucional</h1><p class="sub">Datos generales de la escuela.</p></div></div>
@if(session('exito'))<p role="status" class="sa-notice sa-good">{{ session('exito') }}</p>@endif
@if($errors->any())<div role="alert" class="sa-notice sa-bad">@foreach($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
<section class="sa-surface" style="max-width:720px"><form method="POST" action="{{ route('admin.configuracion.guardar') }}">@csrf @method('PUT')
<div class="sa-admin-field"><label for="nombre">Nombre de la institución *</label><input id="nombre" name="nombre" value="{{ old('nombre',$datos->nombre) }}" maxlength="120" required></div>
<div class="sa-admin-field"><label for="telefono">Teléfono (opcional)</label><input id="telefono" name="telefono" type="tel" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="{{ old('telefono',$datos->telefono) }}"></div>
<div class="sa-admin-field"><label for="correo">Correo institucional (opcional)</label><input id="correo" name="correo" type="email" maxlength="150" value="{{ old('correo',$datos->correo) }}"></div>
<button class="btn p">Guardar cambios</button></form></section>
@endsection
