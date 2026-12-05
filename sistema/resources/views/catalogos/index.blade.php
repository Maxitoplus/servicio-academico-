@extends('layouts.app')
@section('title', $titulo)
@section('content')
<div class="head">
    <div><h1>{{ $titulo }}</h1><p class="sub">Administración de catálogos escolares</p></div>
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
    <h2>{{ $edicion ? 'Editar registro #'.$edicion->id : 'Nuevo registro' }}</h2>
    <form method="POST" action="{{ $edicion ? route($catalogo.'.update', $edicion->id) : route($catalogo.'.store') }}">
        @csrf
        @if($edicion) @method('PUT') @endif
        <div class="cat-grid">
            @foreach($campos as $clave => $campo)
                @php($valor = old($clave, $edicion->{$clave} ?? ($clave === 'activo' || $clave === 'activa' ? 1 : ($clave === 'estatus' ? 'Activo' : ''))))
                <div class="cat-field">
                    <label for="cat-{{ $clave }}">{{ $campo[0] }}</label>
                    @if($campo[1] === 'select')
                        <select id="cat-{{ $clave }}" name="{{ $clave }}" required>
                            <option value="">Seleccionar</option>
                            @foreach($campo[2] as $k => $nombre)
                                <option value="{{ $k }}" @selected((string)$valor === (string)$k)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    @else
                        <input id="cat-{{ $clave }}" name="{{ $clave }}" type="{{ $campo[1] }}" value="{{ $valor }}"
                            @if(in_array($campo[1], ['text','email'])) maxlength="{{ $campo[2] }}" @endif
                            @if($campo[1] === 'number') min="1" max="{{ $campo[2] }}" step="1" @endif
                            @if(!($campo[3] ?? false)) required @endif>
                    @endif
                </div>
            @endforeach
        </div>
        <button class="btn p" type="submit">{{ $edicion ? 'Guardar cambios' : 'Registrar' }}</button>
        @if($edicion)<a class="btn s" href="{{ route($catalogo) }}">Cancelar edición</a>@endif
    </form>
</section>
<section class="card cat-panel">
    <form method="GET" action="{{ route($catalogo) }}" class="cat-search">
        <label for="cat-buscar">Buscar registro</label>
        <input id="cat-buscar" name="buscar" value="{{ request('buscar') }}" maxlength="120">
        <button class="btn p" type="submit">Buscar</button>
        <a class="btn s" href="{{ route($catalogo) }}">Limpiar</a>
    </form>
</section>
<section class="card tw cat-table">
    <table>
        <caption>Registros: {{ $registros->total() }}</caption>
        <thead><tr><th>ID</th>@foreach($campos as $campo)<th>{{ $campo[0] }}</th>@endforeach<th>Acciones</th></tr></thead>
        <tbody>
            @forelse($registros as $registro)
                <tr><td>{{ $registro->id }}</td>
                    @foreach($campos as $clave => $campo)
                        <td>{{ $campo[1] === 'select' ? ($campo[2][$registro->{$clave}] ?? 'Sin asignar') : ($registro->{$clave} ?? '—') }}</td>
                    @endforeach
                    <td><a class="btn s" href="{{ route($catalogo, ['editar' => $registro->id]) }}">Editar</a></td>
                </tr>
            @empty
                <tr><td colspan="{{ count($campos)+2 }}">No hay registros.</td></tr>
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
</style>
@endsection