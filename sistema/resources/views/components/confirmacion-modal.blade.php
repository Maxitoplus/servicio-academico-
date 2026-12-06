<dialog id="sa-confirmacion" class="sa-confirmacion" aria-labelledby="sa-confirmacion-titulo" aria-describedby="sa-confirmacion-texto">
    <div class="sa-confirmacion-panel">
        <header class="sa-confirmacion-header">
            <span class="sa-confirmacion-icono" aria-hidden="true">!</span>
            <h2 id="sa-confirmacion-titulo">Confirmar operación</h2>
            <button type="button" class="sa-confirmacion-cerrar" aria-label="Cerrar confirmación">×</button>
        </header>
        <p id="sa-confirmacion-texto"></p>
        <p id="sa-confirmacion-detalle" hidden></p>
        <div id="sa-confirmacion-estado" hidden>
            <label for="sa-nuevo-estado">Nuevo estado de la inscripción</label>
            <select id="sa-nuevo-estado">
                <option value="">Selecciona un estado</option>
                <option value="Baja">Baja</option>
                <option value="Finalizada">Finalizada</option>
            </select>
        </div>
        <footer class="sa-confirmacion-acciones">
            <button type="button" class="btn s" id="sa-confirmacion-cancelar" autofocus>Cancelar</button>
            <button type="button" class="btn p" id="sa-confirmacion-aceptar">Confirmar</button>
        </footer>
    </div>
</dialog>
<style>
.sa-confirmacion{position:fixed;inset:0;margin:auto;width:min(490px,calc(100% - 32px));max-height:calc(100vh - 32px);overflow:auto;padding:0;border:1px solid #AAB5C3;border-radius:14px;background:#F0F2F5;color:#253044;box-shadow:0 16px 60px #101b3050;box-sizing:border-box}.sa-confirmacion:not([open]){display:none}.sa-confirmacion::backdrop{background:#17243c80}.sa-confirmacion-panel{padding:24px}.sa-confirmacion-header{display:flex;align-items:center;gap:12px}.sa-confirmacion-header h2{flex:1;margin:0;font-size:20px}.sa-confirmacion-icono{width:40px;height:40px;display:grid;place-items:center;border-radius:50%;background:#F1E3C9;color:#805419;font-weight:700;font-size:23px}.sa-confirmacion-cerrar{width:44px;height:44px;border:0;border-radius:8px;background:#E3E7ED;color:#24324A;font-size:26px;cursor:pointer}.sa-confirmacion-panel p{margin:16px 0;overflow-wrap:anywhere}.sa-confirmacion-panel [hidden]{display:none!important}#sa-confirmacion-detalle{padding:12px;background:#E3E7ED;border-radius:8px;font-weight:600}#sa-confirmacion-estado label{display:block;font-weight:600;margin-bottom:6px}#sa-nuevo-estado{width:100%;min-height:44px;border:1px solid #AAB5C3;border-radius:8px;padding:8px 12px;background:#E7ECF2;color:#253044;font-size:16px}.sa-confirmacion-acciones{display:flex;justify-content:flex-end;gap:10px;flex-wrap:wrap;margin-top:22px}.sa-confirmacion button:disabled{opacity:.55;cursor:not-allowed}.sa-confirmacion :is(button,select):focus-visible{outline:3px solid #405D91;outline-offset:3px}
</style>
<script>
(() => {
    const dialog = document.getElementById('sa-confirmacion');
    const titulo = document.getElementById('sa-confirmacion-titulo');
    const texto = document.getElementById('sa-confirmacion-texto');
    const detalle = document.getElementById('sa-confirmacion-detalle');
    const estado = document.getElementById('sa-confirmacion-estado');
    const select = document.getElementById('sa-nuevo-estado');
    const aceptar = document.getElementById('sa-confirmacion-aceptar');
    const cancelar = document.getElementById('sa-confirmacion-cancelar');
    const permitidos = new WeakSet();
    let pendiente = null;
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
        if (permitidos.delete(form)) return;
        event.preventDefault();
        if (dialog.open) return;
        pendiente = {form, boton: event.submitter || document.activeElement};
        titulo.textContent = form.dataset.confirmTitle || 'Confirmar operación';
        texto.textContent = form.dataset.confirm;
        detalle.textContent = form.dataset.confirmDetail || '';
        detalle.hidden = !detalle.textContent;
        estado.hidden = form.dataset.confirmState !== 'true';
        select.value = '';
        aceptar.disabled = !estado.hidden;
        aceptar.textContent = estado.hidden ? 'Confirmar' : 'Confirmar cierre';
        dialog.showModal();
        cancelar.focus();
    });
    select.addEventListener('change', () => { aceptar.disabled = !estado.hidden && !select.value; });
    cancelar.addEventListener('click', () => dialog.close());
    dialog.querySelector('.sa-confirmacion-cerrar').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        if (pendiente) pendiente.boton?.focus();
        pendiente = null;
    });
    aceptar.addEventListener('click', () => {
        if (!pendiente || aceptar.disabled) return;
        const {form, boton} = pendiente;
        if (!estado.hidden) {
            if (!['Baja','Finalizada'].includes(select.value)) return;
            form.elements.namedItem('estatus').value = select.value;
        }
        pendiente = null;
        dialog.close();
        if (!form.reportValidity()) return;
        permitidos.add(form);
        try {
            if (boton && boton.form === form && boton.type === 'submit') form.requestSubmit(boton);
            else form.requestSubmit();
        } finally { permitidos.delete(form); }
    });
})();
</script>
