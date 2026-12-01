// admin.js - Painel de administração: usuários + estoque mínimo

// ── Usuários ──────────────────────────────────────────────────────────────────

async function carregarUsuarios() {
    const tbody = document.getElementById('usuarios-body');
    try {
        const users = await api.get('auth', { action: 'listar_usuarios' });

        if (!Array.isArray(users) || users.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">Nenhum usuário encontrado.</td></tr>';
            return;
        }

        tbody.innerHTML = users.map(u => {
            const isAdmin  = u.role === 'admin';
            const badge    = isAdmin
                ? '<span class="badge bg-danger-subtle text-danger-emphasis">Admin</span>'
                : '<span class="badge bg-secondary-subtle text-secondary-emphasis">Operador</span>';
            const acoes = u.voce
                ? '<span class="text-muted small">Você</span>'
                : `<button type="button" class="btn ${isAdmin ? 'btn-outline-secondary' : 'btn-outline-success'} btn-sm btn-role"
                           data-id="${u.id}" data-role="${isAdmin ? 'operador' : 'admin'}">
                       ${isAdmin ? 'Rebaixar' : 'Promover'}
                   </button>
                   <button type="button" class="btn btn-outline-danger btn-sm btn-remover ms-1"
                           data-id="${u.id}" data-nome="${escHtml(u.nome)}" title="Remover usuário" aria-label="Remover ${escHtml(u.nome)}">
                       <i class="bi bi-trash3"></i>
                   </button>`;

            return `<tr>
                <td><strong>${escHtml(u.nome)}</strong></td>
                <td class="text-muted small">${escHtml(u.email)}</td>
                <td>${badge}</td>
                <td class="text-end text-nowrap">${acoes}</td>
            </tr>`;
        }).join('');

    } catch (e) {
        tbody.innerHTML = '<tr><td colspan="4" class="text-danger text-center py-3">Erro ao carregar usuários.</td></tr>';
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
            remBtn.innerHTML = 'Confirmar?';
            setTimeout(() => {
                if (!remBtn.isConnected || remBtn.disabled) return;
                remBtn.dataset.confirm = '';
                remBtn.innerHTML = '<i class="bi bi-trash3"></i>';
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
            const id = 'min-' + r.tipo_sanguineo.replace('+', 'p').replace('-', 'n');
            return `<div class="col-6 col-md-3">
                <label class="form-label fw-semibold small mb-1" for="${id}">
                    <i class="bi bi-droplet-fill me-1" style="color:var(--hemo-red-fg);"></i>${escHtml(r.tipo_sanguineo)}
                </label>
                <div class="input-group input-group-sm">
                    <input type="number" step="0.01" min="0" id="${id}"
                           name="minimos[${escHtml(r.tipo_sanguineo)}]"
                           value="${(parseFloat(r.minimo_litros) || 0).toFixed(2)}"
                           class="form-control">
                    <span class="input-group-text">L</span>
                </div>
            </div>`;
        }).join('');

    } catch (e) {
        campos.innerHTML = '<div class="col-12 text-danger">Erro ao carregar configurações.</div>';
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

// ── Carga inicial ─────────────────────────────────────────────────────────────

carregarUsuarios();
carregarEstoqueMin();
