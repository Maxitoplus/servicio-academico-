<table><thead><tr><th>Día y hora</th><th>Materia</th><th>Grupo</th><th>Aula</th></tr></thead><tbody>
@forelse($horarios as $h)<tr><td>{{ $dias[$h->dia] }}<span class="ac-small">{{ substr($h->inicio,0,5) }} – {{ substr($h->fin,0,5) }}</span></td><td>{{ $h->materia }}</td><td>{{ $h->grado }}{{ $h->nombre_grupo }}</td><td>{{ $h->aula ?? '—' }}</td></tr>@empty<tr><td colspan="4">No hay horarios disponibles.</td></tr>@endforelse
</tbody></table>
