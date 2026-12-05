@extends('layouts.app')
@section('title','Vincular cuentas escolares')
@section('content')
<div class="head"><div><h1>Vincular cuentas escolares</h1><p class="sub">Asocia cada cuenta con su expediente real.</p></div></div>
@include('seguimiento.mensajes')
@foreach(['docentes'=>$docentes,'alumnos'=>$alumnos] as $tipo=>$personas)
<section class="card ac-panel ac-scroll">
    <details @if($tipo==='docentes' || request()->has('alumnos')) open @endif><summary>{{ $tipo==='docentes'?'Cuentas de docentes':'Cuentas de alumnos' }}</summary>
    <p>Primero crea una cuenta del rol correcto en Usuarios. Confirma la identidad antes de vincularla.</p>
    <table><thead><tr><th>Persona</th><th>Cuenta de acceso</th></tr></thead><tbody>
    @forelse($personas as $p)
    <tr><td><strong>{{ $p->nombres }} {{ $p->apellidos }}</strong><span class="ac-small">{{ $p->clave }}</span></td><td>
        @if($p->user_id){{ $p->cuenta }} @elseif($cuentas[$tipo]->isEmpty()) No hay cuentas disponibles. @else
        <form method="POST" action="{{ route('seguimiento.cuentas.vincular',[$tipo,$p->id]) }}" class="ac-field" onsubmit="return confirm('¿Vincular esta cuenta al expediente seleccionado?')">@csrf @method('PATCH')
            <select name="user_id" required aria-label="Cuenta para {{ $p->clave }}"><option value="">Selecciona la cuenta</option>@foreach($cuentas[$tipo] as $id=>$email)<option value="{{ $id }}">{{ $email }}</option>@endforeach</select><button class="btn p">Vincular cuenta</button>
        </form>@endif
    </td></tr>
    @empty<tr><td colspan="2">No hay registros.</td></tr>@endforelse
    </tbody></table>
    <div class="ac-pager">@if(!$personas->onFirstPage())<a class="btn s" href="{{ $personas->withQueryString()->previousPageUrl() }}">Anterior</a>@endif Página {{ $personas->currentPage() }} de {{ $personas->lastPage() }} @if($personas->hasMorePages())<a class="btn s" href="{{ $personas->withQueryString()->nextPageUrl() }}">Siguiente</a>@endif</div>
    </details>
</section>
@endforeach
@include('seguimiento.estilos')
@endsection
