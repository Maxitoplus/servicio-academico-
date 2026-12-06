@extends('layouts.app')

@section('title', 'Control de calificaciones')

@section('content')

<div class="head">
    <div>
        <h1>Control de calificaciones</h1>
        <p class="sub">Registro y consulta del rendimiento academico.</p>
    </div>

    <a href="{{ route('home') }}" class="btn s">Inicio</a>
</div>

@if(session('exito'))
    <div class="calif-exito">
        {{ session('exito') }}
    </div>
@endif

@if($errors->any())
    <div class="calif-error">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<section class="card calif-panel">

    <details class="sa-details" @if($errors->any() && old('inscripcion_id')) open @endif>
    <summary>Registrar calificación</summary>

    <form method="POST" action="{{ route('calificaciones.store') }}">

        @csrf

        <div class="calif-grid">

            <div class="calif-campo">
                <label for="inscripcion_id">Alumno e inscripcion</label>

                <select name="inscripcion_id" id="inscripcion_id" data-sa-grupo-origen required>
                    <option value="">Selecciona un alumno</option>

                    @foreach($inscripciones as $i)
                        <option value="{{ $i->id }}" data-grupo="{{ $i->grupo_id }}"
                            @selected(old('inscripcion_id') == $i->id)>
                            {{ $i->matricula }} -
                            {{ $i->nombres }} {{ $i->apellido_paterno }} {{ $i->apellido_materno }}
                            ({{ $i->grado }}{{ $i->nombre_grupo }},
                            {{ $i->ciclo }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="calif-campo">
                <label for="grupo_materia_id">Materia y grupo</label>

                <select name="grupo_materia_id" id="grupo_materia_id" required>
                    <option value="">Selecciona una materia</option>

                    @foreach($materias as $m)
                        <option value="{{ $m->id }}" data-grupo="{{ $m->grupo_id }}"
                            @selected(old('grupo_materia_id') == $m->id)>
                            {{ $m->nombre }}
                            ({{ $m->grado }}{{ $m->nombre_grupo }},
                            {{ $m->ciclo }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="calif-campo">
                <label for="periodo">Periodo</label>

                <select name="periodo" id="periodo" required>
                    <option value="">Selecciona un periodo</option>
                    @foreach(config('calificaciones.periodos') as $opcion)
                        <option value="{{ $opcion }}" @selected(old('periodo')===$opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>

            <div class="calif-campo">
                <label for="calificacion">Calificacion</label>

                <input type="number"
                    name="calificacion"
                    id="calificacion"
                    step="0.01"
                    min="{{ config('calificaciones.minima') }}"
                    max="{{ config('calificaciones.maxima') }}"
                    value="{{ old('calificacion') }}"
                    required>
            </div>

        </div>

        <div class="calif-campo">
            <label for="observaciones">Observaciones</label>

            <textarea name="observaciones"
                id="observaciones"
                maxlength="500"
                rows="3">{{ old('observaciones') }}</textarea>
        </div>

        <button class="btn p" type="submit">
            Registrar calificacion
        </button>

    </form>
    </details>

</section>

<section class="card calif-panel">

    <h2>Buscar calificaciones</h2>

    <form method="GET" action="{{ route('calificaciones') }}">

        <div class="calif-grid">

            <div class="calif-campo">
                <label>Alumno, matricula o materia</label>

                <input name="buscar"
                    maxlength="120"
                    value="{{ request('buscar') }}">
            </div>

            <div class="calif-campo">
                <label>Periodo</label>

                <select name="periodo">
                    <option value="">Todos los periodos</option>

                    @foreach($periodos as $periodo)
                        <option value="{{ $periodo }}"
                            @selected(request('periodo') === $periodo)>
                            {{ $periodo }}
                        </option>
                    @endforeach
                </select>
            </div>

        </div>

        <details class="sa-details" @if(request()->anyFilled(['grupo_id','ciclo_id','materia_id','docente_id','minima','maxima'])) open @endif>
            <summary>Filtros académicos avanzados</summary>
            <div class="calif-grid">
                @foreach(['grupo_id'=>'Grupo','ciclo_id'=>'Ciclo escolar','materia_id'=>'Materia','docente_id'=>'Docente'] as $campo=>$etiqueta)
                    <div class="calif-campo"><label for="filtro-{{ $campo }}">{{ $etiqueta }}</label><select id="filtro-{{ $campo }}" name="{{ $campo }}"><option value="">Todos</option>
                        @foreach($opciones[$campo] as $id=>$nombre)
                            <option value="{{ $id }}" @selected((string)request($campo)===(string)$id)>{{ $nombre }}</option>
                        @endforeach
                    </select></div>
                @endforeach
                @foreach(['minima'=>'Calificación mínima','maxima'=>'Calificación máxima'] as $campo=>$etiqueta)
                    <div class="calif-campo"><label for="filtro-{{ $campo }}">{{ $etiqueta }}</label><input id="filtro-{{ $campo }}" name="{{ $campo }}" type="number" min="0" max="10" step="0.01" value="{{ request($campo) }}"></div>
                @endforeach
            </div>
        </details>
        <button type="submit" class="btn p">Buscar</button>

        <a href="{{ route('calificaciones') }}" class="btn s">
            Limpiar
        </a>

    </form>

</section>

<section class="card tw">

    <table>

        <caption>Historial de calificaciones</caption>

        <thead>
            <tr>
                <th>Matricula</th>
                <th>Alumno</th>
                <th>Grupo</th>
                <th>Ciclo</th>
                <th>Materia</th>
                <th>Docente</th>
                <th>Periodo</th>
                <th>Calificacion</th>
                <th>Observaciones</th>
                <th>Acción</th>
            </tr>
        </thead>

        <tbody>

            @forelse($calificaciones as $c)

                <tr>
                    <td>{{ $c->matricula }}</td>

                    <td>
                        {{ $c->nombres }}
                        {{ $c->apellido_paterno }}
                        {{ $c->apellido_materno }}
                    </td>

                    <td>{{ $c->grado }} {{ $c->nombre_grupo }}</td>
                    <td>{{ $c->ciclo }}</td>
                    <td>{{ $c->materia }}</td>
                    <td>{{ trim(($c->docente_nombres ?? '').' '.($c->docente_apellidos ?? '')) ?: 'Sin asignar' }}</td>
                    <td>{{ $c->periodo }}</td>
                    <td><strong>{{ $c->calificacion }}</strong></td>
                    <td>{{ $c->observaciones ?? '-' }}</td>
                    <td><a class="btn s" href="{{ route('calificaciones.edit',$c->id) }}">Revisar nota</a></td>
                </tr>

            @empty

                <tr>
                    <td colspan="10" style="text-align:center;">
                        No existen calificaciones para mostrar.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="calif-panel">

        {{ $calificaciones->total() }} registros encontrados.

        @if(!$calificaciones->onFirstPage())
            <a href="{{ $calificaciones->previousPageUrl() }}" class="btn s">
                Anterior
            </a>
        @endif

        @if($calificaciones->hasMorePages())
            <a href="{{ $calificaciones->nextPageUrl() }}" class="btn s">
                Siguiente
            </a>
        @endif

    </div>

</section>

<style>
.calif-panel {
    padding: 22px;
    margin: 20px 0;
}

.calif-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
    margin: 20px 0;
}

.calif-campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-bottom: 15px;
}

.calif-campo label {
    font-weight: 600;
}

.calif-campo input,
.calif-campo select,
.calif-campo textarea {
    width: 100%;
    border: 1px solid #dbe3e8;
    padding: 12px;
    background: white;
    color: #123b50;
    border-radius: 8px;
}

.calif-exito {
    background: #dcfce7;
    color: #166534;
    padding: 15px;
    border-radius: 8px;
}

.calif-error {
    background: #fee2e2;
    color: #991b1b;
    padding: 15px;
    border-radius: 8px;
}

@media(max-width: 800px) {
    .calif-grid {
        grid-template-columns: 1fr;
    }
}
</style>

@endsection
