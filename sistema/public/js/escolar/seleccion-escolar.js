(() => {
    'use strict';

    const camposBuscables = new Set([
        'alumno_id', 'tutor_id', 'docente_id', 'inscripcion_id',
        'grupo_materia_id', 'user_id', 'materia_id', 'grupo_id',
        'ciclo_escolar_id', 'concepto_pago_id',
    ]);
    const camposPersonas = new Set([
        'alumno_id', 'tutor_id', 'docente_id', 'inscripcion_id', 'user_id',
    ]);
    const limiteResultados = 40;
    let consecutivo = 0;

    function normalizar(texto) {
        return String(texto || '')
            .normalize('NFD')
            .replace(/[\u0300-\u036f]/g, '')
            .toLowerCase()
            .trim();
    }

    function crearBuscador(selector) {
        if (!selector.id) {
            selector.id = 'sa-catalogo-' + (++consecutivo);
        }

        const contenedor = document.createElement('div');
        contenedor.className = 'sa-select-search';

        const etiqueta = document.createElement('label');
        etiqueta.htmlFor = 'sa-buscar-opcion-' + (++consecutivo);
        const nombre = selector.labels && selector.labels.length
            ? selector.labels[0].textContent.trim().replace(/\s*\*$/, '')
            : (selector.getAttribute('aria-label') || 'registro');
        etiqueta.textContent = 'Buscar: ' + nombre;

        const buscador = document.createElement('input');
        buscador.type = 'search';
        buscador.id = etiqueta.htmlFor;
        buscador.autocomplete = 'off';
        buscador.placeholder = 'Escribe nombre, clave o matrícula';
        buscador.setAttribute('aria-controls', selector.id);

        const estado = document.createElement('small');
        estado.id = buscador.id + '-estado';
        estado.setAttribute('aria-live', 'polite');
        buscador.setAttribute('aria-describedby', estado.id);

        contenedor.append(etiqueta, buscador, estado);
        selector.before(contenedor);

        return { buscador, estado };
    }

    function obtenerMensaje(origen, grupo, total) {
        if (origen && !grupo) {
            return 'Selecciona primero un alumno.';
        }
        if (total === 0) {
            return 'Sin coincidencias. Modifica la búsqueda.';
        }
        if (total > limiteResultados) {
            return `Mostrando ${limiteResultados} de ${total} resultados. Escribe más para precisar.`;
        }
        return `${total} resultado(s). Selecciona una opción.`;
    }

    function mostrarOpciones(selector, opcionesOriginales, visibles, elegido, valorAnterior) {
        // Se reutilizan las opciones originales para conservar sus atributos data-*.
        const fragmento = document.createDocumentFragment();
        const vacia = opcionesOriginales.find(opcion => opcion.value === '');

        if (vacia) {
            fragmento.append(vacia);
        } else if (!elegido) {
            const placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Seleccionar';
            fragmento.append(placeholder);
        }

        visibles.forEach(registro => fragmento.append(registro.opcion));
        selector.replaceChildren(fragmento);

        if (elegido) {
            selector.value = valorAnterior;
        } else {
            selector.value = '';
            if (!selector.value && selector.options.length && selector.options[0].value !== '') {
                selector.selectedIndex = -1;
            }
        }
    }

    function activarBusqueda(selector) {
        if (!camposBuscables.has(selector.name) || selector.disabled || selector.multiple || selector.closest('dialog')) {
            return;
        }

        const opciones = Array.from(selector.options);
        const origen = selector.form && selector.name === 'grupo_materia_id'
            ? selector.form.querySelector('[data-sa-grupo-origen]')
            : null;

        if (opciones.length < 12 && !camposPersonas.has(selector.name) && !origen) {
            return;
        }

        const { buscador, estado } = crearBuscador(selector);
        const disponibles = opciones.map(opcion => ({
            opcion,
            texto: normalizar(opcion.textContent),
        }));

        function aplicarFiltro() {
            const valorAnterior = selector.value;
            const palabras = normalizar(buscador.value).split(/\s+/).filter(Boolean);
            const grupo = origen ? origen.selectedOptions[0]?.dataset.grupo : null;

            const permitidas = disponibles.filter(({ opcion }) => {
                return opcion.value !== '' && !opcion.disabled
                    && (!origen || (grupo && opcion.dataset.grupo === grupo));
            });
            const coincidencias = permitidas.filter(registro =>
                palabras.every(palabra => registro.texto.includes(palabra))
            );
            const elegido = permitidas.find(registro => registro.opcion.value === valorAnterior);
            const visibles = coincidencias.slice(0, limiteResultados);

            if (elegido && !visibles.includes(elegido)) {
                visibles.unshift(elegido);
            }

            mostrarOpciones(selector, opciones, visibles, elegido, valorAnterior);
            estado.textContent = obtenerMensaje(origen, grupo, coincidencias.length);

            if (elegido && !coincidencias.includes(elegido)) {
                estado.textContent += ' Se conserva tu selección actual.';
            }
        }

        buscador.addEventListener('input', aplicarFiltro);
        buscador.addEventListener('keydown', evento => {
            if (evento.key === 'Enter' || evento.key === 'ArrowDown') {
                evento.preventDefault();
                selector.focus();
            }
        });

        if (origen) {
            origen.addEventListener('change', () => {
                buscador.value = '';
                aplicarFiltro();
            });
        }

        if (selector.form) {
            selector.form.addEventListener('reset', () => {
                setTimeout(() => {
                    buscador.value = '';
                    const inicial = opciones.find(opcion => opcion.defaultSelected);
                    if (inicial) {
                        selector.append(inicial);
                        selector.value = inicial.value;
                    }
                    aplicarFiltro();
                }, 0);
            });
        }

        aplicarFiltro();
    }

    document.querySelectorAll('main#contenido select[name]').forEach(activarBusqueda);
})();
