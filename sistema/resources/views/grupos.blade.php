@extends('layouts.app')

@section('title', 'Grupos | Servicio Académico')

@section('content')
<section class="directory-page" id="moduloGrupos">
    <div class="head page-intro">
        <div>
            <span class="eyebrow">ORGANIZACIÓN ACADÉMICA</span>
            <h1>Grupos escolares</h1>
            <p class="sub">Consulta los grupos, asigna docentes y administra horarios.</p>
        </div>
    </div>

    <div class="directory-summary">
        <div class="summary-tile"><span>Grupos registrados</span><strong>{{ $grupos->count() }}</strong></div>
        <div class="summary-tile"><span>Alumnos inscritos</span><strong>{{ $grupos->sum('inscripciones_count') }}</strong></div>
    </div>

    <div class="card directory-card">
        <div class="directory-filters">
            <div class="form-field search-field">
                <label for="buscarGrupo">Buscar grupo</label>
                <input id="buscarGrupo" type="search" placeholder="Ej. 3° A">
            </div>
        </div>

        <div class="grupos-grid" id="listaGrupos">
            @forelse($grupos as $grupo)
                <article class="grupo-card" data-nombre="{{ $grupo->etiqueta }}">
                    <div class="grupo-card-top">
                        <span class="grupo-avatar">{{ $grupo->grado }}{{ $grupo->nombre_grupo }}</span>
                        <span class="status-pill">{{ $grupo->ciclo->nombre }}</span>
                    </div>
                    <h3>{{ $grupo->etiqueta }}</h3>
                    <div class="grupo-info"><span>Alumnos</span><strong>{{ $grupo->inscripciones_count }}</strong></div>
                    <div class="grupo-info"><span>Capacidad</span><strong>{{ $grupo->capacidad ?? '—' }}</strong></div>
                    <a class="btn p grupo-ver" href="{{ route('grupos.show', $grupo) }}"
                       style="display:block;text-align:center">Administrar grupo</a>
                </article>
            @empty
                <p class="empty-message">Aún no hay grupos registrados.</p>
            @endforelse
        </div>
    </div>
</section>

<style>
.grupos-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:18px;margin-top:10px}
.grupo-card{background:#fff;border:1px solid #dce5ec;border-radius:15px;padding:22px}
.grupo-card-top{display:flex;justify-content:space-between;align-items:center;gap:10px}
.grupo-avatar{display:grid;place-items:center;background:#e0f2fe;color:#075985;width:51px;height:51px;border-radius:13px;font-weight:800;font-size:18px}
.grupo-card h3{font-size:22px;margin:18px 0 12px}
.grupo-info{display:flex;justify-content:space-between;border-bottom:1px solid #edf2f7;padding:11px 0}
.grupo-ver{width:100%;margin-top:19px}
@media(max-width:1050px){.grupos-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:650px){.grupos-grid{grid-template-columns:1fr}}
</style>
@endsection

@push('scripts')
<script>
document.getElementById('buscarGrupo').addEventListener('input', e => {
    const t = e.target.value.toLowerCase().trim();
    document.querySelectorAll('.grupo-card').forEach(c => {
        c.style.display = c.dataset.nombre.toLowerCase().includes(t) ? '' : 'none';
    });
});
</script>
@endpush