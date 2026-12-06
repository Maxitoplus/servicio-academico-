@extends('layouts.app')
@section('title','Mi espacio docente')
@section('content')
@include('components.organizacion-visual')
<div class="head"><div><h1>Mi espacio docente</h1><p class="sub">Consulta tus clases y registra calificaciones.</p></div></div>
@if(!$docente)<section class="card ac-panel">Tu cuenta aún no está vinculada a un expediente docente activo. Comunícate con administración.</section>@else
<section class="card ac-panel"><h2>Mis materias y grupos</h2><div class="sa-portal-card-grid">@forelse($asignaciones as $m)<div class="ac-item"><div style="flex:1"><strong>{{ $m->materia }}</strong><span class="ac-small">Grupo {{ $m->grado }}{{ $m->nombre_grupo }} · {{ $m->ciclo }}</span></div><a class="btn p" href="{{ route('seguimiento.docente.grupo',$m->id) }}">Ver alumnos y calificar</a></div>@empty<p>No tienes materias asignadas en ciclos activos.</p>@endforelse</div></section>
<section class="card ac-panel"><div class="sa-page-heading"><h2>Mi horario semanal</h2><button type="button" class="btn s sa-print-hide" onclick="window.print()">Imprimir</button></div>@include('seguimiento.tabla-horarios',['mostrarGrupo'=>true])</section>
@endif
@include('seguimiento.estilos')
@endsection
