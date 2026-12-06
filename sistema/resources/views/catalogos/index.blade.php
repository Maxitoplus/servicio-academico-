@extends('layouts.app')
@section('title', $titulo)
@section('content')
<div class="head">
    <div><h1>{{ $catalogo==='docentes'?'Personal docente':$titulo }}</h1><p class="sub">{{ $catalogo==='docentes'?'Registro y actualización del personal escolar.':'Administración de catálogos escolares' }}</p></div>
    <a class="btn s" href="{{ route('home') }}">Inicio</a>
</div>
@if(session('exito'))
    <div class="cat-success" role="status">{{ session('exito') }}</div>
@endif
@if($errors->any())
    <div class="cat-error" role="alert">
        @foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
<section class="card cat-panel">
    <details class="sa-form-toggle" @if($edicion || $errors->any() || $registros->total() === 0) open @endif>
    <summary>{{ $edicion ? 'Editar registro' : 'Nuevo registro' }}</summary>
    <form method="POST" @if($catalogo==='ciclos') data-sa-ciclo data-hoy="{{ \App\Services\ReglasEscolares::hoy() }}" data-inicio-original="{{ $edicion->fecha_inicio ?? '' }}" data-fin-original="{{ $edicion->fecha_fin ?? '' }}" @endif action="{{ $edicion ? route($catalogo.'.update', $edicion->id) : route($catalogo.'.store') }}">
        @csrf
        @if($edicion) @method('PUT') @endif
        <div class="cat-grid">
            @foreach($campos as $clave => $campo)
                @php($valor = old($clave, $edicion->{$clave} ?? ($clave === 'activo' || $clave === 'activa' ? 1 : ($clave === 'estatus' ? 'Activo' : ($clave === 'capacidad' ? 45 : '')))))
                <div class="cat-field">
                    <label for="cat-{{ $clave }}">{{ $campo[0] }}</label>
                    @if($campo[1] === 'select')
                        <select id="cat-{{ $clave }}" name="{{ $clave }}" required>
                            <option value="">Seleccionar</option>
                            @foreach($campo[2] as $k => $nombre)
                                @if($clave!=='ciclo_escolar_id' || in_array((int)$k,$ciclosDisponibles,true) || ($edicion && (int)$edicion->ciclo_escolar_id===(int)$k))
                                    <option value="{{ $k }}" @selected((string)$valor === (string)$k)>{{ $nombre }}</option>
                                @endif
                            @endforeach
                        </select>
                    @else
                        <input id="cat-{{ $clave }}" name="{{ $clave }}" type="{{ $campo[1] }}" value="{{ $valor }}"
                            @if(in_array($campo[1], ['text','email'])) maxlength="{{ $campo[2] }}" @endif
                            @if($campo[1] === 'number') min="1" max="{{ $campo[2] }}" step="1" @endif
                            @if($catalogo==='ciclos' && $campo[1]==='date' && (!$edicion || $edicion->{$clave} >= \App\Services\ReglasEscolares::hoy())) min="{{ \App\Services\ReglasEscolares::hoy() }}" @endif
                            @if(!($campo[3] ?? false)) required @endif>
                    @endif
                    @if($clave==='capacidad')<small class="sa-prose">De 1 a 45 alumnos. Si se deja vacío se aplica 45.</small>@endif
                    @if($catalogo==='ciclos' && $clave==='fecha_inicio')<small class="sa-prose">Los nuevos ciclos comienzan hoy o después. Se conserva la fecha de inicio histórica.</small>@endif
                    @if($catalogo==='ciclos' && $clave==='fecha_fin')<small class="sa-prose">Debe ser posterior al inicio. Un ciclo vencido no puede permanecer habilitado.</small>@endif
                </div>
            @endforeach
        </div>
        <button class="btn p" type="submit">{{ $edicion ? 'Guardar cambios' : 'Registrar' }}</button>
        @if($edicion)<a class="btn s" href="{{ route($catalogo) }}">Cancelar edición</a>@endif
    </form>
    </details>
</section>
<section class="card cat-panel">
    <form method="GET" action="{{ route($catalogo) }}" class="cat-search">
        <label for="cat-buscar">{{ $catalogo==='docentes'?'Nombre, correo o número de empleado':'Buscar registro' }}</label>
        <input id="cat-buscar" name="buscar" value="{{ request('buscar') }}" maxlength="120">
        @if($catalogo==='docentes')
            <label for="cat-estatus">Estado</label><select id="cat-estatus" name="estatus"><option value="">Todos</option><option value="Activo" @selected(request('estatus')==='Activo')>Activo</option><option value="Inactivo" @selected(request('estatus')==='Inactivo')>Inactivo</option></select>
        @endif
        <button class="btn p" type="submit">Buscar</button>
        <a class="btn s" href="{{ route($catalogo) }}">Limpiar</a>
    </form>
</section>
<section class="card tw cat-table">
    <table>
        <caption>Registros: {{ $registros->total() }}</caption>
        <thead><tr>@foreach($campos as $campo)<th scope="col">{{ str_replace(' (opcional)', '', $campo[0]) }}</th>@endforeach<th scope="col">Acciones</th></tr></thead>
        <tbody>
            @forelse($registros as $registro)
                <tr>
                    @foreach($campos as $clave => $campo)
                        <td>
                            @if($catalogo==='ciclos' && $clave==='activo' && $registro->fecha_fin < \App\Services\ReglasEscolares::hoy())
                                <span class="sa-status-inactive">{{ $registro->activo ? 'Vencido (marcado activo)' : 'Vencido · Inactivo' }}</span>
                            @elseif($clave==='capacidad' && ($registro->capacidad===null || $registro->capacidad>45))
                                45 <small class="sa-prose">(límite aplicado; revisar registro anterior)</small>
                            @else
                                {{ $campo[1] === 'select' ? ($campo[2][$registro->{$clave}] ?? 'Sin asignar') : ($registro->{$clave} ?? '—') }}
                            @endif
                        </td>
                    @endforeach
                    <td><a class="btn s" href="{{ route($catalogo, ['editar' => $registro->id]) }}">Editar</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($campos)+1 }}">No hay registros.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="cat-panel">
        @if(!$registros->onFirstPage())<a class="btn s" href="{{ $registros->previousPageUrl() }}">Anterior</a>@endif
        Página {{ $registros->currentPage() }} de {{ $registros->lastPage() }}
        @if($registros->hasMorePages())<a class="btn s" href="{{ $registros->nextPageUrl() }}">Siguiente</a>@endif
    </div>
</section>
<style>
.cat-panel{padding:22px;margin:18px 0}.cat-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:18px 0}.cat-field{display:flex;flex-direction:column;gap:8px}.cat-field label,.cat-search label{font-weight:600}.cat-field input,.cat-field select,.cat-search input{padding:10px 12px;border:1px solid #b8c5ce;border-radius:7px;background:#fff;color:#173343;width:100%}.cat-search{display:flex;gap:10px;align-items:center;flex-wrap:wrap}.cat-search input{flex:1;min-width:150px}.cat-table{overflow-x:auto}.cat-success,.cat-error{padding:14px;border-radius:8px;margin:12px 0}.cat-success{background:#dcfce7;color:#166534}.cat-error{background:#fee2e2;color:#991b1b}@media(max-width:760px){.cat-grid{grid-template-columns:1fr}}

.sa-form-toggle > summary{display:flex;align-items:center;justify-content:space-between;gap:12px;min-height:44px;box-sizing:border-box;padding:10px 14px;background:#0e7490;color:#fff;border-radius:8px;cursor:pointer;font-size:16px;font-weight:650;list-style:none}
.sa-form-toggle > summary::-webkit-details-marker{display:none}.sa-form-toggle > summary::after{content:'Abrir +';font-size:14px;font-weight:500}.sa-form-toggle[open] > summary::after{content:'Cerrar −'}
.sa-form-toggle > form{margin-top:18px}.sa-form-toggle > p{margin:14px 0;color:#344b59;font-size:15px;line-height:1.5}
.sa-form-toggle summary:focus-visible,.ce-panel :is(a,button,input,select):focus-visible,.cat-panel :is(a,button,input,select):focus-visible,.ce-table :is(a,button,input,select):focus-visible,.cat-table :is(a,button,input,select):focus-visible{outline:3px solid #1687a7;outline-offset:3px}
.ce-panel,.cat-panel,.ce-table,.cat-table{font-size:16px;line-height:1.5}.ce-field label,.cat-field label,.cat-search label{font-size:16px}.ce-field input,.ce-field select,.cat-field input,.cat-field select,.cat-search input{font-size:16px;min-height:44px;box-sizing:border-box}.ce-panel .btn,.cat-panel .btn,.ce-table .btn,.cat-table .btn{min-height:44px;font-size:15px;box-sizing:border-box}
.ce-table table th,.cat-table table th{font-size:15px;color:#334b59;padding:12px 10px}.ce-table table td,.cat-table table td{font-size:15px;padding:13px 10px;line-height:1.5;overflow-wrap:anywhere}.ce-table table caption,.cat-table table caption{font-size:16px;font-weight:600;padding:12px}.sa-cell-main{display:block;font-weight:550;color:#173343}.sa-cell-sub{display:block;font-size:14px;color:#49606d;margin-top:2px}
</style>
@endsection