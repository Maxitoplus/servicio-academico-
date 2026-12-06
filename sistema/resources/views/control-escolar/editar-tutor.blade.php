@extends('layouts.app')
@section('title','Editar tutor')
@section('content')
<div class="sa-page-heading"><div><h1>Editar tutor</h1><p class="sub">Actualiza los datos personales y de contacto.</p></div><a class="btn s" href="{{ route('escolar.tutores') }}">Volver a tutores</a></div>
@if($errors->any())
    <div class="sa-notice sa-bad" role="alert">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
<section class="card">
    <form method="POST" action="{{ route('escolar.tutores.update',$tutor->id) }}">
        @csrf
        @method('PUT')
        <div class="sa-fields">
            @foreach(['nombres'=>['Nombres',100,true],'apellido_paterno'=>['Apellido paterno',60,true],'apellido_materno'=>['Apellido materno',60,false],'telefono'=>['Teléfono (10 dígitos)',10,false],'email'=>['Correo de contacto',150,false]] as $campo=>$info)
                <div class="sa-field"><label for="{{ $campo }}">{{ $info[0] }}</label><input id="{{ $campo }}" name="{{ $campo }}" type="{{ $campo==='email'?'email':($campo==='telefono'?'tel':'text') }}" maxlength="{{ $info[1] }}" value="{{ old($campo,$tutor->{$campo}) }}" @if($info[2]) required @endif @if($campo==='telefono') pattern="[0-9]{10}" @endif></div>
            @endforeach
        </div>
        <p class="sa-prose">La cuenta de acceso y los vínculos con alumnos no se modificarán.</p>
        <div class="sa-actions"><button class="btn p">Guardar cambios</button><a class="btn s" href="{{ route('escolar.tutores') }}">Cancelar</a></div>
    </form>
</section>
@endsection
