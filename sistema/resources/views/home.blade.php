@extends('layouts.app')
@section('title', 'Panel principal')
@section('content')
<div class="sa-dashboard">
    <div class="sa-page-heading">
        <div><p class="sa-overline">Panel principal</p><h1>Panel de {{ $user->nombre_rol }}</h1><p class="sub">Bienvenido, {{ $user->name }}. Consulta la actividad escolar.</p></div>
        <span class="sa-chip">{{ $ciclos->isEmpty() ? 'Sin ciclo activo' : $ciclos->implode(' · ') }}</span>
    </div>
    @if($user->tieneRol('administrador','secretaria'))
        <form class="sa-searchbar" method="GET" action="{{ route('alumnos') }}">
            <label for="panel-buscar">Buscar expediente</label><input type="search" id="panel-buscar" name="buscar" maxlength="220" placeholder="Nombre o matrícula" required><button class="btn p">Buscar alumno</button>
        </form>
    @endif
    <div class="sa-metrics">
        @foreach($indicadores as [$etiqueta,$valor,$nota])
            <article class="sa-surface sa-metric"><span class="sa-overline">{{ $etiqueta }}</span><strong>{{ $valor }}</strong><small>{{ $nota }}</small></article>
        @endforeach
    </div>
    <div class="sa-dash-columns">
        @if($accesos)
            <section class="sa-surface"><h2>Accesos rápidos</h2><div class="sa-quick-grid">
                @foreach($accesos as [$ruta,$texto,$nota])
                    <a class="sa-quick" href="{{ route($ruta) }}"><strong>{{ $texto }} <span aria-hidden="true">→</span></strong><small>{{ $nota }}</small></a>
                @endforeach
            </div></section>
        @endif
        @if($avisos)
            <section class="sa-surface"><h2>Avisos importantes</h2>
                @foreach($avisos as [$texto,$cantidad,$nota])
                    <div class="sa-notice {{ $cantidad ? 'sa-warning' : '' }}"><strong>{{ $cantidad }} · {{ $texto }}</strong><small>{{ $nota }}</small></div>
                @endforeach
            </section>
        @endif
    </div>
    @if($user->tieneRol('administrador'))
        <section class="sa-surface"><div class="sa-page-heading"><h2>Movimientos recientes</h2><a class="btn s" href="{{ route('finanzas.movimientos') }}">Ver historial</a></div><div class="tw"><table><thead><tr><th scope="col">Alumno</th><th scope="col">Concepto</th><th scope="col">Importe</th><th scope="col">Estado</th><th scope="col">Acción</th></tr></thead><tbody>
            @forelse($movimientos as $p)
                <tr><td>{{ $p->nombres }} {{ $p->apellido_paterno }} {{ $p->apellido_materno }}</td><td>{{ $p->concepto }}<small class="sa-line">{{ \Illuminate\Support\Carbon::parse($p->fecha_pago,config('app.timezone'))->setTimezone('America/Monterrey')->format('d/m/Y H:i') }}</small></td><td>${{ number_format($p->importe,2) }}</td><td><span class="sa-status {{ $p->estatus==='Pagado'?'sa-good':($p->estatus==='Cancelado'?'sa-bad':'sa-warning') }}">{{ $p->estatus }}</span></td><td><a class="sa-text-link" href="{{ route('pagos.ficha',$p->id) }}">Ver recibo</a></td></tr>
            @empty<tr><td colspan="5">No hay movimientos registrados.</td></tr>@endforelse
        </tbody></table></div></section>
    @endif
    @if($user->tieneRol('rh'))<section class="sa-surface"><h2>Personal docente</h2><p>Consulta el directorio, registra docentes y actualiza sus datos. Las cuentas de acceso, asignaciones académicas y finanzas se administran desde sus áreas correspondientes.</p></section>@endif
</div>
@endsection
