(() => {
    const usuario = document.currentScript.dataset.usuario;
    const raiz = document.documentElement;
    raiz.classList.add('sa-js');

    function configurarMenu() {
        const menu = document.getElementById('sa-menu-lateral');
        const boton = document.getElementById('sa-menu-toggle');
        boton.addEventListener('click', () => {
            const abierto = menu.classList.toggle('sa-menu-open');
            boton.setAttribute('aria-expanded', String(abierto));
        });
    }

    function configurarTexto() {
        const texto = document.getElementById('sa-texto');
        const clave = 'sa-texto-v1-' + usuario;
        const opciones = ['normal', 'grande', 'extra'];

        try {
            const guardado = localStorage.getItem(clave);
            if (opciones.includes(guardado)) {
                texto.value = guardado;
            }
        } catch (_) {
            // El navegador puede bloquear el almacenamiento local.
        }

        function aplicar() {
            raiz.dataset.saTexto = texto.value;
            try {
                localStorage.setItem(clave, texto.value);
            } catch (_) {
                // La preferencia sigue funcionando durante la visita.
            }
        }

        texto.addEventListener('change', aplicar);
        aplicar();
    }

    function configurarPortal(portal) {
        const enlaces = Array.from(portal.querySelectorAll('.sa-portal-nav a'));
        const paneles = Array.from(portal.querySelectorAll('.sa-portal-panel'));

        function mostrar(id) {
            if (!paneles.some(panel => panel.id === id)) {
                id = paneles[0].id;
            }
            paneles.forEach(panel => {
                panel.hidden = panel.id !== id;
            });
            enlaces.forEach(enlace => {
                if (enlace.hash === '#' + id) {
                    enlace.setAttribute('aria-current', 'true');
                } else {
                    enlace.removeAttribute('aria-current');
                }
            });
        }

        enlaces.forEach(enlace => {
            enlace.addEventListener('click', evento => {
                evento.preventDefault();
                mostrar(enlace.hash.slice(1));
                history.replaceState(null, '', enlace.hash);
            });
        });
        window.addEventListener('hashchange', () => mostrar(location.hash.slice(1)));
        mostrar(location.hash.slice(1));
    }

    configurarMenu();
    configurarTexto();
    document.querySelectorAll('[data-sa-portal]').forEach(configurarPortal);
})();
