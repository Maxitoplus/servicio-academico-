@extends('layouts.app')

@section('title', 'Control de Pagos y Finanzas')

@section('content')

<div class="head">
    <div>
        <h1>Control de Pagos y Finanzas</h1>
        <p class="sub">
            Consulta de movimientos financieros y emision de fichas.
        </p>
    </div>
</div>

<section class="kpis">

    <article class="card kpi">
        <b style="color: #0e7490;">
            {{ $totalPagos }}
        </b>
        <span>Movimientos registrados</span>
    </article>

    <article class="card kpi">
        <b style="color: #15803d;">
            ${{ number_format($totalRecaudado, 2) }}
        </b>
        <span>Total recaudado</span>
    </article>

    <article class="card kpi">
        <b style="color: #b91c1c;">
            {{ $totalCancelados }}
        </b>
        <span>Movimientos cancelados</span>
    </article>

</section>

<section class="card pago-filtros">

    <h3>Buscar movimientos</h3>

    <form method="GET" action="{{ route('pagos') }}">

        <div class="pago-filtros-grid">

            <div class="pago-campo">
                <label for="buscar">Buscar pago</label>

                <input
                    type="text"
                    name="buscar"
                    id="buscar"
                    maxlength="120"
                    value="{{ request('buscar') }}"
                    placeholder="Folio, matricula, alumno o concepto"
                >
            </div>

            <div class="pago-campo">
                <label for="estatus">Estatus</label>

                <select name="estatus" id="estatus">

                    <option value="">Todos los estatus</option>

                    @foreach($estatusDisponibles as $estatus)

                        <option value="{{ $estatus }}"
                            @selected(request('estatus') === $estatus)>
                            {{ $estatus }}
                        </option>

                    @endforeach

                </select>
            </div>

            <div class="pago-botones">

                <button type="submit" class="btn p">
                    Buscar
                </button>

                <a href="{{ route('pagos') }}" class="btn s">
                    Limpiar
                </a>

            </div>

        </div>

    </form>

    @if($errors->any())
        <div class="pago-error">
            @foreach($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

</section>

<section class="card tw">

    <table>

        <caption>Historial de movimientos financieros</caption>

        <thead>
            <tr>
                <th>Folio</th>
                <th>Alumno</th>
                <th>Concepto</th>
                <th>Periodo</th>
                <th>Importe</th>
                <th>Fecha de pago</th>
                <th>Metodo</th>
                <th>Estatus</th>
                <th>Acciones</th>
            </tr>
        </thead>

        <tbody>

            @forelse($pagos as $pago)

                @php
                    $alumno = $pago->inscripcion?->alumno;
                @endphp

                <tr>

                    <td>
                        <strong>{{ $pago->folio }}</strong>
                    </td>

                    <td>
                        {{ $alumno?->nombres }}
                        {{ $alumno?->apellido_paterno }}
                        {{ $alumno?->apellido_materno }}

                        <small style="display:block; opacity:.65;">
                            {{ $alumno?->matricula ?? 'Sin matricula' }}
                        </small>
                    </td>

                    <td>{{ $pago->concepto }}</td>

                    <td>{{ $pago->periodo ?? 'No aplica' }}</td>

                    <td>
                        ${{ number_format($pago->importe, 2) }}
                    </td>

                    <td>
                        {{ \Illuminate\Support\Carbon::parse($pago->fecha_pago)->format('d/m/Y') }}
                    </td>

                    <td>{{ $pago->metodo_pago }}</td>

                    <td>
                        <span class="pago-estatus
                            {{ strtolower($pago->estatus) === 'pagado' ? 'pago-correcto' : '' }}
                            {{ strtolower($pago->estatus) === 'cancelado' ? 'pago-cancelado' : '' }}">
                            {{ $pago->estatus }}
                        </span>
                    </td>

                    <td>
                        <a
                            href="{{ route('pagos.ficha', $pago) }}"
                            class="btn s"
                        >
                            Ver ficha
                        </a>
                    </td>

                </tr>

            @empty

                <tr>
                    <td colspan="9" style="text-align:center; padding:32px;">
                        No se encontraron movimientos financieros.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <div class="pago-paginacion">

        <span>
            @if($pagos->total() > 0)
                Mostrando {{ $pagos->firstItem() }}
                a {{ $pagos->lastItem() }}
                de {{ $pagos->total() }} registros.
            @else
                0 registros encontrados.
            @endif
        </span>

        <div>

            @if(!$pagos->onFirstPage())
                <a
                    href="{{ $pagos->previousPageUrl() }}"
                    class="btn s"
                >
                    Anterior
                </a>
            @endif

            @if($pagos->hasMorePages())
                <a
                    href="{{ $pagos->nextPageUrl() }}"
                    class="btn s"
                >
                    Siguiente
                </a>
            @endif

        </div>

    </div>

</section>

<style>

.pago-filtros {
    padding: 22px;
    margin: 20px 0;
}

.pago-filtros h3 {
    margin-bottom: 16px;
}

.pago-filtros-grid {
    display: grid;
    grid-template-columns: 2fr 1fr auto;
    gap: 16px;
    align-items: end;
}

.pago-campo {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.pago-campo label {
    font-size: 14px;
    font-weight: 600;
}

.pago-campo input,
.pago-campo select {
    width: 100%;
    padding: 12px;
    border: 1px solid #d7e0e5;
    border-radius: 8px;
    background: white;
    color: #123b50;
}

.pago-botones {
    display: flex;
    gap: 8px;
}

.pago-estatus {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 16px;
    background: #e2e8f0;
    color: #475569;
    font-weight: 600;
    font-size: 12px;
}

.pago-correcto {
    background: #dcfce7;
    color: #166534;
}

.pago-cancelado {
    background: #fee2e2;
    color: #991b1b;
}

.pago-paginacion {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 20px;
    flex-wrap: wrap;
}

.pago-error {
    margin-top: 12px;
    color: #b91c1c;
}

@media(max-width: 900px) {
    .pago-filtros-grid {
        grid-template-columns: 1fr;
    }
}

</style>

@endsection