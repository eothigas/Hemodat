/**
 * app.js - comportamento do layout autenticado: logout + menu mobile.
 */
(function () {
    // ── Logout ───────────────────────────────────────────────
    document.getElementById('logout')?.addEventListener('click', function (event) {
        event.preventDefault();
        fetch(BASE_URL + '/includes/actions/auth.php?action=logout', { credentials: 'same-origin' })
            .finally(() => { window.location.href = BASE_URL + '/login'; });
    });

    // ── Menu mobile ──────────────────────────────────────────
    const btn      = document.getElementById('btn-menu');
    const backdrop = document.getElementById('sidebar-backdrop');
    const sidebar  = document.getElementById('app-sidebar');

    function toggle(open) {
        sidebar?.classList.toggle('open', open);
        document.body.classList.toggle('sidebar-open', open);
        btn?.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    btn?.addEventListener('click', () => toggle(!sidebar.classList.contains('open')));
    backdrop?.addEventListener('click', () => toggle(false));
    document.addEventListener('keydown', e => { if (e.key === 'Escape') toggle(false); });
})();

// Voltar (bfcache) após logout não deve exibir página protegida em cache
window.addEventListener('pageshow', e => { if (e.persisted) window.location.reload(); });
