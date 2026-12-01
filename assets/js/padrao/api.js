/**
 * api.js - helpers compartilhados de comunicação com o backend.
 *   api.get(action, params?)          → JSON (GET)
 *   api.post(endpoint, data)          → JSON (POST com CSRF automático)
 *   escHtml(str)                      → string segura p/ innerHTML
 */
(function () {
    let csrfPromise = null;

    function csrf(force = false) {
        if (!csrfPromise || force) {
            csrfPromise = fetch(BASE_URL + '/includes/functions/csrf.php', { credentials: 'same-origin' })
                .then(r => r.json())
                .then(d => d.token || '')
                .catch(() => '');
        }
        return csrfPromise;
    }

    async function parse(res) {
        if (res.status === 401) {
            window.location.href = BASE_URL + '/login';
            throw new Error('Sessão expirada');
        }
        try {
            return await res.json();
        } catch {
            throw new Error('Resposta inválida do servidor');
        }
    }

    function url(endpoint, params) {
        const qs = new URLSearchParams(params || {}).toString();
        return BASE_URL + '/includes/actions/' + endpoint + '.php' + (qs ? '?' + qs : '');
    }

    async function get(endpoint, params) {
        const res = await fetch(url(endpoint, params), { credentials: 'same-origin' });
        return parse(res);
    }

    async function post(endpoint, action, data) {
        const body = data instanceof FormData ? data : new FormData();
        if (!(data instanceof FormData) && data) {
            Object.entries(data).forEach(([k, v]) => body.append(k, v));
        }
        body.set('csrf_token', await csrf());
        const res = await fetch(url(endpoint, { action }), {
            method: 'POST', body, credentials: 'same-origin',
        });
        const json = await parse(res);
        // Token rotacionado (ex.: após login) → renova e tenta de novo uma vez
        if (res.status === 403 && json && /Token/.test(json.message || '')) {
            body.set('csrf_token', await csrf(true));
            return parse(await fetch(url(endpoint, { action }), { method: 'POST', body, credentials: 'same-origin' }));
        }
        return json;
    }

    window.api = { get, post, csrf };

    window.escHtml = function (str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    };

    window.fmtLitros = function (v, casas = 2) {
        return (parseFloat(v) || 0).toLocaleString('pt-BR', { minimumFractionDigits: casas, maximumFractionDigits: casas }) + ' L';
    };

    window.fmtDataBR = function (val) {
        if (!val) return '-';
        const iso = String(val).slice(0, 10);
        const [y, m, d] = iso.split('-');
        return (y && m && d) ? `${d}/${m}/${y}` : '-';
    };
})();

// ── Chart.js segue o tema (ticks/grid legíveis no dark) ─────
(function () {
    function aplicar() {
        if (typeof Chart === 'undefined') return;
        const css = getComputedStyle(document.documentElement);
        Chart.defaults.color       = css.getPropertyValue('--hemo-text-3').trim() || '#64748B';
        Chart.defaults.borderColor = css.getPropertyValue('--hemo-border').trim() || '#E2E8F0';
        Object.values(Chart.instances || {}).forEach(c => {
            const g = c.options.scales?.y?.grid;
            if (g) g.color = Chart.defaults.borderColor;
            c.update('none');
        });
    }
    window.chartTheme = aplicar;
    document.addEventListener('hemodat:theme', aplicar);
})();
