@extends('layouts.app')
@section('title','Horarios escolares')
@section('content')
@include('components.organizacion-visual')
<div class="sa-organizacion">
    <div class="sa-page-heading">
        <div><h1>Horarios escolares</h1><p class="sub">Consulta y organiza la semana de cada grupo escolar.</p></div>
    </div>
    @include('seguimiento.mensajes')
    <section class="card sa-print-hide" aria-label="Selección de grupo">
        <form method="GET" action="{{ route('seguimiento.horarios') }}" class="so-selector">
            <div class="sa-field"><label for="grupo-horario">Grupo y ciclo escolar</label>
                <select id="grupo-horario" name="grupo_id" required @disabled($grupos->isEmpty())>
                    @forelse($grupos as $g)
                        <option value="{{ $g->id }}" @selected($grupo && (int)$grupo->id===(int)$g->id)>{{ $g->grado }}° {{ $g->nombre_grupo }} · {{ $g->ciclo }}{{ $g->activo?'':' (histórico)' }}</option>
                    @empty
                        <option value="">No hay grupos registrados</option>
                    @endforelse
                </select>
            </div>
            <button class="btn p" @disabled($grupos->isEmpty())>Consultar horario</button>
        </form>
    </section>
    @if($grupo)
        <section class="card">
            <div class="so-heading"><div><h2>Horario semanal</h2><p class="sub">{{ $grupo->grado }}° {{ $grupo->nombre_grupo }} · {{ $grupo->ciclo }} · {{ $horarios->count() }} clases registradas</p></div><button type="button" class="btn s sa-print-hide" onclick="window.print()">Imprimir horario</button></div>
            @if($conflictos)
                <p class="sa-notice sa-warning">Hay clases con horarios superpuestos. Se muestran sus intervalos exactos para no ocultar registros; revísalos en Clases registradas.</p>
            @endif
            @if($filas)
                <div class="so-table-wrap" tabindex="0" role="region" aria-label="Horario semanal desplazable">
                    <table class="so-week"><thead><tr><th scope="col">Hora</th>
                        @foreach($dias as $dia)
                            <th scope="col">{{ $dia }}</th>
                        @endforeach
                    </tr></thead><tbody>
                    @foreach($filas as $fila)
                        <tr><th scope="row">{{ $fila['inicio'] }}<br>{{ $fila['fin'] }}</th>
                            @foreach($dias as $id=>$dia)
                                @if(isset($fila['celdas'][$id]))
                                    @php($celda=$fila['celdas'][$id])
                                    <td rowspan="{{ $celda['span'] }}">
                                        @foreach($celda['clases'] as $h)
                                            <div class="so-class so-tone-{{ (int)$h->grupo_materia_id % 5 }}">
                                                <strong>{{ $h->materia }}</strong>
                                                <span>{{ trim(($h->docente??'').' '.($h->apellidos??'')) ?: 'Sin docente' }}</span>
                                                @if($h->aula)
                                                    <small>{{ $h->aula }}</small>
                                                @endif
                                            </div>
                                        @endforeach
                                    </td>
                                @endif
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody></table>
                </div>
            @else
                <p class="so-empty">Este grupo todavía no tiene clases registradas.</p>
            @endif
        </section>
        @if($grupo->activo)
            <section class="card sa-print-hide">
                <details class="sa-details" @if($errors->any() || $horarios->isEmpty()) open @endif>
                    <summary>Registrar horario</summary>
                    <form method="POST" action="{{ route('seguimiento.horarios.store') }}">
                        @csrf
                        <div class="so-form-grid">
                            <div class="sa-field so-wide"><label for="materia">Materia y docente</label><select id="materia" name="grupo_materia_id" required><option value="">Seleccionar materia</option>
                                @foreach($materias as $m)
                                    <option value="{{ $m->id }}" @selected(old('grupo_materia_id')==$m->id)>{{ $m->materia }} · {{ $m->docente }} {{ $m->apellidos }}</option>
                                @endforeach
                            </select></div>
                            <div class="sa-field"><label for="dia">Día</label><select name="dia" id="dia" required>
                                @foreach($dias as $id=>$dia)
                                    <option value="{{ $id }}" @selected(old('dia')==$id)>{{ $dia }}</option>
                                @endforeach
                            </select></div>
                            <div class="sa-field"><label for="inicio">Hora de inicio</label><input type="time" id="inicio" name="inicio" value="{{ old('inicio','08:00') }}" required></div>
                            <div class="sa-field"><label for="fin">Hora de término</label><input type="time" id="fin" name="fin" value="{{ old('fin','09:00') }}" required></div>
                            <div class="sa-field"><label for="aula">Aula (opcional)</label><input id="aula" name="aula" maxlength="50" value="{{ old('aula') }}"></div>
                        </div>
                        @if($materias->isEmpty())
                            <p class="sub">Asigna primero una materia activa a un docente activo de este grupo.</p>
                        @endif
                        <div class="so-actions"><button class="btn p" @disabled($materias->isEmpty())>Guardar horario</button></div>
                    </form>
                </details>
            </section>
        @else
            <p class="sa-notice sa-warning sa-print-hide">Ciclo histórico: consulta de solo lectura.</p>
        @endif
        <section class="card sa-print-hide">
            <details class="sa-details" @if($conflictos) open @endif>
                <summary>Clases registradas ({{ $horarios->count() }})</summary>
                <p class="sub">Detalle del grupo seleccionado. Desde aquí puedes retirar una clase sin modificar sus calificaciones.</p>
                <div class="so-table-wrap"><table><thead><tr><th>Día y hora</th><th>Materia</th><th>Docente</th><th>Aula</th><th>Acción</th></tr></thead><tbody>
                    @forelse($horarios as $h)
                        <tr><td><strong>{{ $dias[$h->dia] }}</strong><small class="sa-line">{{ substr($h->inicio,0,5) }} – {{ substr($h->fin,0,5) }}</small></td><td>{{ $h->materia }}</td><td>{{ trim(($h->docente??'').' '.($h->apellidos??'')) ?: 'Sin docente' }}</td><td>{{ $h->aula ?? 'Sin aula' }}</td><td>
                            @if($grupo->activo)
                                <form method="POST" action="{{ route('seguimiento.horarios.destroy',$h->id) }}" onsubmit="return confirm('¿Retirar este horario?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn s">Retirar</button>
                                </form>
                            @else
                                <span class="sa-line">Solo lectura</span>
                            @endif
                        </td></tr>
                    @empty
                        <tr><td colspan="5">No hay horarios registrados.</td></tr>
                    @endforelse
                </tbody></table></div>
            </details>
        </section>
    @else
        <section class="card"><p class="so-empty">Registra un grupo en Organización académica para comenzar.</p></section>
    @endif
</div>
@endsection
