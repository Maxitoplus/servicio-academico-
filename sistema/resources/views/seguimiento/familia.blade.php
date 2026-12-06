@extends('layouts.app')
@section('title',$esTutor?'Portal de padres':'Mi expediente')
@section('content')
@include('components.organizacion-visual')
<div class="head"><div><h1>{{ $esTutor?'Portal de padres de familia':'Mi espacio escolar' }}</h1><p class="sub">{{ $esTutor?'Consulta el avance escolar de tus hijos vinculados.':'Consulta tus calificaciones, materias, horario y estado de cuenta.' }}</p></div></div>
@if(!$alumno)<section class="card ac-panel">No hay expedientes vinculados a tu cuenta. Comunícate con control escolar.</section>@else
<section class="card ac-panel"><h2>{{ $alumno->nombres }} {{ $alumno->apellido_paterno }} {{ $alumno->apellido_materno }}</h2><p>Matrícula: {{ $alumno->matricula }} · {{ $alumno->estatus }}</p>
@if($alumnos->count()>1)<form method="GET" action="{{ route('tutor.index') }}" class="sa-portal-selector sa-print-hide"><div class="sa-field"><label for="alumno">Selecciona un hijo</label><select id="alumno" name="alumno">@foreach($alumnos as $a)<option value="{{ $a->id }}" @selected($a->id==$alumno->id)>{{ $a->nombres }} {{ $a->apellido_paterno }} {{ $a->apellido_materno }}</option>@endforeach</select></div><button class="btn p">Consultar hijo</button></form>@endif
@if($inscripcion)<form method="GET" action="{{ $esTutor?route('tutor.index'):route('seguimiento.alumno') }}" class="sa-portal-selector sa-print-hide"><input type="hidden" name="alumno" value="{{ $alumno->id }}"><div class="sa-field"><label for="inscripcion">Inscripción y ciclo escolar</label><select id="inscripcion" name="inscripcion">@foreach($inscripciones as $i)<option value="{{ $i->id }}" @selected($i->id==$inscripcion->id)>{{ $i->grado }}{{ $i->nombre_grupo }} · {{ $i->ciclo }} · {{ $i->estatus }}</option>@endforeach</select></div><button class="btn p">Consultar ciclo</button></form><p>Maestro titular: @forelse($titulares as $t){{ $t->nombres }} {{ $t->apellidos }} @empty Sin asignar @endforelse</p>@endif</section>
@if($inscripcion)
<div class="sa-metrics"><section class="card sa-metric"><h2>Resumen académico</h2><div class="ac-stat">{{ $materias->count() }}</div><p>Materias del grupo</p></section><section class="card sa-metric"><h2>Saldo pendiente</h2><div class="ac-stat">${{ number_format($saldo,2) }} MXN</div><p>{{ $cargos->isEmpty() ? 'Sin cargos asignados' : ($saldo>0 ? 'Con saldo pendiente' : 'Al corriente') }}</p></section><section class="card sa-metric"><h2>Grupo y ciclo</h2><div class="ac-stat">{{ $inscripcion->grado }}° {{ $inscripcion->nombre_grupo }}</div><p>{{ $inscripcion->ciclo }} · {{ $inscripcion->estatus }}</p></section></div>
<div data-sa-portal>
    <nav class="sa-portal-nav sa-print-hide" aria-label="Información del expediente">
        <a class="btn s" href="#portal-calificaciones">Calificaciones</a>
        <a class="btn s" href="#portal-materias">Materias asignadas</a>
        <a class="btn s" href="#portal-horario">Horario semanal</a>
        <a class="btn s" href="#portal-finanzas">Estado de cuenta</a>
        @if(!$esTutor && $companeros->isNotEmpty())
            <a class="btn s" href="#portal-companeros">Compañeros</a>
        @endif
    </nav>
<section class="card ac-panel sa-portal-panel" id="portal-calificaciones">
<div class="sa-page-heading"><h2>Calificaciones registradas</h2><a class="btn s sa-print-hide" href="{{ route('informes.ver',[$inscripcion->id,'academico','pdf'=>1]) }}">Descargar PDF</a></div>
<div class="sa-table-wrap"><table><thead><tr><th>Materia</th><th>Periodo</th><th>Nota</th></tr></thead><tbody>@forelse($calificaciones as $c)<tr><td>{{ $c->materia }}<span class="ac-small">{{ $c->observaciones }}</span></td><td>{{ $c->periodo }}</td><td><strong>{{ $c->calificacion }}</strong></td></tr>@empty<tr><td colspan="3">Sin calificaciones registradas.</td></tr>@endforelse</tbody></table></div>
</section>
<section class="card ac-panel sa-portal-panel" id="portal-materias">
<div class="sa-page-heading"><h2>Materias y docentes</h2><a class="btn s sa-print-hide" href="{{ route('informes.ver',[$inscripcion->id,'materias','pdf'=>1]) }}">Descargar PDF</a></div>
<div class="sa-table-wrap"><table><thead><tr><th>Materia</th><th>Docente</th></tr></thead><tbody>@forelse($materias as $m)<tr><td>{{ $m->materia }}</td><td>{{ $m->docente ? $m->docente.' '.$m->apellidos : 'Sin asignar' }}</td></tr>@empty<tr><td colspan="2">Sin materias asignadas.</td></tr>@endforelse</tbody></table></div>
</section>
<section class="card ac-panel sa-portal-panel" id="portal-horario">
<h2>Horario semanal</h2>
<div class="sa-table-wrap">@include('seguimiento.tabla-horarios',['mostrarGrupo'=>false])</div>
</section>
<section class="card ac-panel sa-portal-panel" id="portal-finanzas">
<div class="sa-page-heading"><h2>Cargos y fechas límite</h2><a class="btn s sa-print-hide" href="{{ route('informes.ver',[$inscripcion->id,'cuenta','pdf'=>1]) }}">Descargar estado de cuenta</a></div>
<div class="sa-table-wrap"><table><thead><tr><th>Concepto</th><th>Saldo</th><th>Ficha</th></tr></thead><tbody>@forelse($cargos as $c)<tr><td>{{ $c->concepto }}<span class="ac-small">{{ $c->periodo }} · Vence {{ $c->vence }}</span></td><td>${{ number_format($c->saldo,2) }}<span class="ac-small">{{ $c->saldo<=0?'Pagado':($c->vence<now('America/Monterrey')->toDateString()?'Vencido':($c->abonado>0?'Parcial':'Pendiente')) }}</span></td><td><a class="btn s" href="{{ route('seguimiento.ficha',$c->id) }}">Descargar ficha PDF</a></td></tr>@empty<tr><td colspan="3">Sin cargos asignados.</td></tr>@endforelse</tbody></table></div><h2>Historial de pagos</h2><div class="sa-table-wrap"><table><thead><tr><th>Pago</th><th>Importe</th><th>Recibo</th></tr></thead><tbody>@forelse($pagos as $p)<tr><td>{{ $p->concepto }}<span class="ac-small">{{ $p->folio }} · {{ $p->fecha_pago }}</span></td><td>${{ number_format($p->importe,2) }}<span class="ac-small">{{ $p->estatus }}</span></td><td><a class="btn s" href="{{ route('seguimiento.recibo',$p->id) }}">Descargar recibo PDF</a></td></tr>@empty<tr><td colspan="3">Sin pagos registrados.</td></tr>@endforelse</tbody></table></div>
</section>
@if(!$esTutor && $companeros->isNotEmpty())
<section class="card ac-panel sa-portal-panel" id="portal-companeros">
    <h2>Compañeros de mi grupo</h2><p class="sub">Nombres de los alumnos inscritos en el mismo grupo activo. No se muestran datos de contacto, calificaciones ni expedientes.</p>
    <ul class="sa-peer-list">
        @foreach($companeros as $c)
            <li>{{ $c->nombres }} {{ $c->apellido_paterno }} {{ $c->apellido_materno }}</li>
        @endforeach
    </ul>
</section>
@endif
</div>
@else<section class="card ac-panel">Aún no hay inscripciones registradas para este expediente.</section>@endif
@endif
@include('seguimiento.estilos')
@endsection
