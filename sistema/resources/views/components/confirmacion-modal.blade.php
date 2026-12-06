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
<link rel="stylesheet" href="{{ asset('css/escolar/confirmacion-modal.css') }}">
<script src="{{ asset('js/escolar/confirmacion-modal.js') }}"></script>
