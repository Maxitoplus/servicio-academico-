@extends('layouts.app')
@section('title','Calificaciones del grupo')
@section('content')
<div class="head"><div><h1>{{ $gm->materia }}</h1><p class="sub">Grupo {{ $gm->grado }}{{ $gm->nombre_grupo }} · {{ $gm->ciclo }}</p></div><a class="btn s" href="{{ route('seguimiento.docente') }}">Volver a mis clases</a></div>
@include('seguimiento.mensajes')
<section class="card ac-panel"><form method="GET" action="{{ route('seguimiento.docente.grupo',$gm->id) }}" class="ac-row"><label for="periodo">Periodo de evaluación</label><select id="periodo" name="periodo" style="min-height:44px;font-size:16px">@foreach($periodos as $p)<option @selected($periodo===$p)>{{ $p }}</option>@endforeach</select><button class="btn p">Consultar</button></form></section>
<section class="card ac-panel"><h2>Alumnos del grupo</h2><div class="ac-list">
@forelse($alumnos as $a)<div class="ac-item"><strong>{{ $a->nombres }} {{ $a->apellido_paterno }} {{ $a->apellido_materno }}</strong><span class="ac-small">{{ $a->matricula }}</span>
@if($a->calificacion!==null)<p>Calificación: <strong>{{ $a->calificacion }}</strong> · {{ $a->observaciones ?? 'Sin observaciones' }}</p>@else
<details @if($errors->any() && old('inscripcion_id')==$a->id) open @endif><summary>Registrar calificación</summary>
<form method="POST" action="{{ route('seguimiento.docente.nota',$gm->id) }}">@csrf<input type="hidden" name="inscripcion_id" value="{{ $a->id }}"><input type="hidden" name="periodo" value="{{ $periodo }}">
<div class="ac-field"><label for="nota-{{ $a->id }}">Calificación (0 a 10)</label><input id="nota-{{ $a->id }}" name="calificacion" type="number" min="0" max="10" step="0.01" required value="{{ old('inscripcion_id')==$a->id?old('calificacion'):'' }}"></div><div class="ac-field"><label for="obs-{{ $a->id }}">Observaciones (opcional)</label><textarea id="obs-{{ $a->id }}" name="observaciones" maxlength="500">{{ old('inscripcion_id')==$a->id?old('observaciones'):'' }}</textarea></div><button class="btn p">Guardar calificación</button>
</form></details>@endif</div>@empty<p>No hay alumnos activos inscritos en este grupo.</p>@endforelse</div>
<div class="ac-pager">@if(!$alumnos->onFirstPage())<a class="btn s" href="{{ $alumnos->previousPageUrl() }}">Anterior</a>@endif Página {{ $alumnos->currentPage() }} de {{ $alumnos->lastPage() }} @if($alumnos->hasMorePages())<a class="btn s" href="{{ $alumnos->nextPageUrl() }}">Siguiente</a>@endif</div>
</section>@include('seguimiento.estilos')
@endsection
