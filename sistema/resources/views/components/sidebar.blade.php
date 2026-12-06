<aside class="side" id="sa-menu-lateral">
@php
    $usuarioMenu = auth()->user();
    $seccionesMenu = [
        ['Inicio', [['home','Inicio',['administrador','secretaria','cajero','docente','tutor','alumno','direccion','rh']]]],
        ['Control escolar', [
            ['alumnos','Alumnos',['administrador','secretaria']],
            ['escolar.inscripciones','Inscripciones',['administrador','secretaria']],
            ['escolar.tutores','Tutores',['administrador','secretaria']],
            ['escolar.vinculos','Vincular alumnos',['administrador','secretaria']],
        ]],
        ['Organización académica', [
            ['ciclos','Ciclos escolares',['administrador']],
            ['grupos','Grupos',['administrador','secretaria']],
            ['docentes','Docentes',['administrador']],
            ['materias','Materias',['administrador']],
            ['escolar.asignaciones-docentes','Docentes por grupo',['administrador']],
            ['escolar.asignaciones-materias','Materias por grupo',['administrador']],
            ['seguimiento.horarios','Horarios',['administrador']],
        ]],
        ['Personal docente', [['docentes','Personal docente',['rh']]]],
        ['Calificaciones', [['calificaciones','Calificaciones',['administrador']]]],
        ['Finanzas', [
            ['finanzas.index','Cargos y cobros',['administrador','cajero']],
            ['finanzas.movimientos','Historial de pagos',['administrador','cajero']],
            ['finanzas.conceptos','Conceptos de cobro',['administrador']],
            ['pagos','Resumen de recaudación',['administrador','cajero']],
            ['informes.index','Estados de cuenta',['cajero']],
        ]],
        ['Reportes', [
            ['reportes.index','Reportes institucionales',['administrador','direccion']],
            ['informes.index','Informes individuales',['administrador','direccion','secretaria']],
        ]],
        ['Administración', [
            ['admin.configuracion','Configuración institucional',['administrador']],
            ['admin.bitacora','Bitácora',['administrador']],
            ['admin.respaldos','Respaldos',['administrador']],
            ['escolar.usuarios','Administrar usuarios',['administrador']],
            ['seguimiento.cuentas','Vincular cuentas escolares',['administrador']],
        ]],
        ['Mi docencia', [['seguimiento.docente','Mis clases',['docente']]]],
        ['Mi expediente', [['seguimiento.alumno','Mi expediente',['alumno']]]],
        ['Mis hijos', [['tutor.index','Mis hijos',['tutor']]]],
    ];
    $esActualMenu = fn($nombre) => request()->routeIs($nombre, $nombre.'.*') || ($nombre==='finanzas.index' && request()->routeIs('finanzas.cargos.*','finanzas.pagos.*','finanzas.exportar')) || ($nombre==='pagos' && request()->routeIs('ficha')) || ($nombre==='informes.index' && request()->routeIs('informes.*')) || ($nombre==='seguimiento.docente' && request()->routeIs('seguimiento.docente.*'));
@endphp
<div class="sa-menu-shell">
    <a class="sa-menu-brand" href="{{ route('home') }}">
        <span class="sa-menu-logo" aria-hidden="true">SA</span>
        <span><strong>{{ app(\App\Services\ConfiguracionEscolar::class)->datos()->nombre }}</strong><small>Gestión escolar</small></span>
    </a>
    <nav class="sa-menu-links" aria-label="Menú principal">
        <p class="sa-menu-label">Menú principal</p>
        @foreach($seccionesMenu as [$tituloMenu, $opcionesMenu])
            @php
                $permitidasMenu = array_values(array_filter($opcionesMenu, fn($opcion) => $usuarioMenu?->tieneRol(...$opcion[2]) && \Illuminate\Support\Facades\Route::has($opcion[0])));
                $grupoMenu = count($opcionesMenu) > 1;
                $abiertoMenu = count(array_filter($permitidasMenu, fn($opcion) => $esActualMenu($opcion[0]))) > 0;
            @endphp
            @if(count($permitidasMenu))
                @if($grupoMenu)
                    <details class="sa-menu-section" @if($abiertoMenu) open @endif>
                        <summary>{{ $tituloMenu }}</summary>
                        <div class="sa-menu-sub">
                            @foreach($permitidasMenu as [$rutaMenu,$textoMenu,$rolesMenu])
                                <a href="{{ route($rutaMenu) }}" @if($esActualMenu($rutaMenu)) aria-current="page" @endif>{{ $textoMenu }}</a>
                            @endforeach
                        </div>
                    </details>
                @else
                    @php
                        [$rutaMenu,$textoMenu,$rolesMenu] = $permitidasMenu[0];
                    @endphp
                    <a class="sa-menu-link" href="{{ route($rutaMenu) }}" @if($esActualMenu($rutaMenu)) aria-current="page" @endif>{{ $textoMenu }}</a>
                @endif
            @endif
        @endforeach
    </nav>
    <div class="sa-menu-user">
        <span class="sa-menu-logo" aria-hidden="true">{{ mb_strtoupper(mb_substr($usuarioMenu?->name ?? 'U',0,1)) }}</span>
        <span><strong>{{ $usuarioMenu?->name ?? 'Usuario' }}</strong><small>{{ $usuarioMenu?->nombre_rol ?? 'Sin rol' }}</small></span>
    </div>
</div>
<link rel="stylesheet" href="{{ asset('css/escolar/sidebar.css') }}">
</aside>
