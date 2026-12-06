@extends('layouts.app')
@section('title','Registrar alumno')
@section('content')
<div class="sa-page-heading"><div><p class="sa-overline">Control escolar / Alumnos</p><h1>Nuevo alumno</h1></div><a class="btn s" href="{{ route('alumnos') }}">Volver al directorio</a></div>
@if($errors->any())<div class="sa-notice sa-bad" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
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
                <label for="curp">CURP *</label>
                <input id="curp" name="curp" maxlength="18" minlength="18" required value="{{ old('curp') }}" style="text-transform:uppercase">
                <small>18 caracteres de la CURP del alumno.</small>
            </div>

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
                       value="{{ old('fecha_nacimiento') }}" required>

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
