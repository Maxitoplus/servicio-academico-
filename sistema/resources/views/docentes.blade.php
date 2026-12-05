@extends('layouts.app')

@section('title', 'Docentes | Servicio Académico')

@section('content')

<section class="directory-page">

    <div class="head page-intro">
        <div>
            <span class="eyebrow">PERSONAL ACADÉMICO</span>
            <h1>Directorio de docentes</h1>
            <p class="sub">Consulta a los docentes, sus grupos asignados y sus horarios.</p>
        </div>

        <span class="dashboard-chip">Personal académico</span>
    </div>

    <div class="directory-summary">
        <div class="summary-tile">
            <span>Docentes registrados</span>
            <strong>{{ $docentes->count() }}</strong>
        </div>

        <div class="summary-tile">
            <span>Grupos con docente</span>
            <strong>{{ $docentes->pluck('grupos')->flatten()->unique('id')->count() }}</strong>
        </div>

        <div class="summary-tile">
            <span>Activos</span>
            <strong>{{ $docentes->where('estatus', 'Activo')->count() }}</strong>
        </div>
    </div>

    <div class="card directory-card">

        <div class="directory-heading">
            <div>
                <h2>Personal docente</h2>
                <p class="sub">Busca por nombre, clave o grupo asignado.</p>
            </div>
        </div>

        <div class="directory-filters">
            <div class="form-field search-field">
                <label for="buscarDocente">Buscar docente</label>
                <input type="search" id="buscarDocente" placeholder="Nombre, clave o grupo...">
            </div>

            <div class="form-field">
                <label for="grupoDocente">Grado asignado</label>
                <select id="grupoDocente">
                    <option value="">Todos</option>
                    @for($i = 1; $i <= 6; $i++)
                        <option value="{{ $i }}">{{ $i }}°</option>
                    @endfor
                </select>
            </div>
        </div>

        <div class="tw">
            <table class="directory-table">
                <thead>
                    <tr>
                        <th>CLAVE</th>
                        <th>DOCENTE</th>
                        <th>GRUPO</th>
                        <th>CARGO</th>
                        <th>ESTADO</th>
                        <th>HORARIO</th>
                    </tr>
                </thead>

                <tbody id="tablaDocentes">
                @foreach($docentes as $docente)
                    <tr class="docente-fila" data-grado="{{ $docente->grupos->first()?->grado }}">
                        <td><span class="code-label">{{ $docente->numero_empleado }}</span></td>
                        <td>
                            <div class="person-cell">
                                <span class="person-avatar">{{ mb_substr($docente->nombres, 0, 1) }}</span>
                                <strong>{{ $docente->nombre_completo }}</strong>
                            </div>
                        </td>
                        <td>{{ $docente->grupos->map->etiqueta->join(', ') ?: '—' }}</td>
                        <td>{{ $docente->grupos->pluck('pivot.tipo_asignacion')->unique()->join(', ') ?: '—' }}</td>
                        <td><span class="status-pill">{{ $docente->estatus }}</span></td>
                        <td><a class="btn s" href="{{ route('docentes.horario', $docente) }}">Ver horario</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <p id="docentesVacio" class="empty-message" hidden>No se encontraron docentes.</p>

    </div>

</section>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const buscar = document.getElementById('buscarDocente');
    const grado = document.getElementById('grupoDocente');
    const filas = document.querySelectorAll('.docente-fila');
    const vacio = document.getElementById('docentesVacio');

    function filtrarDocentes() {
        const texto = buscar.value.toLocaleLowerCase().trim();
        let visibles = 0;

        filas.forEach(fila => {
            const coincideTexto = fila.textContent.toLocaleLowerCase().includes(texto);
            const coincideGrado = !grado.value || fila.dataset.grado === grado.value;
            const mostrar = coincideTexto && coincideGrado;

            fila.hidden = !mostrar;
            fila.style.display = mostrar ? '' : 'none';
            if (mostrar) visibles++;
        });

        vacio.hidden = visibles !== 0;
    }

    buscar.addEventListener('input', filtrarDocentes);
    grado.addEventListener('change', filtrarDocentes);
});
</script>
@endpush