@extends('layouts.app')
@section('title','Finanzas escolares')
@section('content')
<div class="head"><div><h1>Finanzas escolares</h1><p class="sub">Consulta y cobra los cargos de cada alumno.</p></div></div>
@include('finanzas.mensajes')
<div class="fin-actions"><a class="btn s" href="{{ route('informes.index',['tipo'=>'cuenta','pendientes'=>1]) }}">Alumnos con adeudo</a><a class="btn s" href="{{ route('finanzas.movimientos') }}">Historial de pagos</a>@if(auth()->user()->tieneRol('administrador'))<a class="btn s" href="{{ route('finanzas.conceptos') }}">Conceptos de cobro</a>@endif</div>
<div class="fin-grid" aria-label="Resumen de resultados">
    @foreach(['cargos'=>'Importe asignado','abonado'=>'Total abonado','saldo'=>'Saldo pendiente'] as $k=>$label)
        <div class="fin-stat">{{ $label }}<strong>${{ number_format($resumen->{$k},2) }}</strong><small>Resultados del filtro</small></div>
    @endforeach
</div>
<section class="card fin-panel">
    <details class="fin-toggle" @if($errors->has('inscripcion_id') || $errors->has('concepto_pago_id') || $errors->has('periodo') || $errors->has('vence')) open @endif>
        <summary>+ Generar cargo escolar</summary>
        <form method="POST" action="{{ route('finanzas.cargos.store') }}">@csrf
            <div class="fin-grid">
                <div class="fin-field"><label for="inscripcion_id">Alumno e inscripción</label><select id="inscripcion_id" name="inscripcion_id" required><option value="">Selecciona un alumno</option>@foreach($inscripciones as $i)<option value="{{ $i->id }}" @selected(old('inscripcion_id')==$i->id)>{{ $i->matricula }} - {{ $i->nombres }} {{ $i->apellido_paterno }} {{ $i->apellido_materno }} ({{ $i->grado }}{{ $i->nombre_grupo }}, {{ $i->ciclo }})</option>@endforeach</select></div>
                <div class="fin-field"><label for="concepto_pago_id">Concepto</label><select id="concepto_pago_id" name="concepto_pago_id" required><option value="">Selecciona un concepto</option>@foreach($conceptos->where('activo',true) as $c)<option value="{{ $c->id }}" @selected(old('concepto_pago_id')==$c->id)>{{ $c->nombre }} — ${{ number_format($c->importe,2) }}</option>@endforeach</select></div>
                <div class="fin-field"><label for="periodo">Mes del cargo</label><input id="periodo" type="month" name="periodo" value="{{ old('periodo',now('America/Monterrey')->format('Y-m')) }}" required></div>
                <div class="fin-field"><label for="vence">Fecha límite de pago</label><input id="vence" type="date" name="vence" min="{{ now('America/Monterrey')->toDateString() }}" value="{{ old('vence',now('America/Monterrey')->addDays(7)->toDateString()) }}" required></div>
            </div>
            <p class="fin-muted">El mes debe pertenecer al ciclo de la inscripción y el vencimiento no puede ser anterior a hoy. El importe se obtiene del catálogo. El cargo no registra dinero recibido.</p>
            <button class="btn p" type="submit">Generar cargo</button>
        </form>
    </details>
</section>
<section class="card fin-panel">
    <form method="GET" action="{{ route('finanzas.index') }}">
        <div class="fin-inline"><div class="fin-field"><label for="buscar">Buscar alumno o referencia</label><input id="buscar" name="buscar" value="{{ request('buscar') }}" maxlength="120" placeholder="Nombre o matrícula"></div><button class="btn p">Buscar</button><a class="btn s" href="{{ route('finanzas.index') }}">Limpiar</a></div>
        <details class="fin-filter" @if(request()->filled('estado') || request()->filled('concepto') || request()->filled('ciclo') || request()->filled('desde') || request()->filled('hasta') || request()->anyFilled(['grado','grupo','mes'])) open @endif><summary>Más filtros</summary><div class="fin-grid">
            <div class="fin-field"><label for="estado">Estado del cargo</label><select id="estado" name="estado"><option value="">Todos</option>@foreach(['Pendiente','Parcial','Pagado','Vencido'] as $e)<option @selected(request('estado')===$e)>{{ $e }}</option>@endforeach</select></div>
            <div class="fin-field"><label for="concepto">Concepto</label><select id="concepto" name="concepto"><option value="">Todos</option>@foreach($conceptos as $c)<option value="{{ $c->id }}" @selected(request('concepto')==$c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
            <div class="fin-field"><label for="ciclo">Ciclo escolar</label><select id="ciclo" name="ciclo"><option value="">Todos</option>@foreach($ciclos as $c)<option value="{{ $c->id }}" @selected(request('ciclo')==$c->id)>{{ $c->nombre }}</option>@endforeach</select></div>
            <div class="fin-field"><label for="filtro-grado">Grado</label><select id="filtro-grado" name="grado"><option value="">Todos</option>@foreach(range(1,6) as $g)<option value="{{ $g }}" @selected((string)request('grado')===(string)$g)>{{ $g }}°</option>@endforeach</select></div>
<div class="fin-field"><label for="filtro-grupo">Grupo</label><select id="filtro-grupo" name="grupo"><option value="">Todos</option>@foreach($grupos as $g)<option value="{{ $g }}" @selected(request('grupo')===$g)>{{ $g }}</option>@endforeach</select></div>
<div class="fin-field"><label for="filtro-mes">Periodo del cargo</label><input id="filtro-mes" type="month" name="mes" value="{{ request('mes') }}"></div>
            <div class="fin-field"><label for="desde">Vence desde</label><input id="desde" type="date" name="desde" value="{{ request('desde') }}"></div>
            <div class="fin-field"><label for="hasta">Vence hasta</label><input id="hasta" type="date" name="hasta" value="{{ request('hasta') }}"></div>
        </div><button class="btn p">Aplicar filtros</button></details>
    </form>
</section>
<section class="card fin-panel fin-scroll">
    <div class="fin-actions"><h2>Cargos escolares ({{ $cargos->total() }})</h2><a class="btn s" href="{{ route('finanzas.exportar',request()->only('buscar','estado','concepto','ciclo','desde','hasta','grado','grupo','mes')) }}">Exportar CSV</a></div>
    <table><thead><tr><th scope="col">Alumno</th><th scope="col">Concepto</th><th scope="col">Saldo</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead><tbody>
        @forelse($cargos as $c)
            <tr><td><strong>{{ $c->nombres }} {{ $c->apellido_paterno }}</strong><span class="fin-small">{{ $c->matricula }} · {{ $c->grado }}{{ $c->nombre_grupo }}</span></td><td>{{ $c->concepto }}<span class="fin-small">{{ $c->periodo }} · Vence {{ $c->vence }}</span></td><td><strong>${{ number_format($c->saldo,2) }}</strong><span class="fin-small">de ${{ number_format($c->importe,2) }}</span></td><td><span class="{{ $c->saldo<=0 ? 'fin-status' : 'fin-pending' }}">{{ $c->saldo<=0 ? 'Pagado' : ($c->abonado>0 ? 'Parcial' : 'Pendiente') }}</span>@if($c->saldo>0 && $c->vence<now('America/Monterrey')->toDateString())<span class="fin-small fin-cancel">Vencido</span>@endif</td><td><a class="btn s" href="{{ route('finanzas.cargos.ver',$c->id) }}">Ver detalle</a></td></tr>
        @empty<tr><td colspan="5">No hay cargos que coincidan. Genera un cargo para comenzar.</td></tr>@endforelse
    </tbody></table>
    <div class="fin-pager">@if(!$cargos->onFirstPage())<a class="btn s" href="{{ $cargos->previousPageUrl() }}">Anterior</a>@endif Página {{ $cargos->currentPage() }} de {{ $cargos->lastPage() }} @if($cargos->hasMorePages())<a class="btn s" href="{{ $cargos->nextPageUrl() }}">Siguiente</a>@endif</div>
</section>
@include('finanzas.estilos')
@endsection
