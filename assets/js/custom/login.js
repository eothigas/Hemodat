// login.js - submit do login, toggle senha, Caps Lock e estados de carregamento

(function () {
    const form  = document.getElementById('login');
    const btn   = document.getElementById('logar');
    const erro  = document.getElementById('login-erro');
    const senha = document.getElementById('senha');
    const caps  = document.getElementById('caps-aviso');
    const label = btn.querySelector('.login-submit-label');

    api.csrf(); // pré-carrega token

    // ── Mostrar/ocultar senha ────────────────────────────────
    const SVG_EYE     = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/></svg>';
    const SVG_EYE_OFF = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9.88 9.88a3 3 0 1 0 4.24 4.24"/><path d="M10.73 5.08A11 11 0 0 1 12 5c7 0 10 7 10 7a13 13 0 0 1-1.67 2.68"/><path d="M6.61 6.61A13 13 0 0 0 2 12s3 7 10 7a9 9 0 0 0 5.39-1.61"/><line x1="2" y1="2" x2="22" y2="22"/></svg>';

    document.querySelector('.pwd-toggle')?.addEventListener('click', function () {
        const show = senha.type === 'password';
        senha.type = show ? 'text' : 'password';
        this.innerHTML = show ? SVG_EYE_OFF : SVG_EYE;
        this.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
        senha.focus();
    });

    // ── Aviso de Caps Lock ───────────────────────────────────
    ['keydown', 'keyup'].forEach(ev => senha.addEventListener(ev, e => {
        if (typeof e.getModifierState === 'function') {
            caps.classList.toggle('d-none', !e.getModifierState('CapsLock'));
        }
    }));
    senha.addEventListener('blur', () => caps.classList.add('d-none'));

    // ── Erro inline ──────────────────────────────────────────
    function mostrarErro(msg) {
        erro.querySelector('span').textContent = msg;
        erro.classList.remove('d-none');
    }
    function limparErro() { erro.classList.add('d-none'); }
    form.addEventListener('input', limparErro);

    function carregando(on) {
        btn.disabled = on;
        label.textContent = on ? 'Entrando…' : 'Entrar';
    }

    // ── Submit ───────────────────────────────────────────────
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const email = form.email.value.trim();
        const pass  = form.senha.value;

        if (!email || !pass) {
            mostrarErro('Informe e-mail e senha.');
            (email ? form.senha : form.email).focus();
            return;
        }

        limparErro();
        carregando(true);
        try {
            const result = await api.post('auth', 'login', { email, senha: pass });
            if (result.status === 'success') {
                label.textContent = 'Tudo certo!';
                window.location.href = result.redirect;
                return;
            }
            mostrarErro(result.message || 'Não foi possível entrar.');
            form.senha.select();
        } catch (error) {
            mostrarErro('Erro de comunicação. Tente novamente.');
            console.error(error);
        }
        carregando(false);
    });
})();
