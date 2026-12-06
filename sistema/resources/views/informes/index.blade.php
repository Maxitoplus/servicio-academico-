@extends('layouts.app')
@section('title',auth()->user()->tieneRol('cajero')?'Estados de cuenta':'Informes individuales')
@section('content')
@include('components.organizacion-visual')
@php
    $rol=auth()->user()->rol;
    $tipos=[];
    if ($rol!=='cajero') $tipos+=['academico'=>'Calificaciones','materias'=>'Materias asignadas'];
    if ($rol!=='secretaria') $tipos+=['cuenta'=>'Estado de cuenta'];
@endphp
<div class="sa-organizacion">
    <div class="sa-page-heading"><div><h1>{{ $rol==='cajero'?'Estados de cuenta':'Informes individuales' }}</h1><p class="sub">{{ $rol==='cajero'?'Consulta los adeudos y movimientos financieros de cada inscripción.':'Elige el informe y localiza al alumno que deseas consultar.' }}</p></div></div>
    <section class="card so-filter-card">
        @if(count($tipos)>1)
        <nav class="so-tabs" aria-label="Tipo de informe">
            @foreach($tipos as $clave=>$titulo)
                <a class="so-tab" @if($tipo===$clave) aria-current="page" @endif href="{{ route('informes.index',array_filter(['tipo'=>$clave,'buscar'=>$d['buscar']??null,'ciclo'=>$d['ciclo']??null],fn($v)=>$v!==null && $v!=='')) }}">{{ $titulo }}</a>
            @endforeach
        </nav>
        @endif
        @if($errors->any())
            <div class="sa-notice sa-bad" role="alert">{{ $errors->first() }}</div>
        @endif
        <form method="GET" action="{{ route('informes.index') }}">
            <input type="hidden" name="tipo" value="{{ $tipo }}">
            <div class="so-report-filters">
                <div class="sa-field"><label for="informe-buscar">Buscar alumno</label><input id="informe-buscar" name="buscar" value="{{ $d['buscar']??'' }}" placeholder="Nombre, apellido o matrícula" maxlength="120"></div>
                <div class="sa-field"><label for="informe-ciclo">Ciclo escolar</label><select id="informe-ciclo" name="ciclo"><option value="">Todos los ciclos</option>
                    @foreach($ciclos as $c)
                        <option value="{{ $c->id }}" @selected(($d['ciclo']??null)==$c->id)>{{ $c->nombre }}</option>
                    @endforeach
                </select></div>
                <div class="so-actions"><button class="btn p">Buscar</button><a class="btn s" href="{{ route('informes.index',['tipo'=>$tipo]) }}">Limpiar</a></div>
            </div>
            @if($tipo==='cuenta')
                <label class="so-check"><input type="checkbox" name="pendientes" value="1" @checked($pendientes)> Mostrar solo alumnos con adeudo</label>
            @endif
        </form>
    </section>
    <section class="card">
        <div class="so-heading"><div><h2>{{ $pendientes?'Alumnos con adeudos':'Inscripciones encontradas' }}</h2><p class="sub">{{ $tipos[$tipo] }} · Una fila por inscripción.</p></div><span class="sa-chip">{{ $registros->total() }} registros</span></div>
        <div class="so-table-wrap"><table class="so-results{{ $tipo==='cuenta'?' so-results-finanzas':'' }}"><colgroup><col><col><col>@if($tipo==='cuenta')<col class="sa-informe-money-col">@endif<col class="sa-informe-action-col"></colgroup><thead><tr><th>Alumno</th><th>Grupo y ciclo</th><th>Estado</th>
            @if($tipo==='cuenta')
                <th class="so-money">Adeudo (MXN)</th>
            @endif
            <th scope="col" class="so-action-cell">Acción</th></tr></thead><tbody>
            @forelse($registros as $i)
                <tr><td><strong>{{ $i->nombres }} {{ $i->apellido_paterno }} {{ $i->apellido_materno }}</strong><small class="sa-line">{{ $i->matricula }}</small></td><td>{{ $i->grado }}° {{ $i->nombre_grupo }}<small class="sa-line">{{ $i->ciclo }}</small></td><td><span class="sa-status {{ $i->estatus==='Activa'?'sa-status-active':'sa-status-neutral' }}">{{ $i->estatus }}</span></td>
                    @if($tipo==='cuenta')
                        <td class="so-money">${{ number_format($i->pendiente,2) }}</td>
                    @endif
                    <td class="so-action-cell"><a class="btn s" href="{{ route('informes.ver',[$i->id,$tipo]) }}">{{ $rol==='cajero'?'Ver cuenta':'Consultar' }}</a></td></tr>
            @empty
                <tr><td colspan="{{ $tipo==='cuenta'?5:4 }}" class="so-empty">No hay registros para estos filtros.</td></tr>
            @endforelse
        </tbody></table></div>
        <div class="sa-pagination">
            @if(!$registros->onFirstPage())
                <a class="btn s" href="{{ $registros->previousPageUrl() }}">Anterior</a>
            @endif
            <span>Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }}</span>
            @if($registros->hasMorePages())
                <a class="btn s" href="{{ $registros->nextPageUrl() }}">Siguiente</a>
            @endif
        </div>
    </section>
</div>
@endsection
