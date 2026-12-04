@extends('auth.layout')

@section('title', 'Portal de padres de familia')

@section('content')

<div class="portal">

    <h1>Portal de padres de familia</h1>

    <p>Bienvenido, {{ auth()->user()->name }}.</p>

    <p>Consulta la informacion financiera de tus hijos vinculados.</p>

    @forelse($alumnos as $alumno)

        <section class="hijo">

            <h2>
                {{ $alumno->nombres }}
                {{ $alumno->apellido_paterno }}
                {{ $alumno->apellido_materno }}
            </h2>

            <p>Matricula: <strong>{{ $alumno->matricula }}</strong></p>

            <p>Estatus escolar: {{ $alumno->estatus }}</p>

            @forelse($alumno->inscripciones as $inscripcion)

                <h3>
                    Grupo {{ $inscripcion->grupo?->grado }}
                    {{ $inscripcion->grupo?->nombre_grupo }}
                </h3>

                <p>Inscripcion: {{ $inscripcion->estatus }}</p>

                @forelse($inscripcion->pagos as $pago)

                    <div class="movimiento">

                        <strong>{{ $pago->concepto }}</strong>

                        <p>Folio: {{ $pago->folio }}</p>

                        <p>Periodo: {{ $pago->periodo ?? 'No aplica' }}</p>

                        <p>Importe: ${{ number_format($pago->importe, 2) }} MXN</p>

                        <p>Estatus: <strong>{{ $pago->estatus }}</strong></p>

                        <a class="descargar"
                           href="{{ route('tutor.pdf', $pago->id) }}">
                            Descargar ficha PDF
                        </a>

                    </div>

                @empty
                    <p>No existen movimientos financieros registrados.</p>
                @endforelse

            @empty
                <p>No existen inscripciones registradas.</p>
            @endforelse

        </section>

    @empty

        <section class="hijo">
            <p>No tienes alumnos vinculados a tu cuenta.</p>
            <p>Comunicate con control escolar.</p>
        </section>

    @endforelse

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="descargar">
            Cerrar sesion
        </button>
    </form>

</div>

<style>
.portal {
    width: 100%;
    text-align: left;
}

.hijo {
    background: #f8fafc;
    border: 1px solid #dbe3e8;
    border-radius: 12px;
    padding: 20px;
    margin: 20px 0;
}

.hijo h2 {
    color: #123b50;
    font-size: 20px;
}

.movimiento {
    background: white;
    border: 1px solid #dbe3e8;
    border-radius: 8px;
    padding: 16px;
    margin: 12px 0;
}

.descargar {
    display: inline-block;
    padding: 10px 15px;
    border: 0;
    border-radius: 7px;
    background: #0e7490;
    color: white;
    text-decoration: none;
    cursor: pointer;
}
</style>

@endsection