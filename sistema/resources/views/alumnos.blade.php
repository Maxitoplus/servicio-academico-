@extends('layouts.app')
@section('title','Alumnos | Servicio Académico')
@section('content')
<div class="sa-page-heading"><div><p class="sa-overline">Control escolar / Alumnos</p><h1>Alumnos</h1><p class="sub">Busca expedientes y registra nuevos ingresos.</p></div><a class="btn p" href="{{ route('alumnos.create') }}">+ Registrar alumno</a></div>
@if(session('exito'))<div class="sa-notice sa-good" role="status">{{ session('exito') }}</div>@endif
@if($errors->any())<div class="sa-notice sa-bad" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<section class="card"><form method="GET" action="{{ route('alumnos') }}">
    <div class="sa-field"><label for="buscar">Buscar alumno</label><input id="buscar" type="search" name="buscar" value="{{ request('buscar') }}" maxlength="220" placeholder="Nombre, apellido o matrícula"></div>
    <details class="sa-details" @if(request()->anyFilled(['matricula','nombre','grado','grupo','ciclo_escolar_id','estatus','estado_financiero','titular_id','auxiliar_id'])) open @endif><summary>Filtros avanzados</summary>
<div class="alumnos-filtros">
    @foreach(['titular_id'=>'Maestro titular','auxiliar_id'=>'Maestro auxiliar'] as $campo=>$etiqueta)
        <div class="alumno-campo"><label for="{{ $campo }}">{{ $etiqueta }}</label><select id="{{ $campo }}" name="{{ $campo }}"><option value="">Todos</option>
            @foreach($docentes as $d)
                <option value="{{ $d->id }}" @selected((string)request($campo)===(string)$d->id)>{{ $d->nombres }} {{ $d->apellidos }}</option>
            @endforeach
        </select></div>
    @endforeach

            <div class="alumno-campo">

                <label for="filtroMatricula">
                    Matrícula
                </label>

                <input type="search"
                       name="matricula"
                       id="filtroMatricula"
                       maxlength="20"
                       placeholder="Ej. ALU-2026-001"
                       value="{{ request('matricula') }}">

            </div>

            <div class="alumno-campo">

                <label for="filtroNombre">
                    Nombre o apellidos
                </label>

                <input type="search"
                       name="nombre"
                       id="filtroNombre"
                       maxlength="220"
                       placeholder="Nombre completo"
                       value="{{ request('nombre') }}">

            </div>

            <div class="alumno-campo">

                <label for="filtroGrado">Grado</label>

<select name="grado" id="filtroGrado">

    <option value="">Todos los grados</option>

    @foreach(range(1, 6) as $grado)

        <option value="{{ $grado }}"
            @selected((string) request('grado') === (string) $grado)>
            {{ $grado }}°
        </option>

    @endforeach

</select>

</div>

<div class="alumno-campo">

    <label for="filtroGrupo">Grupo</label>

    <select name="grupo" id="filtroGrupo">

        <option value="">Todos los grupos</option>

        @foreach($grupos as $grupo)

            <option value="{{ $grupo }}"
                @selected(request('grupo') === $grupo)>
                {{ $grupo }}
            </option>

        @endforeach

    </select>

</div>

<div class="alumno-campo">

    <label for="filtroCiclo">Ciclo escolar</label>

    <select name="ciclo_escolar_id" id="filtroCiclo">

        <option value="">Todos los ciclos escolares</option>

        @foreach($ciclos as $ciclo)

            <option value="{{ $ciclo->id }}"
                @selected((string) request('ciclo_escolar_id') === (string) $ciclo->id)>
                {{ $ciclo->nombre }}
            </option>

        @endforeach

    </select>

</div>

<div class="alumno-campo">

<label for="filtroFinanciero">Estado financiero (todos los ciclos)</label>

<select name="estado_financiero" id="filtroFinanciero">

    <option value="">Todos los estados</option>

    <option value="con_adeudo" @selected(request('estado_financiero')==='con_adeudo')>Con adeudo</option>
    <option value="al_corriente" @selected(request('estado_financiero')==='al_corriente')>Al corriente (con cargos)</option>
    <option value="sin_cargos" @selected(request('estado_financiero')==='sin_cargos')>Sin cargos asignados</option>
    <option value="con_pagos"
        @selected(request('estado_financiero') === 'con_pagos')>
        Con pagos registrados
    </option>

    <option value="sin_pagos_exitosos"
        @selected(request('estado_financiero') === 'sin_pagos_exitosos')>
        Movimientos sin pago exitoso
    </option>

    <option value="sin_movimientos"
        @selected(request('estado_financiero') === 'sin_movimientos')>
        Sin movimientos registrados
    </option>

</select>

</div>

<div class="alumno-campo">

<label for="filtroEstatus">
                    Estatus
                </label>

                <select name="estatus"
                        id="filtroEstatus">

                    <option value="">
                        Todos los estatus
                    </option>

                    @foreach(['Activo', 'Baja', 'Egresado'] as $estatus)

                        <option value="{{ $estatus }}"
                            @selected(request('estatus') === $estatus)>

                            {{ $estatus }}

                        </option>

                    @endforeach

                </select>

            </div>

        </div>

    </details><div class="sa-actions"><button class="btn p">Buscar alumnos</button><a class="btn s" href="{{ route('alumnos') }}">Limpiar filtros</a></div>
</form></section>
<section class="card"><div class="sa-page-heading"><h2>Directorio escolar</h2><p class="sa-prose">{{ $alumnos->total() }} resultados · {{ $totalAlumnos }} alumnos registrados</p></div>
<div class="sa-table-wrap"><table><thead><tr><th scope="col">Alumno</th><th scope="col">Matrícula</th><th scope="col">Grupo activo</th><th scope="col">Tutor principal</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead><tbody>
@forelse($alumnos as $alumno)
@php($grupoActual = $alumno->inscripciones->first()?->grupo)
@php($tutorPrincipal = $alumno->tutores->first())
<tr><td><div class="sa-person"><div class="sa-avatar" aria-hidden="true">{{ mb_substr($alumno->nombres,0,1) }}{{ mb_substr($alumno->apellido_paterno,0,1) }}</div><strong>{{ $alumno->nombres }} {{ $alumno->apellido_paterno }} {{ $alumno->apellido_materno }}</strong></div></td><td>{{ $alumno->matricula }}</td><td>{{ $grupoActual ? $grupoActual->grado.'° '.$grupoActual->nombre_grupo : 'Sin grupo activo' }}</td><td>{{ $tutorPrincipal ? trim($tutorPrincipal->nombres.' '.$tutorPrincipal->apellido_paterno.' '.($tutorPrincipal->apellido_materno ?? '')) : 'Sin asignar' }}</td><td><span class="sa-status {{ $alumno->estatus==='Activo'?'sa-status-active':($alumno->estatus==='Baja'?'sa-status-inactive':'sa-status-neutral') }}">{{ $alumno->estatus }}</span></td><td><a class="btn s" href="{{ route('alumnos.show',$alumno) }}">Ver expediente</a></td></tr>
@empty<tr><td colspan="6">No se encontraron alumnos con los filtros seleccionados.</td></tr>@endforelse
</tbody></table></div><div class="sa-pagination"><span>Página {{ $alumnos->currentPage() }} de {{ $alumnos->lastPage() }}</span>@if(!$alumnos->onFirstPage())<a class="btn s" href="{{ $alumnos->previousPageUrl() }}">Anterior</a>@endif @if($alumnos->hasMorePages())<a class="btn p" href="{{ $alumnos->nextPageUrl() }}">Siguiente</a>@endif</div></section>
<style>

.alumnos-indicadores {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin: 20px 0;
}

.indicador-alumno {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.indicador-alumno span {
    font-size: 13px;
    color: var(--muted, #64748b);
}

.indicador-alumno strong {
    font-size: 28px;
    color: #0e7490;
}

.alumnos-filtros {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin: 20px 0;
}

.alumnos-formulario {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
    margin: 20px 0;
}

.alumno-campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
    min-width: 0;
}

.alumno-campo label {
    font-size: 13px;
    font-weight: 600;
}

.alumno-campo input,
.alumno-campo select {
    width: 100%;
    box-sizing: border-box;
}

.alumno-campo small,
.alumno-muted {
    color: var(--muted, #64748b);
    font-size: 13px;
}

.alumnos-botones,
.alumno-acciones {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.alumno-acciones form {
    margin: 0;
}

.alumno-acciones .btn {
    white-space: nowrap;
}

.alumnos-tabla-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 18px;
}

.alumnos-tabla {
    width: 100%;
    min-width: 760px;
}

.alumnos-tabla td {
    vertical-align: middle;
}

.alumno-foto,
.alumno-avatar {
    width: 42px;
    height: 42px;
    border-radius: 50%;
}

.alumno-foto {
    object-fit: cover;
}

.alumno-avatar {
    display: grid;
    place-items: center;
    background: #dbeafe;
    color: #1d4ed8;
    font-weight: 700;
}

.alumno-matricula {
    color: #0e7490;
}

.alumno-estatus {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}

.estado-activo {
    background: #dcfce7;
    color: #166534;
}

.estado-baja {
    background: #fee2e2;
    color: #b91c1c;
}

.estado-egresado {
    background: #dbeafe;
    color: #1e40af;
}

.alumno-baja {
    color: #b91c1c;
    border-color: #dc2626;
}

.alumnos-vacio {
    padding: 30px;
    text-align: center;
    color: var(--muted, #64748b);
}

.alumnos-paginacion {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 16px;
    padding-top: 20px;
}

.alumnos-paginacion button:disabled {
    opacity: .45;
    cursor: not-allowed;
}

#registroAlumno {
    scroll-margin-top: 90px;
}

@media(max-width: 1050px) {

    .alumnos-filtros,
    .alumnos-formulario {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 650px) {

    .alumnos-indicadores,
    .alumnos-filtros,
    .alumnos-formulario {
        grid-template-columns: 1fr;
    }
}

</style>
@endsection
