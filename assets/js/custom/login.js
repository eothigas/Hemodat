// login.js - submit do login, toggle senha, Caps Lock e estados de carregamento

(function () {
    const form  = document.getElementById('login');
    const btn   = document.getElementById('logar');
    const erro  = document.getElementById('login-erro');
    const senha = document.getElementById('senha');
    const caps  = document.getElementById('caps-aviso');
    const box   = document.querySelector('.login-box');

    api.csrf(); // pré-carrega token

    // ── Mostrar/ocultar senha ────────────────────────────────
    document.querySelector('.pwd-toggle')?.addEventListener('click', function () {
        const show = senha.type === 'password';
        senha.type = show ? 'text' : 'password';
        this.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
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
        box.classList.remove('login-shake');
        void box.offsetWidth;
        box.classList.add('login-shake');
    }
    function limparErro() { erro.classList.add('d-none'); }
    form.addEventListener('input', limparErro);

    function carregando(on) {
        btn.disabled = on;
        btn.classList.toggle('is-loading', on);
        btn.querySelector('.spinner-border').classList.toggle('d-none', !on);
        btn.querySelector('.login-submit-label').textContent = on ? 'Entrando…' : 'Entrar';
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
                btn.querySelector('.login-submit-label').textContent = 'Tudo certo!';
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
