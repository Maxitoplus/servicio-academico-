@extends('layouts.app')

@section('title', 'Control de Pagos y Finanzas')

@section('content')
<div class="head">
    <div>
        <h1>Control de Pagos y Finanzas</h1>
        <p class="sub">Busca al alumno, revisa sus adeudos y registra el pago.</p>
    </div>
</div>

{{-- 1. Buscar alumno --}}
<section class="card" style="padding:18px;margin-bottom:16px">
    <form method="GET" action="{{ route('pagos') }}" class="directory-filters">
        <div class="form-field search-field">
            <label for="buscar">Matrícula o nombre del alumno</label>
            <input id="buscar" name="buscar" type="search" value="{{ request('buscar') }}"
                   placeholder="Ej. ALU-2026-001 o Torres" autofocus>
        </div>
        <button type="submit" class="btn p">Buscar</button>
    </form>

    @if(request()->filled('buscar'))
        <div class="tw" style="margin-top:14px">
            <table>
                <thead><tr><th>Matrícula</th><th>Alumno</th><th>Acción</th></tr></thead>
                <tbody>
                @forelse($alumnos as $a)
                    <tr>
                        <td>{{ $a->matricula }}</td>
                        <td>{{ $a->nombres }} {{ $a->apellido_paterno }} {{ $a->apellido_materno }}</td>
                        <td><a class="btn s p" href="{{ route('pagos.alumno', $a) }}">Ver adeudos</a></td>
                    </tr>
                @empty
                    <tr><td colspan="3">No se encontraron alumnos activos con ese dato.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>

@isset($alumno)
    {{-- 2. Adeudos pendientes --}}
    <section class="kpis" aria-label="Indicadores">
        <article class="card kpi">
            <b style="color:var(--bad)">${{ number_format($adeudos->sum('importe'), 2) }}</b>
            <span>Total pendiente de {{ $alumno->nombres }} {{ $alumno->apellido_paterno }} ({{ $alumno->matricula }})</span>
        </article>
    </section>

    <section class="card tw" style="margin-bottom:16px">
        <table>
            <caption>Adeudos pendientes</caption>
            <thead>
                <tr><th>Concepto</th><th>Periodo</th><th>Grupo</th><th>Importe</th><th>Vencimiento</th><th>Registrar pago</th></tr>
            </thead>
            <tbody>
            @forelse($adeudos as $adeudo)
                <tr>
                    <td>{{ $adeudo->concepto }}</td>
                    <td>{{ $adeudo->periodo }}</td>
                    <td>{{ $adeudo->inscripcion->grupo->etiqueta }}</td>
                    <td>${{ number_format($adeudo->importe, 2) }}</td>
                    <td>
                        {{ $adeudo->fecha_vencimiento?->format('d/m/Y') }}
                        @if($adeudo->fecha_vencimiento && $adeudo->fecha_vencimiento->isPast())
                            <span class="st Vencido">Vencido</span>
                        @endif
                    </td>
                    <td>
                        <form method="POST" action="{{ route('pagos.store', $alumno) }}"
                              style="display:flex;gap:6px;align-items:center">
                            @csrf
                            <input type="hidden" name="adeudo_id" value="{{ $adeudo->id }}">
                            <select name="metodo_pago" required aria-label="Método de pago">
                                <option>Efectivo</option>
                                <option>Transferencia</option>
                                <option>Tarjeta</option>
                            </select>
                            <button class="btn s p" style="min-height:30px"
                                    onclick="return confirm('¿Registrar el pago de ${{ number_format($adeudo->importe, 2) }}?')">
                                Registrar pago
                            </button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Este alumno no tiene adeudos pendientes.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    {{-- Historial --}}
    <section class="card tw">
        <table>
            <caption>Últimos pagos</caption>
            <thead>
                <tr><th>Folio</th><th>Concepto</th><th>Importe</th><th>Fecha</th><th>Estatus</th><th>Acciones</th></tr>
            </thead>
            <tbody>
            @forelse($pagos as $pago)
                <tr>
                    <td>{{ $pago->folio }}</td>
                    <td>{{ $pago->concepto }} {{ $pago->periodo }}</td>
                    <td>${{ number_format($pago->importe, 2) }}</td>
                    <td>{{ $pago->fecha_pago->format('d/m/Y H:i') }}</td>
                    <td>
                        <span class="st {{ $pago->estatus }}">{{ $pago->estatus }}</span>
                        @if($pago->estatus === 'Cancelado')
                            <br><small>{{ $pago->motivo_cancelacion }}</small>
                        @endif
                    </td>
                    <td>
                        <a class="btn s" style="min-height:30px" target="_blank"
                           href="{{ route('pagos.ficha', $pago) }}">Ficha PDF</a>

                        @if($pago->estatus !== 'Cancelado' && auth()->user()->rol === 'administrador')
                            <form method="POST" action="{{ route('pagos.cancelar', $pago) }}"
                                  style="display:inline-flex;gap:4px;margin-top:4px">
                                @csrf @method('PATCH')
                                <input name="motivo" required minlength="5" maxlength="255"
                                       placeholder="Motivo de cancelación">
                                <button class="btn s" style="min-height:30px;background:var(--bad);color:#fff"
                                        onclick="return confirm('¿Cancelar el pago {{ $pago->folio }}?')">Cancelar</button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6">Sin pagos registrados.</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
@endisset
@endsection