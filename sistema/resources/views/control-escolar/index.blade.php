@extends('layouts.app')
@section('title', $titulo)
@section('content')
<div class="head"><div><h1>{{ $titulo }}</h1><p class="sub">Control escolar y administración</p></div><a class="btn s" href="{{ route('home') }}">Inicio</a></div>
@if(session('exito'))<div class="ce-ok" role="status">{{ session('exito') }}</div>@endif
@if($errors->any())<div class="ce-error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<section class="card ce-panel">
    <details class="sa-form-toggle" @if($errors->any() || $registros->total() === 0) open @endif>
    <summary>Nuevo registro</summary>
    @if($modo==='asignaciones-materias')<p>Si la materia ya existe en el grupo, se asignará el docente únicamente cuando no haya calificaciones registradas.</p>@endif
    @if($modo==='tutores')<p>La cuenta de acceso es opcional. Puedes vincular una cuenta de tutor existente después.</p>@endif
    <form method="POST" action="{{ route('escolar.'.$modo.'.store') }}">
        @csrf
        <div class="ce-grid">
            @foreach($campos as $clave=>$campo)
                <div class="ce-field">
                    <label for="ce-{{ $clave }}">{{ $campo['label'] }}{{ $campo['required'] ? ' *' : '' }}</label>
                    @if($campo['type']==='select')
                        <select id="ce-{{ $clave }}" name="{{ $clave }}" @if($campo['required']) required @endif>
                            <option value="">Seleccionar</option>
                            @foreach($campo['options'] as $id=>$label)<option value="{{ $id }}" @selected((string)old($clave)===(string)$id)>{{ $label }}</option>@endforeach
                        </select>
                        @if(!$campo['options'])<small>No hay registros disponibles en el catálogo correspondiente.</small>@endif
                    @else
                        <input id="ce-{{ $clave }}" name="{{ $clave }}" type="{{ $campo['type'] }}" maxlength="{{ $campo['max'] }}" @if($campo['type']!=='password') value="{{ old($clave,$clave==='fecha_inscripcion' ? now()->toDateString() : '') }}" @else minlength="12" autocomplete="new-password" @endif @if($campo['required']) required @endif>
                    @endif
                </div>
            @endforeach
        </div>
        <button class="btn p" type="submit">Guardar registro</button>
    </form>
    </details>
</section>
@if($modo==='usuarios')
<section class="card"><form method="GET" action="{{ route('escolar.usuarios') }}">
    <div class="sa-fields"><div class="sa-field"><label for="buscar-usuario">Buscar usuario</label><input id="buscar-usuario" name="buscar" value="{{ request('buscar') }}" maxlength="120" placeholder="Nombre o correo"></div>
    <div class="sa-field"><label for="rol-filtro">Rol</label><select id="rol-filtro" name="rol"><option value="">Todos los roles</option>@foreach($campos['rol']['options'] as $clave=>$label)<option value="{{ $clave }}" @selected(request('rol')===$clave)>{{ (new \App\Models\User(['rol'=>$clave]))->nombre_rol }}</option>@endforeach</select></div>
    <div class="sa-field"><label for="estado-filtro">Estado</label><select id="estado-filtro" name="activo"><option value="">Todos</option><option value="1" @selected(request('activo')==='1')>Activo</option><option value="0" @selected(request('activo')==='0')>Inactivo</option></select></div></div>
    <div class="sa-actions"><button class="btn p">Buscar</button><a class="btn s" href="{{ route('escolar.usuarios') }}">Limpiar</a></div>
</form></section>
@endif
<section class="card tw ce-table">
    @php
        $encabezados = match($modo) {
            'usuarios' => ['Usuario', 'Rol', 'Estado'],
            'tutores' => ['Tutor', 'Contacto', 'Cuenta de acceso'],
            'vinculos' => ['Alumno', 'Tutor', 'Parentesco', 'Principal'],
            'inscripciones' => ['Alumno', 'Grupo y ciclo', 'Fecha', 'Estado'],
            'asignaciones-docentes' => ['Grupo y ciclo', 'Docente', 'Tipo de asignación'],
            'asignaciones-materias' => ['Grupo y ciclo', 'Materia', 'Docente'],
            default => array_values($columnas),
        };
        $conAcciones = in_array($modo, ['usuarios','tutores','vinculos','inscripciones'], true);
    @endphp
    <table><caption>Registros: {{ $registros->total() }}</caption>
        <thead><tr>@foreach($encabezados as $etiqueta)<th scope="col">{{ $etiqueta }}</th>@endforeach @if($conAcciones)<th scope="col">Acciones</th>@endif</tr></thead>
        <tbody>
        @forelse($registros as $r)
            @php
                $grupo = isset($r->grado, $r->nombre_grupo) ? $r->grado.'° '.$r->nombre_grupo : '';
                $docente = trim(($r->nombres ?? '').' '.($r->apellidos ?? ''));
                $celdas = match($modo) {
                    'usuarios' => [[$r->name,$r->email],[(new \App\Models\User(['rol'=>$r->rol]))->nombre_rol],[$r->activo ? 'Activo' : 'Inactivo']],
                    'tutores' => [[trim($r->nombres.' '.$r->apellido_paterno.' '.($r->apellido_materno ?? ''))],[$r->telefono ?? 'Sin teléfono',$r->email ?? ''],[$r->cuenta ?? 'Sin vincular']],
                    'vinculos' => [[$r->alumno,$r->matricula],[$r->tutor.' '.$r->apellido_paterno],[$r->parentesco ?? '—'],[$r->es_principal ? 'Sí' : 'No']],
                    'inscripciones' => [[$r->nombres.' '.$r->apellido_paterno,$r->matricula],[$grupo,$r->ciclo],[$r->fecha_inscripcion],[$r->estatus]],
                    'asignaciones-docentes' => [[$grupo,$r->ciclo],[$docente ?: 'Sin asignar'],[$r->tipo_asignacion ?? '—']],
                    'asignaciones-materias' => [[$grupo,$r->ciclo],[$r->materia],[$docente ?: 'Sin asignar']],
                    default => array_map(fn($clave) => [$r->{$clave} ?? '—'], array_keys($columnas)),
                };
            @endphp
            <tr>
                @foreach($celdas as $celda)
                    <td>@if($modo==='usuarios' && $loop->index===2)<span class="sa-status {{ $r->activo ? 'sa-status-active' : 'sa-status-inactive' }}">{{ $celda[0] }}</span>@else<span class="sa-cell-main">{{ $celda[0] }}</span>@endif
                    @if(!empty($celda[1]))<span class="sa-cell-sub">{{ $celda[1] }}</span>@endif</td>
                @endforeach
                @if($modo==='usuarios')
                    <td><div class="sa-actions sa-user-actions">@if($r->id!=auth()->id() && $r->rol!=='administrador')<a class="btn s" href="{{ route('escolar.usuarios.edit',$r->id) }}">Editar</a><form method="POST" action="{{ route('escolar.usuarios.estado',$r->id) }}" onsubmit="return confirm('¿Cambiar el estado de esta cuenta?')">@csrf @method('PATCH')<input type="hidden" name="activo" value="{{ $r->activo ? 0 : 1 }}"><button class="btn s">{{ $r->activo ? 'Desactivar' : 'Activar' }}</button></form>@else <span class="sa-prose">Cuenta protegida</span> @endif</div></td>
                @elseif($modo==='tutores')
                    <td><div class="sa-actions"><a class="btn s" href="{{ route('escolar.tutores.edit',$r->id) }}">Editar</a></div>
                    @if(!$r->cuenta && $o['cuentasTutor'])<form method="POST" action="{{ route('escolar.tutores.cuenta',$r->id) }}" class="ce-field">@csrf @method('PATCH')<select name="user_id" required aria-label="Cuenta de tutor"><option value="">Cuenta de acceso</option>@foreach($o['cuentasTutor'] as $id=>$email)<option value="{{ $id }}">{{ $email }}</option>@endforeach</select><button class="btn s">Vincular cuenta</button></form>
                    @endif</td>
                @elseif($modo==='vinculos')
                    <td><form method="POST" action="{{ route('escolar.vinculos.destroy',$r->id) }}" onsubmit="return confirm('¿Retirar el acceso de este tutor al alumno?')">@csrf @method('DELETE')<button class="btn s">Desvincular</button></form></td>
                @elseif($modo==='inscripciones')
                    <td>@if($r->estatus==='Activa')<form method="POST" action="{{ route('escolar.inscripciones.baja',$r->id) }}" class="ce-field" onsubmit="return confirm('¿Cerrar esta inscripción? Se conservará su historial.')">@csrf @method('PATCH')<select name="estatus" required aria-label="Estado de inscripción"><option value="Baja">Baja</option><option value="Finalizada">Finalizada</option></select><button class="btn s">Cerrar inscripción</button></form>@else — @endif</td>
                @endif
            </tr>
        @empty<tr><td colspan="{{ count($encabezados)+($conAcciones ? 1 : 0) }}">No hay registros.</td></tr>@endforelse
        </tbody>
    </table>
    <div class="ce-panel">@if(!$registros->onFirstPage())<a class="btn s" href="{{ $registros->previousPageUrl() }}">Anterior</a>@endif Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }} @if($registros->hasMorePages())<a class="btn s" href="{{ $registros->nextPageUrl() }}">Siguiente</a>@endif</div>
</section>
<style>
.ce-panel{padding:22px;margin:18px 0}.ce-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:18px 0}.ce-field{display:flex;flex-direction:column;gap:7px}.ce-field label{font-weight:600}.ce-field input,.ce-field select{width:100%;padding:10px 12px;border:1px solid #b8c5ce;border-radius:7px;background:white;color:#173343}.ce-table{overflow-x:auto}.ce-ok,.ce-error{padding:14px;border-radius:8px;margin:12px 0}.ce-ok{background:#dcfce7;color:#166534}.ce-error{background:#fee2e2;color:#991b1b}@media(max-width:760px){.ce-grid{grid-template-columns:1fr}}

.sa-form-toggle > summary{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:44px;box-sizing:border-box;padding:10px 14px;background:#0e7490;color:#fff;border-radius:8px;cursor:pointer;font-size:16px;font-weight:650;list-style:none}
.sa-form-toggle > summary::-webkit-details-marker{display:none}.sa-form-toggle > summary::after{content:'Abrir +';font-size:14px;font-weight:500}.sa-form-toggle[open] > summary::after{content:'Cerrar −'}
.sa-form-toggle > form{margin-top:18px}.sa-form-toggle > p{margin:14px 0;color:#344b59;font-size:15px;line-height:1.5}
.sa-form-toggle summary:focus-visible,.ce-panel :is(a,button,input,select):focus-visible,.cat-panel :is(a,button,input,select):focus-visible,.ce-table :is(a,button,input,select):focus-visible,.cat-table :is(a,button,input,select):focus-visible{outline:3px solid #1687a7;outline-offset:3px}
.ce-panel,.cat-panel,.ce-table,.cat-table{font-size:16px;line-height:1.5}.ce-field label,.cat-field label,.cat-search label{font-size:16px}.ce-field input,.ce-field select,.cat-field input,.cat-field select,.cat-search input{font-size:16px;min-height:44px;box-sizing:border-box}.ce-panel .btn,.cat-panel .btn,.ce-table .btn,.cat-table .btn{min-height:44px;font-size:15px;box-sizing:border-box}
.ce-table table th,.cat-table table th{font-size:15px;color:#334b59;padding:12px 10px}.ce-table table td,.cat-table table td{font-size:15px;padding:13px 10px;line-height:1.5;overflow-wrap:anywhere}.ce-table table caption,.cat-table table caption{font-size:16px;font-weight:600;padding:12px}.sa-cell-main{display:block;font-weight:550;color:#173343}.sa-cell-sub{display:block;font-size:14px;color:#49606d;margin-top:2px}
</style>
@endsection
