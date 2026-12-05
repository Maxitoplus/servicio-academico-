@extends('layouts.app')
@section('title','Horarios escolares')
@section('content')
<div class="head"><div><h1>Horarios escolares</h1><p class="sub">Organiza las clases de los grupos.</p></div></div>
@include('seguimiento.mensajes')
<section class="card ac-panel">
<details @if($errors->any() || $horarios->total()===0) open @endif><summary>+ Registrar horario</summary>
<form method="POST" action="{{ route('seguimiento.horarios.store') }}">@csrf
    <div class="ac-grid">
        <div class="ac-field"><label for="materia">Materia y grupo</label><select id="materia" name="grupo_materia_id" required><option value="">Seleccionar</option>@foreach($materias as $m)<option value="{{ $m->id }}" @selected(old('grupo_materia_id')==$m->id)>{{ $m->grado }}{{ $m->nombre_grupo }} · {{ $m->materia }} · {{ $m->docente }} {{ $m->apellidos }}</option>@endforeach</select></div>
        <div class="ac-field"><label for="dia">Día</label><select name="dia" id="dia" required>@foreach($dias as $id=>$dia)<option value="{{ $id }}" @selected(old('dia')==$id)>{{ $dia }}</option>@endforeach</select></div>
        <div class="ac-field"><label for="inicio">Hora de inicio</label><input type="time" id="inicio" name="inicio" value="{{ old('inicio','08:00') }}" required></div>
        <div class="ac-field"><label for="fin">Hora de término</label><input type="time" id="fin" name="fin" value="{{ old('fin','09:00') }}" required></div>
        <div class="ac-field"><label for="aula">Aula (opcional)</label><input id="aula" name="aula" maxlength="50" value="{{ old('aula') }}"></div>
    </div>
    @if($materias->isEmpty())<p>Asigna primero una materia a un docente en Organización académica.</p>@endif
    <button class="btn p" @disabled($materias->isEmpty())>Guardar horario</button>
</form></details></section>
<section class="card ac-panel ac-scroll"><h2>Clases registradas</h2>
<table><thead><tr><th>Día y hora</th><th>Clase</th><th>Docente</th><th>Acción</th></tr></thead><tbody>
@forelse($horarios as $h)<tr><td><strong>{{ $dias[$h->dia] }}</strong><span class="ac-small">{{ substr($h->inicio,0,5) }} – {{ substr($h->fin,0,5) }}</span></td><td>{{ $h->materia }}<span class="ac-small">{{ $h->grado }}{{ $h->nombre_grupo }} · {{ $h->ciclo }} · {{ $h->aula ?? 'Sin aula' }}</span></td><td>{{ $h->docente }} {{ $h->apellidos }}</td><td><form method="POST" action="{{ route('seguimiento.horarios.destroy',$h->id) }}" onsubmit="return confirm('¿Retirar este horario?')">@csrf @method('DELETE')<button class="btn s">Retirar</button></form></td></tr>@empty<tr><td colspan="4">No hay horarios registrados.</td></tr>@endforelse
</tbody></table><div class="ac-pager">@if(!$horarios->onFirstPage())<a class="btn s" href="{{ $horarios->previousPageUrl() }}">Anterior</a>@endif Página {{ $horarios->currentPage() }} de {{ $horarios->lastPage() }} @if($horarios->hasMorePages())<a class="btn s" href="{{ $horarios->nextPageUrl() }}">Siguiente</a>@endif</div>
</section>@include('seguimiento.estilos')
@endsection
