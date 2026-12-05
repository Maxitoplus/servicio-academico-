@php
    $dias = [1=>'Lunes', 2=>'Martes', 3=>'Miércoles', 4=>'Jueves', 5=>'Viernes', 6=>'Sábado'];
    $porDia = $horarios->groupBy('dia_semana');
@endphp

<div class="tw">
<table>
    <thead><tr><th style="width:120px">Día</th><th>Clases</th></tr></thead>
    <tbody>
    @foreach($dias as $n => $dia)
        <tr>
            <th>{{ $dia }}</th>
            <td>
                @forelse($porDia[$n] ?? [] as $h)
                    <div style="margin-bottom:4px">
                        <strong>{{ substr($h->hora_inicio, 0, 5) }}–{{ substr($h->hora_fin, 0, 5) }}</strong>
                        · {{ $h->grupoMateria->materia->nombre }}
                        @if(($mostrar ?? '') === 'grupo') · {{ $h->grupoMateria->grupo->etiqueta }} @endif
                        @if(($mostrar ?? '') === 'docente') · {{ $h->grupoMateria->docente?->nombre_completo ?? 'Sin docente' }} @endif
                        @if($h->aula) · Aula {{ $h->aula }} @endif
                        @if(!empty($borrar))
                            <form method="POST" action="{{ route('horarios.destroy', $h) }}" style="display:inline">
                                @csrf @method('DELETE')
                                <button class="btn s" style="min-height:24px" onclick="return confirm('¿Eliminar este horario?')">✕</button>
                            </form>
                        @endif
                    </div>
                @empty
                    <span style="color:var(--muted)">—</span>
                @endforelse
            </td>
        </tr>
    @endforeach
    </tbody>
</table>
</div>