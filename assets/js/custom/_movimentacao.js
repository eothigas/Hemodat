// _movimentacao.js - comum a entrada/saída: blood chips + submit do form
// Uso: initMovimentacao({ formId, action, onSuccess })

function initMovimentacao({ formId, action, onSuccess }) {
    const form      = document.getElementById(formId);
    const chips     = form.querySelectorAll('.blood-chip');
    const tipoInput = document.getElementById('tipo-hidden');

    chips.forEach(chip => {
        chip.setAttribute('aria-pressed', 'false');
        chip.addEventListener('click', () => {
            chips.forEach(c => { c.classList.remove('selected'); c.setAttribute('aria-pressed', 'false'); });
            chip.classList.add('selected');
            chip.setAttribute('aria-pressed', 'true');
            tipoInput.value = chip.dataset.tipo;
        });
    });

    // Data de hoje como padrão nos campos marcados
    form.querySelectorAll('[data-default-hoje]').forEach(inp => {
        if (!inp.value) inp.value = new Date().toLocaleDateString('pt-BR');
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        if (!tipoInput.value) {
            showToast('Selecione o tipo sanguíneo.', 'error');
            return;
        }

        const btn = form.querySelector('button[type="submit"]');
        btn.disabled = true;
        try {
            const result = await api.post('bolsas', action, new FormData(form));
            if (result.status === 'success') {
                showToast(result.message, 'success');
                form.reset();
                chips.forEach(c => { c.classList.remove('selected'); c.setAttribute('aria-pressed', 'false'); });
                tipoInput.value = '';
                form.querySelectorAll('[data-default-hoje]').forEach(inp => {
                    inp.value = new Date().toLocaleDateString('pt-BR');
                });
                onSuccess?.();
            } else {
                showToast(result.message, 'error');
            }
        } catch (err) {
            showToast('Erro de comunicação. Tente novamente.', 'error');
            console.error(err);
        } finally {
            btn.disabled = false;
        }
    });
}
