@extends('layouts.app')

@section('title', 'Alumnos | Servicio Académico')

@section('content')

<div class="head">

    <div>
        <h1>Gestión de Alumnos</h1>

        <p class="sub">
            Consulta, administra y localiza expedientes escolares.
        </p>
    </div>

    <a href="#registroAlumno" class="btn p">
        + Nuevo alumno
    </a>

</div>

{{-- MENSAJES --}}

@if(session('exito'))

    <div class="card"
         style="border-left:4px solid var(--ok);
                color:var(--ok);">

        {{ session('exito') }}

    </div>

@endif

@if($errors->any())

    <div class="card"
         style="border-left:4px solid var(--bad);
                color:var(--bad);">

        <ul style="padding-left:20px;">

            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach

        </ul>

    </div>

@endif

{{-- INDICADORES --}}

<div class="alumnos-indicadores">

    <div class="card indicador-alumno">
        <span>Total de alumnos</span>
        <strong>{{ $totalAlumnos }}</strong>
    </div>

    <div class="card indicador-alumno">
        <span>Alumnos activos</span>
        <strong>{{ $alumnosActivos }}</strong>
    </div>

    <div class="card indicador-alumno">
        <span>Alumnos dados de baja</span>
        <strong>{{ $alumnosBaja }}</strong>
    </div>

</div>

{{-- BUSQUEDA AVANZADA --}}

<section class="card">

    <h2>Búsqueda avanzada</h2>

    <p class="sub">
        Utiliza uno o varios filtros para localizar alumnos.
    </p>

    <form action="{{ route('alumnos') }}"
          method="GET">

        @if(request()->filled('buscar'))

            <div class="alumno-campo">

                <label for="buscar">
                    Búsqueda general
                </label>

                <input type="search"
                       name="buscar"
                       id="buscar"
                       maxlength="220"
                       value="{{ request('buscar') }}">

            </div>

        @endif

        <div class="alumnos-filtros">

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

        <div class="alumnos-botones">

            <button type="submit" class="btn p">
                Buscar alumnos
            </button>

            <a href="{{ route('alumnos') }}"
               class="btn s">
                Limpiar filtros
            </a>

        </div>

    </form>

</section>

{{-- LISTADO DE ALUMNOS --}}

<section class="card">

    <div class="alumnos-tabla-head">

        <div>
            <h2>Directorio de alumnos</h2>

            <p class="sub">
                {{ $alumnos->total() }} resultados encontrados
            </p>
        </div>

    </div>

    <div class="tw">

        <table class="alumnos-tabla">

            <thead>

                <tr>
                    <th>Foto</th>
                    <th>Matrícula</th>
                    <th>Nombre completo</th>
                    <th>Expediente PDF</th>
                    <th>Estatus</th>
                    <th>Acciones</th>
                </tr>

            </thead>

            <tbody>

                @forelse($alumnos as $alumno)

                    <tr>

                        <td>

                            @if($alumno->foto_path)

                                <img
                                    src="{{ asset('storage/' . $alumno->foto_path) }}"
                                    alt="Fotografía del alumno"
                                    class="alumno-foto">

                            @else

                                <div class="alumno-avatar">
                                    {{ mb_substr($alumno->nombres, 0, 1) }}
                                </div>

                            @endif

                        </td>

                        <td>
                            <strong class="alumno-matricula">
                                {{ $alumno->matricula }}
                            </strong>
                        </td>

                        <td>

                            {{ $alumno->nombres }}
                            {{ $alumno->apellido_paterno }}
                            {{ $alumno->apellido_materno }}

                        </td>

                        <td>

                            @if($alumno->documento_path)

                                <a href="{{ asset('storage/' . $alumno->documento_path) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn s">
                                    Ver PDF
                                </a>

                            @else

                                <span class="alumno-muted">
                                    Sin documento
                                </span>

                            @endif

                        </td>

                        <td>

                            <span class="alumno-estatus
                                {{ $alumno->estatus === 'Activo'
                                    ? 'estado-activo'
                                    : ($alumno->estatus === 'Baja'
                                        ? 'estado-baja'
                                        : 'estado-egresado') }}">

                                {{ $alumno->estatus }}

                            </span>

                        </td>

                        <td>

                            <div class="alumno-acciones">

                                <a href="{{ route('alumnos.edit', $alumno) }}"
                                   class="btn s">
                                    Editar
                                </a>

                                @if($alumno->estatus !== 'Baja')

                                    <form
                                        action="{{ route('alumnos.baja', $alumno) }}"
                                        method="POST"
                                        onsubmit="return confirm('¿Dar de baja lógica a este alumno?')">

                                        @csrf
                                        @method('PATCH')

                                        <button type="submit"
                                                class="btn s alumno-baja">
                                            Baja
                                        </button>

                                    </form>

                                @endif

                            </div>

                        </td>

                    </tr>

                @empty

                    <tr>

                        <td colspan="6"
                            class="alumnos-vacio">

                            No se encontraron alumnos con los filtros seleccionados.

                        </td>

                    </tr>

                @endforelse

            </tbody>

        </table>

    </div>

    {{-- PAGINACION --}}

    <div class="alumnos-paginacion">

        <span class="alumno-muted">

            Mostrando
            {{ $alumnos->firstItem() ?? 0 }}
            –
            {{ $alumnos->lastItem() ?? 0 }}
            de
            {{ $alumnos->total() }}
            alumnos

        </span>

        <div class="alumnos-botones">

            @if($alumnos->onFirstPage())

                <button class="btn s" disabled>
                    ← Anterior
                </button>

            @else

                <a href="{{ $alumnos->previousPageUrl() }}"
                   class="btn s">
                    ← Anterior
                </a>

            @endif

            <strong>
                Página {{ $alumnos->currentPage() }}
                de {{ $alumnos->lastPage() }}
            </strong>

            @if($alumnos->hasMorePages())

                <a href="{{ $alumnos->nextPageUrl() }}"
                   class="btn p">
                    Siguiente →
                </a>

            @else

                <button class="btn p" disabled>
                    Siguiente →
                </button>

            @endif

        </div>

    </div>

</section>

{{-- REGISTRO DE ALUMNOS --}}

<section class="card" id="registroAlumno">

    <h2>Registrar nuevo alumno</h2>

    <p class="sub">
        Completa la información del expediente escolar.
    </p>

    <form action="{{ route('alumnos.store') }}"
          method="POST"
          enctype="multipart/form-data">

        @csrf

        <div class="alumnos-formulario">

            <div class="alumno-campo">

                <label for="matricula">
                    Matrícula *
                </label>

                <input type="text"
                       id="matricula"
                       name="matricula"
                       maxlength="20"
                       placeholder="ALU-2026-001"
                       value="{{ old('matricula') }}"
                       required>

            </div>

            <div class="alumno-campo">

                <label for="nombres">
                    Nombres *
                </label>

                <input type="text"
                       name="nombres"
                       id="nombres"
                       maxlength="100"
                       value="{{ old('nombres') }}"
                       required>

            </div>

            <div class="alumno-campo">

                <label for="apellido_paterno">
                    Apellido paterno *
                </label>

                <input type="text"
                       name="apellido_paterno"
                       id="apellido_paterno"
                       maxlength="60"
                       value="{{ old('apellido_paterno') }}"
                       required>

            </div>

            <div class="alumno-campo">

                <label for="apellido_materno">
                    Apellido materno
                </label>

                <input type="text"
                       name="apellido_materno"
                       id="apellido_materno"
                       maxlength="60"
                       value="{{ old('apellido_materno') }}">

            </div>

            <div class="alumno-campo">

                <label for="fecha_nacimiento">
                    Fecha de nacimiento
                </label>

                <input type="date"
                       name="fecha_nacimiento" max="{{ now('America/Monterrey')->toDateString() }}"
                       id="fecha_nacimiento"
                       value="{{ old('fecha_nacimiento') }}">

            </div>

            <div class="alumno-campo">

                <label for="foto">
                    Fotografía (JPG/PNG)
                </label>

                <input type="file"
                       name="foto"
                       id="foto"
                       accept="image/jpeg,image/png">

                <small>Tamaño máximo: 2 MB</small>

            </div>

            <div class="alumno-campo">

                <label for="documento">
                    Expediente PDF
                </label>

                <input type="file"
                       name="documento"
                       id="documento"
                       accept="application/pdf">

                <small>Tamaño máximo: 5 MB</small>

            </div>

        </div>

        <div class="alumnos-botones">

            <button type="submit" class="btn p">
                Guardar expediente
            </button>

        </div>

    </form>

</section>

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
