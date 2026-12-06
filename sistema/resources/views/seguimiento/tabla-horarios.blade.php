@php
    ['filas'=>$filas,'conflictos'=>$conflictos]=\App\Services\HorarioSemanal::construir($horarios,$dias);
@endphp
<div class="sa-organizacion">
    @include('seguimiento.cuadricula-semanal',['mostrarGrupo'=>$mostrarGrupo ?? false])
</div>
