<script>
(() => {
    const root = document.documentElement;
    root.classList.add('sa-js');
    const menu = document.getElementById('sa-menu-lateral');
    const toggle = document.getElementById('sa-menu-toggle');
    toggle.addEventListener('click', () => {
        const open = menu.classList.toggle('sa-menu-open');
        toggle.setAttribute('aria-expanded', String(open));
    });
    const texto = document.getElementById('sa-texto');
    const key = 'sa-texto-v1-' + {{ (int) auth()->id() }};
    const valid = ['normal','grande','extra'];
    try { const saved = localStorage.getItem(key); if (valid.includes(saved)) texto.value = saved; } catch (_) {}
    function aplicar() { root.dataset.saTexto = texto.value; try { localStorage.setItem(key,texto.value); } catch (_) {} }
    texto.addEventListener('change', aplicar); aplicar();
    document.querySelectorAll('[data-sa-portal]').forEach(portal => {
        const links = Array.from(portal.querySelectorAll('.sa-portal-nav a'));
        const panels = Array.from(portal.querySelectorAll('.sa-portal-panel'));
        function mostrar(id) {
            if (!panels.some(p => p.id === id)) id = panels[0].id;
            panels.forEach(p => { p.hidden = p.id !== id; });
            links.forEach(a => { if (a.hash === '#' + id) a.setAttribute('aria-current','true'); else a.removeAttribute('aria-current'); });
        }
        links.forEach(a => a.addEventListener('click', event => { event.preventDefault(); mostrar(a.hash.slice(1)); history.replaceState(null,'',a.hash); }));
        window.addEventListener('hashchange', () => mostrar(location.hash.slice(1)));
        mostrar(location.hash.slice(1));
    });
})();
</script>
