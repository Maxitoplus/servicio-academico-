@extends('layouts.app')
@section('title','Editar expediente')
@section('content')
<div class="sa-page-heading"><div><p class="sa-overline">Control escolar / Alumnos</p><h1>Editar expediente</h1><p>{{ $alumno->nombres }} {{ $alumno->apellido_paterno }}</p></div><a class="btn s" href="{{ route('alumnos.show',$alumno) }}">Volver al expediente</a></div>
@if($errors->any())
<div class="sa-notice sa-bad" role="alert">
@foreach($errors->all() as $error)
<p>{{ $error }}</p>
@endforeach
</div>
@endif
<section class="card ce-panel" style="padding:24px">
<form action="{{ route('alumnos.update',$alumno) }}" method="POST" enctype="multipart/form-data">
@csrf
@method('PUT')
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:18px">
@foreach(['matricula'=>['Matrícula',20,true],'curp'=>['CURP',18,(bool)$alumno->curp],'nombres'=>['Nombres',100,true],'apellido_paterno'=>['Apellido paterno',60,true],'apellido_materno'=>['Apellido materno',60,false]] as $campo=>$def)
<label style="display:grid;gap:7px">{{ $def[0] }}
<input name="{{ $campo }}" maxlength="{{ $def[1] }}" value="{{ old($campo,$alumno->{$campo}) }}" @if($def[2]) required @endif>
</label>
@endforeach
<label style="display:grid;gap:7px">Fecha de nacimiento<input type="date" name="fecha_nacimiento" max="{{ now('America/Monterrey')->toDateString() }}" value="{{ old('fecha_nacimiento',$alumno->fecha_nacimiento) }}" @required($alumno->fecha_nacimiento)></label>
<label style="display:grid;gap:7px">Estado escolar<select name="estatus" required>
@foreach(['Activo','Baja','Egresado'] as $estado)
<option value="{{ $estado }}" @selected(old('estatus',$alumno->estatus)===$estado)>{{ $estado }}</option>
@endforeach
</select></label>
<label style="display:grid;gap:7px">Reemplazar fotografía (JPG/PNG)<input type="file" name="foto" accept="image/jpeg,image/png"></label>
<label style="display:grid;gap:7px">Reemplazar documento PDF<input type="file" name="documento" accept="application/pdf"></label>
</div>
<p>Si no seleccionas un archivo, se conserva el anterior. Cierra las inscripciones activas antes de cambiar el estado a Baja o Egresado.</p>
<button class="btn p" type="submit">Guardar cambios</button>
</form>
</section>
@endsection
