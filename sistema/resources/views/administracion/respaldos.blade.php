@extends('layouts.app')
@section('title','Respaldos')
@section('content')
<div class="sa-page-heading"><div><h1>Respaldos de base de datos</h1><p class="sub">Consulta las copias locales existentes. Por privacidad no pueden descargarse por esta pantalla.</p></div></div>
<section class="sa-surface"><h2>Última copia local</h2>@if($archivos->isEmpty())<p class="sa-notice sa-warning">No se encontró ningún respaldo. Ejecuta el comando desde el servidor.</p>@else<p class="sa-notice sa-good">Archivo disponible: {{ \Illuminate\Support\Carbon::createFromTimestamp($archivos->first()['fecha'],'America/Monterrey')->format('d/m/Y H:i') }}</p>@endif<p>Comando manual: <code>php artisan escuela:respaldo</code></p><p>Horario configurado: 03:00 (Monterrey). Requiere que el programador de Laravel esté activo. La existencia de un archivo no garantiza que pueda restaurarse.</p></section>
<section class="sa-surface"><h2>Copias disponibles</h2><div class="tw"><table><thead><tr><th>Archivo</th><th>Fecha</th><th>Tamaño</th></tr></thead><tbody>@forelse($archivos as $a)<tr><td>{{ $a['nombre'] }}</td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($a['fecha'],'America/Monterrey')->format('d/m/Y H:i') }}</td><td>{{ number_format($a['bytes']/1024,1) }} KB</td></tr>@empty<tr><td colspan="3">Sin copias locales.</td></tr>@endforelse</tbody></table></div></section>
@endsection
