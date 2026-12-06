@extends('layouts.app')
@section('title','Informe individual')
@section('content')
<div class="sa-actions sa-print-hide"><a class="btn s" href="{{ route('informes.index',['tipo'=>$tipo]) }}">Volver a informes</a><a class="btn p" href="{{ route('informes.ver',[$inscripcion->id,$tipo,'pdf'=>1]) }}">Descargar PDF</a><button type="button" class="btn s" onclick="window.print()">Imprimir</button></div>
<section class="card ac-panel tw">@include('informes.contenido')</section>
@endsection
