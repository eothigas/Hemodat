// admin.js - Painel de administração: usuários + estoque mínimo

// ── Usuários ──────────────────────────────────────────────────────────────────

async function carregarUsuarios() {
    const tbody = document.getElementById('usuarios-body');
    try {
        const users = await api.get('auth', { action: 'listar_usuarios' });

        if (!Array.isArray(users) || users.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center small muted" style="padding:24px;">Nenhum usuário encontrado.</td></tr>';
            return;
        }

        tbody.innerHTML = users.map(u => {
            const isAdmin = u.role === 'admin';
            const badge   = isAdmin
                ? '<span class="badge badge-brand">Admin</span>'
                : '<span class="badge badge-gray">Operador</span>';
            const acoes = u.voce
                ? '<span class="small muted">Você</span>'
                : `<button type="button" class="btn ${isAdmin ? 'btn-ghost' : 'btn-secondary'} btn-sm btn-role"
                           data-id="${Number(u.id)}" data-role="${isAdmin ? 'operador' : 'admin'}">
                       ${isAdmin ? 'Rebaixar' : 'Promover'}
                   </button>
                   <button type="button" class="btn btn-ghost btn-sm btn-remover"
                           data-id="${Number(u.id)}" title="Remover usuário" aria-label="Remover ${escHtml(u.nome)}">
                       Remover
                   </button>`;

            return `<tr>
                <td style="font-weight:600;">${escHtml(u.nome)}</td>
                <td class="small muted">${escHtml(u.email)}</td>
                <td>${badge}</td>
                <td style="text-align:right; white-space:nowrap;">${acoes}</td>
            </tr>`;
        }).join('');

    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-center small" style="padding:24px; color:var(--brand-700);">Erro ao carregar usuários.</td></tr>';
    }
}

document.getElementById('usuarios-body').addEventListener('click', async (e) => {
    const roleBtn = e.target.closest('.btn-role');
    const remBtn  = e.target.closest('.btn-remover');

    if (roleBtn) {
        roleBtn.disabled = true;
        await executar('alterar_role', { id: roleBtn.dataset.id, role: roleBtn.dataset.role });
        return;
    }

    if (remBtn) {
        // Confirmação em 2 cliques (sem dialog bloqueante)
        if (remBtn.dataset.confirm !== '1') {
            remBtn.dataset.confirm = '1';
            remBtn.textContent = 'Confirmar?';
            setTimeout(() => {
                if (!remBtn.isConnected || remBtn.disabled) return;
                remBtn.dataset.confirm = '';
                remBtn.textContent = 'Remover';
            }, 4000);
            return;
        }
        remBtn.disabled = true;
        await executar('remover_usuario', { id: remBtn.dataset.id });
    }
});

async function executar(action, data) {
    try {
        const r = await api.post('auth', action, data);
        showToast(r.message, r.status === 'success' ? 'success' : 'error');
    } catch {
        showToast('Erro de comunicação. Tente novamente.', 'error');
    }
    carregarUsuarios();
}

document.getElementById('form-novo-usuario').addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.target;
    const btn  = form.querySelector('button[type="submit"]');
    btn.disabled = true;
    try {
        const r = await api.post('auth', 'cadastro', new FormData(form));
        showToast(r.message, r.status === 'success' ? 'success' : 'error');
        if (r.status === 'success') {
            form.reset();
            carregarUsuarios();
        }
    } catch {
        showToast('Erro de comunicação. Tente novamente.', 'error');
    } finally {
        btn.disabled = false;
    }
});

// ── Estoque Mínimo ────────────────────────────────────────────────────────────

async function carregarEstoqueMin() {
    const campos = document.getElementById('estoque-min-campos');
    try {
        const rows = await api.get('bolsas', { action: 'estoque_min_get' });

        campos.innerHTML = rows.map(r => {
            const tipo = escHtml(r.tipo_sanguineo);
            return `<label class="field">
                <span class="field-lbl"><span class="bt" style="margin-right:6px;">${tipo}</span></span>
                <span class="input-wrap">
                    <input type="number" step="0.01" min="0"
                           name="minimos[${tipo}]"
                           value="${(parseFloat(r.minimo_litros) || 0).toFixed(2)}"
                           aria-label="Estoque mínimo ${tipo} em litros">
                    <span class="input-ic right" style="pointer-events:none;">L</span>
                </span>
            </label>`;
        }).join('');

    } catch (e) {
        campos.innerHTML = '<div class="small" style="color:var(--brand-700);">Erro ao carregar configurações.</div>';
    }
}

document.getElementById('form-estoque-min').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = e.target.querySelector('button[type="submit"]');
    btn.disabled = true;
    try {
        const r = await api.post('auth', 'salvar_estoque_min', new FormData(e.target));
        showToast(r.message, r.status === 'success' ? 'success' : 'error');
    } catch {
        showToast('Erro ao salvar configurações.', 'error');
    } finally {
        btn.disabled = false;
    }
});

// ── Tabs ──────────────────────────────────────────────────────────────────────

document.querySelectorAll('#admin-tabs .tab').forEach(tab => {
    tab.addEventListener('click', () => {
        document.querySelectorAll('#admin-tabs .tab').forEach(t => {
            t.classList.remove('active');
            t.setAttribute('aria-selected', 'false');
        });
        tab.classList.add('active');
        tab.setAttribute('aria-selected', 'true');
        document.querySelectorAll('[data-panel]').forEach(p => p.classList.add('d-none'));
        document.getElementById('tab-' + tab.dataset.tab).classList.remove('d-none');
    });
});

// ── Carga inicial ─────────────────────────────────────────────────────────────

carregarUsuarios();
carregarEstoqueMin();
