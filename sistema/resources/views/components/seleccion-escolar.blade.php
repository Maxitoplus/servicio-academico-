<style>
body main#contenido .sa-select-search{display:grid;gap:6px;min-width:0;width:100%;margin-bottom:6px}
body main#contenido .sa-select-search label{font-weight:500;color:var(--muted)}
body main#contenido .sa-select-search input{width:100%;min-width:0;min-height:44px;box-sizing:border-box;border-radius:8px}
body main#contenido .sa-select-search small{color:var(--muted);line-height:1.4}
body main#contenido .sa-select-search+select{width:100%;min-width:0;min-height:44px;max-width:100%}
@media print{.sa-select-search{display:none!important}}
</style>
<script>
(() => {
    'use strict';
    const normalizar = texto => String(texto || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
    const nombres = new Set(['alumno_id','tutor_id','docente_id','inscripcion_id','grupo_materia_id','user_id','materia_id','grupo_id','ciclo_escolar_id','concepto_pago_id']);
    const limite = 40;
    let numero = 0;
    document.querySelectorAll('main#contenido select[name]').forEach(select => {
        if (!nombres.has(select.name) || select.disabled || select.multiple || select.closest('dialog')) return;
        const opciones = Array.from(select.options);
        const origen = select.form && select.name === 'grupo_materia_id' ? select.form.querySelector('[data-sa-grupo-origen]') : null;
        // Do not add search boxes to short catalogues, except people/inscriptions and dependent subjects.
        if (opciones.length < 12 && !['alumno_id','tutor_id','docente_id','inscripcion_id','user_id'].includes(select.name) && !origen) return;
        if (!select.id) select.id = 'sa-catalogo-' + (++numero);
        const campo = document.createElement('div'); campo.className = 'sa-select-search';
        const etiqueta = document.createElement('label'); etiqueta.htmlFor = 'sa-buscar-opcion-' + (++numero);
        const nombre = select.labels && select.labels.length ? select.labels[0].textContent.trim().replace(/\s*\*$/, '') : (select.getAttribute('aria-label') || 'registro');
        etiqueta.textContent = 'Buscar: ' + nombre;
        const buscar = document.createElement('input'); buscar.type = 'search'; buscar.id = etiqueta.htmlFor; buscar.autocomplete = 'off'; buscar.placeholder = 'Escribe nombre, clave o matrícula';
        buscar.setAttribute('aria-controls', select.id);
        const estado = document.createElement('small'); estado.id = buscar.id + '-estado'; estado.setAttribute('aria-live','polite');
        buscar.setAttribute('aria-describedby', estado.id);
        campo.append(etiqueta, buscar, estado); select.before(campo);
        const disponibles = opciones.map(o => ({opcion:o, texto:normalizar(o.textContent)}));
        const aplicar = () => {
            const previo = select.value;
            const palabras = normalizar(buscar.value).split(/\s+/).filter(Boolean);
            const grupo = origen ? origen.selectedOptions[0]?.dataset.grupo : null;
            const permitidas = disponibles.filter(x => x.opcion.value !== '' && !x.opcion.disabled && (!origen || (grupo && x.opcion.dataset.grupo === grupo)));
            const coincidencias = permitidas.filter(x => palabras.every(p => x.texto.includes(p)));
            const elegido = permitidas.find(x => x.opcion.value === previo);
            const visibles = coincidencias.slice(0, limite);
            if (elegido && !visibles.includes(elegido)) visibles.unshift(elegido);
            // Move original option nodes: preserve metadata, value, and accessible native select.
            const fragmento = document.createDocumentFragment();
            const vacia = opciones.find(o => o.value === '');
            if (vacia) fragmento.append(vacia);
            else if (!elegido) { const placeholder = document.createElement('option'); placeholder.value = ''; placeholder.textContent = 'Seleccionar'; fragmento.append(placeholder); }
            visibles.forEach(x => fragmento.append(x.opcion));
            select.replaceChildren(fragmento);
            if (elegido) select.value = previo;
            else { select.value = ''; if (!select.value && select.options.length && select.options[0].value !== '') select.selectedIndex = -1; }
            estado.textContent = origen && !grupo ? 'Selecciona primero un alumno.' : coincidencias.length === 0 ? 'Sin coincidencias. Modifica la búsqueda.' : coincidencias.length > limite ? 'Mostrando '+limite+' de '+coincidencias.length+' resultados. Escribe más para precisar.' : coincidencias.length+' resultado(s). Selecciona una opción.';
            if (elegido && !coincidencias.includes(elegido)) estado.textContent += ' Se conserva tu selección actual.';
        };
        buscar.addEventListener('input', () => aplicar());
        buscar.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === 'ArrowDown') { e.preventDefault(); select.focus(); } });
        if (origen) origen.addEventListener('change', () => { buscar.value = ''; aplicar(); });
        if (select.form) select.form.addEventListener('reset', () => setTimeout(() => { buscar.value=''; const inicial=opciones.find(o=>o.defaultSelected); if(inicial){select.append(inicial);select.value=inicial.value;} aplicar(); }, 0));
        aplicar();
    });
    document.querySelectorAll('form[data-sa-ciclo]').forEach(form => {
        const inicio=form.elements.fecha_inicio, fin=form.elements.fecha_fin, activo=form.elements.activo;
        if (!inicio || !fin || !activo) return;
        const validar = () => {
            const hoy=form.dataset.hoy, origInicio=form.dataset.inicioOriginal, origFin=form.dataset.finOriginal;
            inicio.setCustomValidity(inicio.value && inicio.value < hoy && inicio.value !== origInicio ? 'La fecha nueva no puede ser anterior a hoy.' : '');
            let error = '';
            if (fin.value && fin.value < hoy && fin.value !== origFin) error = 'La fecha nueva no puede ser anterior a hoy.';
            else if (fin.value && inicio.value && fin.value <= inicio.value) error = 'La fecha de fin debe ser posterior al inicio.';
            else if (fin.value && fin.value < hoy && activo.value === '1') error = 'Un ciclo vencido no puede quedar activo.';
            fin.setCustomValidity(error);
        };
        [inicio,fin,activo].forEach(c => { c.addEventListener('input',validar);c.addEventListener('change',validar); }); validar();
    });
})();
</script>
