(() => {
    'use strict';

    function configurarValidacion(formulario) {
        const inicio = formulario.elements.fecha_inicio;
        const fin = formulario.elements.fecha_fin;
        const activo = formulario.elements.activo;

        if (!inicio || !fin || !activo) {
            return;
        }

        function validarFechas() {
            const hoy = formulario.dataset.hoy;
            const inicioOriginal = formulario.dataset.inicioOriginal;
            const finOriginal = formulario.dataset.finOriginal;
            const inicioPasado = inicio.value && inicio.value < hoy && inicio.value !== inicioOriginal;

            inicio.setCustomValidity(inicioPasado ? 'La fecha nueva no puede ser anterior a hoy.' : '');

            let error = '';
            if (fin.value && fin.value < hoy && fin.value !== finOriginal) {
                error = 'La fecha nueva no puede ser anterior a hoy.';
            } else if (fin.value && inicio.value && fin.value <= inicio.value) {
                error = 'La fecha de fin debe ser posterior al inicio.';
            } else if (fin.value && fin.value < hoy && activo.value === '1') {
                error = 'Un ciclo vencido no puede quedar activo.';
            }
            fin.setCustomValidity(error);
        }

        [inicio, fin, activo].forEach(campo => {
            campo.addEventListener('input', validarFechas);
            campo.addEventListener('change', validarFechas);
        });
        validarFechas();
    }

    document.querySelectorAll('form[data-sa-ciclo]').forEach(configurarValidacion);
})();
