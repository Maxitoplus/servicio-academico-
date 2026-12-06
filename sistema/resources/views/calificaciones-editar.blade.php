@extends('layouts.app')
@section('title','Revisar calificación')
@section('content')
<div class="sa-page-heading"><div><h1>Revisar calificación</h1><p class="sub">Corrección con motivo y registro en bitácora.</p></div><a class="btn s" href="{{ route('calificaciones') }}">Volver a calificaciones</a></div>
@if($errors->any())
    <div class="sa-notice sa-bad" role="alert">
        @foreach($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif
<section class="card">
    <h2>{{ $nota->nombres }} {{ $nota->apellido_paterno }} {{ $nota->apellido_materno }}</h2>
    <p class="sub">{{ $nota->matricula }} · {{ $nota->grado }}° {{ $nota->nombre_grupo }} · {{ $nota->ciclo }}</p>
    <div class="sa-fields"><div><strong>Materia</strong><p>{{ $nota->materia }}</p></div><div><strong>Periodo</strong><p>{{ $nota->periodo }}</p></div><div><strong>Nota registrada</strong><p>{{ $nota->calificacion }}</p></div></div>
    @if($editable)
        <form method="POST" action="{{ route('calificaciones.update',$nota->id) }}">
            @csrf
            @method('PUT')
            <div class="sa-fields">
                <div class="sa-field"><label for="calificacion">Calificación corregida</label><input id="calificacion" name="calificacion" type="number" min="{{ config('calificaciones.minima') }}" max="{{ config('calificaciones.maxima') }}" step="0.01" value="{{ old('calificacion',$nota->calificacion) }}" required></div>
                <div class="sa-field"><label for="observaciones">Observaciones</label><textarea id="observaciones" name="observaciones" maxlength="500" rows="3">{{ old('observaciones',$nota->observaciones) }}</textarea></div>
                <div class="sa-field"><label for="motivo">Motivo de la corrección (obligatorio)</label><textarea id="motivo" name="motivo" minlength="5" maxlength="250" rows="3" required>{{ old('motivo') }}</textarea></div>
            </div>
            <p class="sa-prose">Se conservará el periodo, materia y alumno. El valor anterior y el nuevo quedarán registrados en bitácora.</p>
            <div class="sa-actions"><button class="btn p">Guardar corrección</button><a class="btn s" href="{{ route('calificaciones') }}">Cancelar</a></div>
        </form>
    @else
        <p class="sa-notice sa-warning">Registro histórico o inactivo. Disponible solo para consulta.</p>
    @endif
</section>
@endsection
