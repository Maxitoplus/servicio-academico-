@extends('layouts.app')

@section('title', 'Horario de ' . $docente->nombre_completo)

@section('content')
<div class="head">
    <div>
        <h1>{{ $docente->nombre_completo }}</h1>
        <p class="sub">Horario semanal · {{ $docente->numero_empleado }}</p>
    </div>
    <a class="btn" href="{{ route('docentes') }}">← Volver</a>
</div>

<section class="card" style="padding:16px">
    @include('partials.horario-semanal', ['horarios' => $horarios, 'mostrar' => 'grupo'])
</section>
@endsection