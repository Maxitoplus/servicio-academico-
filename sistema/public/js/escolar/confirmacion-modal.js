(() => {
    const dialogo = document.getElementById('sa-confirmacion');
    const titulo = document.getElementById('sa-confirmacion-titulo');
    const texto = document.getElementById('sa-confirmacion-texto');
    const detalle = document.getElementById('sa-confirmacion-detalle');
    const estado = document.getElementById('sa-confirmacion-estado');
    const selector = document.getElementById('sa-nuevo-estado');
    const aceptar = document.getElementById('sa-confirmacion-aceptar');
    const cancelar = document.getElementById('sa-confirmacion-cancelar');
    const permitidos = new WeakSet();
    let pendiente = null;

    function abrirConfirmacion(evento) {
        const formulario = evento.target;
        if (!(formulario instanceof HTMLFormElement) || !formulario.hasAttribute('data-confirm')) {
            return;
        }
        if (permitidos.delete(formulario)) {
            return;
        }

        evento.preventDefault();
        if (dialogo.open) {
            return;
        }

        pendiente = { formulario, boton: evento.submitter || document.activeElement };
        titulo.textContent = formulario.dataset.confirmTitle || 'Confirmar operación';
        texto.textContent = formulario.dataset.confirm;
        detalle.textContent = formulario.dataset.confirmDetail || '';
        detalle.hidden = !detalle.textContent;
        estado.hidden = formulario.dataset.confirmState !== 'true';
        selector.value = '';
        aceptar.disabled = !estado.hidden;
        aceptar.textContent = estado.hidden ? 'Confirmar' : 'Confirmar cierre';
        dialogo.showModal();
        cancelar.focus();
    }

    function confirmarOperacion() {
        if (!pendiente || aceptar.disabled) {
            return;
        }
        const { formulario, boton } = pendiente;

        if (!estado.hidden) {
            if (!['Baja', 'Finalizada'].includes(selector.value)) {
                return;
            }
            formulario.elements.namedItem('estatus').value = selector.value;
        }

        pendiente = null;
        dialogo.close();
        if (!formulario.reportValidity()) {
            return;
        }

        // Autoriza solamente este reenvío para evitar abrir el modal otra vez.
        permitidos.add(formulario);
        try {
            if (boton && boton.form === formulario && boton.type === 'submit') {
                formulario.requestSubmit(boton);
            } else {
                formulario.requestSubmit();
            }
        } finally {
            permitidos.delete(formulario);
        }
    }

    document.addEventListener('submit', abrirConfirmacion);
    selector.addEventListener('change', () => {
        aceptar.disabled = !estado.hidden && !selector.value;
    });
    cancelar.addEventListener('click', () => dialogo.close());
    dialogo.querySelector('.sa-confirmacion-cerrar').addEventListener('click', () => dialogo.close());
    dialogo.addEventListener('close', () => {
        if (pendiente) {
            pendiente.boton?.focus();
        }
        pendiente = null;
    });
    aceptar.addEventListener('click', confirmarOperacion);
})();
