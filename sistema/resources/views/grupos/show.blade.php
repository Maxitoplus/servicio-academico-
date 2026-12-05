@extends('layouts.app')

@section('title', 'Grupo ' . $grupo->etiqueta)

@section('content')
<div class="head">
    <div>
        <h1>Grupo {{ $grupo->etiqueta }}</h1>
        <p class="sub">Ciclo {{ $grupo->ciclo->nombre }} · {{ $grupo->inscripciones()->count() }} alumnos</p>
    </div>
    <a class="btn" href="{{ route('grupos') }}">← Volver</a>
</div>

{{-- Docentes y tutor --}}
<section class="card tw" style="margin-bottom:16px">
    <table>
        <caption>Docentes y tutor del grupo</caption>
        <thead><tr><th>Docente</th><th>Asignación</th><th></th></tr></thead>
        <tbody>
        @forelse($grupo->docentes as $d)
            <tr>
                <td>{{ $d->nombre_completo }}</td>
                <td><span class="status-pill">{{ $d->pivot->tipo_asignacion }}</span></td>
                <td>
                    <a class="btn s" href="{{ route('docentes.horario', $d) }}">Ver horario</a>
                    <form method="POST" action="{{ route('grupos.docentes.destroy', [$grupo, $d]) }}" style="display:inline">
                        @csrf @method('DELETE')
                        <button class="btn s" onclick="return confirm('¿Retirar a este docente del grupo?')">Quitar</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="3">Sin docentes asignados.</td></tr>
        @endforelse
        </tbody>
    </table>

    <form method="POST" action="{{ route('grupos.docentes.store', $grupo) }}" class="directory-filters" style="padding:14px">
        @csrf
        <div class="form-field">
            <label>Docente</label>
            <select name="docente_id" required>
                <option value="">Selecciona…</option>
                @foreach($docentes as $d)<option value="{{ $d->id }}">{{ $d->nombre_completo }}</option>@endforeach
            </select>
        </div>
        <div class="form-field">
            <label>Asignación</label>
            <select name="tipo_asignacion" required>
                <option>Titular</option><option>Tutor</option><option>Auxiliar</option>
            </select>
        </div>
        <button class="btn p">Asignar</button>
    </form>
</section>

{{-- Materias --}}
<section class="card tw" style="margin-bottom:16px">
    <table>
        <caption>Materias del grupo</caption>
        <thead><tr><th>Materia</th><th>Docente</th></tr></thead>
        <tbody>
        @forelse($grupo->grupoMaterias as $gm)
            <tr><td>{{ $gm->materia->nombre }}</td><td>{{ $gm->docente?->nombre_completo ?? 'Sin asignar' }}</td></tr>
        @empty
            <tr><td colspan="2">Sin materias asignadas.</td></tr>
        @endforelse
        </tbody>
    </table>

    <form method="POST" action="{{ route('grupos.materias.store', $grupo) }}" class="directory-filters" style="padding:14px">
        @csrf
        <div class="form-field">
            <label>Materia</label>
            <select name="materia_id" required>
                <option value="">Selecciona…</option>
                @foreach($materias as $m)<option value="{{ $m->id }}">{{ $m->nombre }}</option>@endforeach
            </select>
        </div>
        <div class="form-field">
            <label>Docente</label>
            <select name="docente_id">
                <option value="">Sin asignar</option>
                @foreach($docentes as $d)<option value="{{ $d->id }}">{{ $d->nombre_completo }}</option>@endforeach
            </select>
        </div>
        <button class="btn p">Agregar materia</button>
    </form>
</section>

{{-- Horario semanal --}}
<section class="card" style="padding:16px">
    <h2>Horario semanal</h2>
    @include('partials.horario-semanal', ['horarios' => $horarios, 'mostrar' => 'docente', 'borrar' => true])

    <form method="POST" action="{{ route('horarios.store', $grupo) }}" class="directory-filters" style="margin-top:14px">
        @csrf
        <div class="form-field">
            <label>Materia</label>
            <select name="grupo_materia_id" required>
                @foreach($grupo->grupoMaterias as $gm)<option value="{{ $gm->id }}">{{ $gm->materia->nombre }}</option>@endforeach
            </select>
        </div>
        <div class="form-field">
            <label>Día</label>
            <select name="dia_semana" required>
                @foreach([1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado'] as $n=>$dia)
                    <option value="{{ $n }}">{{ $dia }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-field"><label>Inicio</label><input type="time" name="hora_inicio" required></div>
        <div class="form-field"><label>Fin</label><input type="time" name="hora_fin" required></div>
        <div class="form-field"><label>Aula</label><input name="aula" maxlength="30"></div>
        <button class="btn p">Agregar horario</button>
    </form>
</section>
@endsection