@extends('layouts.app')
@section('title','Informe individual')
@section('content')
@include('components.organizacion-visual')
<div class="sa-organizacion">
    <div class="sa-page-heading sa-print-hide">
        <div><h1>Informe individual</h1><p class="sub">Consulta y descarga la información de esta inscripción.</p></div>
        <div class="sa-actions">@if(auth()->user()->tieneRol('alumno','tutor'))
            <a class="btn s" href="{{ route(auth()->user()->tieneRol('alumno')?'seguimiento.alumno':'tutor.index',['alumno'=>$inscripcion->alumno_id,'inscripcion'=>$inscripcion->id]) }}#portal-{{ ['academico'=>'calificaciones','materias'=>'materias','cuenta'=>'finanzas'][$tipo] }}">Volver al expediente</a>
        @else
            <a class="btn s" href="{{ route('informes.index',['tipo'=>$tipo]) }}">Volver a informes</a>
        @endif
        <button type="button" class="btn s" onclick="window.print()">Imprimir</button><a class="btn p" href="{{ route('informes.ver',[$inscripcion->id,$tipo,'pdf'=>1]) }}">Descargar PDF</a></div>
    </div>
    <section class="card sa-print-hide">
        <h2>{{ $inscripcion->nombres }} {{ $inscripcion->apellido_paterno }} {{ $inscripcion->apellido_materno }}</h2>
        <div class="so-summary"><div><small>Matrícula</small><strong>{{ $inscripcion->matricula }}</strong></div><div><small>Grupo</small><strong>{{ $inscripcion->grado }}° {{ $inscripcion->nombre_grupo }}</strong></div><div><small>Ciclo escolar</small><strong>{{ $inscripcion->ciclo }}</strong></div><div><small>Estado</small><strong>{{ $inscripcion->estatus }}</strong></div></div>
    </section>
    <nav class="so-tabs sa-print-hide" aria-label="Informes de esta inscripción">
        @foreach(['academico'=>'Calificaciones','materias'=>'Materias asignadas','cuenta'=>'Estado de cuenta'] as $clave=>$titulo)
            @if(($clave==='cuenta' && auth()->user()->rol!=='secretaria') || ($clave!=='cuenta' && auth()->user()->rol!=='cajero'))
                <a class="so-tab" @if($tipo===$clave) aria-current="page" @endif href="{{ route('informes.ver',[$inscripcion->id,$clave]) }}">{{ $titulo }}</a>
            @endif
        @endforeach
    </nav>
    <section class="card so-report-content">@include('informes.contenido')</section>
</div>
@endsection
