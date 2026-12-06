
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
<style>
.sa-menu-shell{display:flex;flex:1;flex-direction:column;min-width:0;min-height:0;width:100%;height:100%;box-sizing:border-box;color:#fff;line-height:1.45}
.sa-menu-brand,.sa-menu-user{display:flex!important;align-items:center;gap:10px;min-width:0;padding:8px 4px;text-decoration:none!important;color:#fff!important;overflow-wrap:anywhere}.sa-menu-brand strong,.sa-menu-user strong{display:block;font-size:15px;font-weight:650}.sa-menu-brand small,.sa-menu-user small{display:block;font-size:13px;color:#DFE5F0;margin-top:3px}.sa-menu-logo{flex:0 0 36px;height:36px;border-radius:9px;background:#405D91;color:#fff;display:flex;align-items:center;justify-content:center;font-size:15px;font-weight:700}
.sa-menu-links{flex:1;min-height:0;overflow-y:auto;padding:15px 2px;scrollbar-width:thin}.sa-menu-label{margin:0 0 10px;padding:0 9px;font-size:12px;color:#DFE5F0;letter-spacing:.04em;text-transform:uppercase}.sa-menu-link,.sa-menu-section>summary,.sa-menu-sub>a{display:flex!important;align-items:center;gap:7px;position:relative!important;box-sizing:border-box;min-height:44px;padding:10px 12px;margin:3px 0;border-radius:8px;color:#F2F4F8!important;font-size:15px!important;font-weight:550;line-height:1.35;text-decoration:none!important;white-space:normal!important;overflow-wrap:anywhere}.sa-menu-section>summary{cursor:pointer;justify-content:space-between;list-style:none}.sa-menu-section>summary::-webkit-details-marker{display:none}.sa-menu-section>summary::after{content:'▾';font-size:16px;flex:none}.sa-menu-section[open]>summary::after{content:'▴'}.sa-menu-section[open]>summary{background:#334765}.sa-menu-sub{padding:1px 0 5px 10px;margin-left:8px;border-left:1px solid #74819A}.sa-menu-sub>a{font-size:14px!important;font-weight:450;min-height:44px;padding:9px 10px}.sa-menu-link[aria-current="page"],.sa-menu-sub>a[aria-current="page"]{background:#405D91!important;color:white!important;font-weight:700;border-left:3px solid #E6C88F}.sa-menu-link:hover,.sa-menu-sub>a:hover,.sa-menu-section>summary:hover{background:#334765}.sa-menu-shell :is(a,summary):focus-visible{outline:3px solid #E6C88F;outline-offset:-2px}.sa-menu-user{margin-top:auto;padding-top:12px;border-top:1px solid #586781;flex-shrink:0}
</style>
</aside>
