@extends('layouts.app')
@section('title','Informes individuales')
@section('content')
<div class="sa-page-heading"><div><h1>Informes individuales</h1><p class="sub">Selecciona una inscripción para consultar su información.</p></div></div>
<section class="card ac-panel">
<form method="GET" action="{{ route('informes.index') }}" class="ac-field">
<label for="informe-tipo">Tipo de informe</label><select name="tipo" id="informe-tipo">
@if(auth()->user()->rol!=='cajero')
<option value="academico" @selected($tipo==='academico')>Informe académico</option><option value="materias" @selected($tipo==='materias')>Mapa de materias</option>
@endif
@if(auth()->user()->rol!=='secretaria')
<option value="cuenta" @selected($tipo==='cuenta')>Estado de cuenta</option>
@endif
</select><label for="informe-buscar">Nombre, apellido o matrícula</label><input id="informe-buscar" name="buscar" value="{{ $d['buscar']??'' }}" maxlength="120"><label for="informe-ciclo">Ciclo escolar</label><select id="informe-ciclo" name="ciclo"><option value="">Todos</option>@foreach($ciclos as $c)<option value="{{ $c->id }}" @selected(($d['ciclo']??null)==$c->id)>{{ $c->nombre }}</option>@endforeach</select>
@if(auth()->user()->rol!=='secretaria')
<label><input type="checkbox" name="pendientes" value="1" @checked($pendientes)> Solo adeudos (para estado de cuenta)</label>
@endif
<button class="btn p">Aplicar filtros</button><a class="btn s" href="{{ route('informes.index',['tipo'=>$tipo]) }}">Limpiar</a></form></section>
<section class="card ac-panel"><h2>{{ $pendientes?'Alumnos con pagos pendientes':'Inscripciones encontradas' }}</h2><p class="sub">Una fila por inscripción. El saldo pendiente corresponde a cargos con saldo positivo.</p><div class="tw"><table><thead><tr><th>Alumno</th><th>Grupo y ciclo</th>@if($tipo==='cuenta')<th>Adeudo</th>@endif<th>Acción</th></tr></thead><tbody>
@forelse($registros as $i)
<tr><td>{{ $i->nombres }} {{ $i->apellido_paterno }} {{ $i->apellido_materno }}<small class="sa-line">{{ $i->matricula }}</small></td><td>{{ $i->grado }}° {{ $i->nombre_grupo }} · {{ $i->ciclo }}<small class="sa-line">{{ $i->estatus }}</small></td>@if($tipo==='cuenta')<td>${{ number_format($i->pendiente,2) }}</td>@endif<td><a class="btn s" href="{{ route('informes.ver',[$i->id,$tipo]) }}">Consultar informe</a></td></tr>
@empty
<tr><td colspan="4">No hay registros para estos filtros.</td></tr>
@endforelse
</tbody></table></div><div class="sa-pagination">@if(!$registros->onFirstPage())<a class="btn s" href="{{ $registros->previousPageUrl() }}">Anterior</a>@endif <span>Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }}</span> @if($registros->hasMorePages())<a class="btn s" href="{{ $registros->nextPageUrl() }}">Siguiente</a>@endif</div></section>
@endsection
