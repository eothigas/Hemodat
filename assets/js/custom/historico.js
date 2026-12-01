// historico.js - Tabela paginada de movimentações de bolsas

let paginaAtual = 1;

const BADGES = {
    'Entrada':  '<span class="badge badge-op badge-op--entrada"><i class="bi bi-arrow-down"></i> Entrada</span>',
    'Saída':    '<span class="badge badge-op badge-op--saida"><i class="bi bi-arrow-up"></i> Saída</span>',
    'Descarte': '<span class="badge badge-op badge-op--descarte"><i class="bi bi-trash3"></i> Descarte</span>',
};

async function carregar(page) {
    const tbody = document.getElementById('historico-body');
    const info  = document.getElementById('pag-info');
    const prev  = document.getElementById('pag-prev');
    const next  = document.getElementById('pag-next');

    tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">
        <div class="spinner-border spinner-border-sm text-danger me-2" role="status"></div>Carregando…</td></tr>`;

    const params = { action: 'historico', page };
    const tipo   = document.getElementById('f-tipo').value;
    const oper   = document.getElementById('f-operacao').value;
    if (tipo) params.tipo = tipo;
    if (oper) params.operacao = oper;

    try {
        const data = await api.get('bolsas', params);

        if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center text-muted py-4">
                <i class="bi bi-inbox fs-3 d-block mb-2"></i>Nenhuma movimentação encontrada.</td></tr>`;
            info.textContent = '';
            prev.disabled = next.disabled = true;
            return;
        }

        tbody.innerHTML = data.rows.map(r => `
            <tr>
                <td>${BADGES[r.operacao] ?? escHtml(r.operacao)}</td>
                <td><strong>${escHtml(r.tipo_sanguineo)}</strong></td>
                <td>${fmtLitros(r.quantidade)}</td>
                <td>${fmtDataBR(r.data_evento)}</td>
                <td class="text-muted small">${escHtml(r.responsavel ?? '-')}</td>
            </tr>`).join('');

        paginaAtual = data.page;
        const inicio = (data.page - 1) * data.limit + 1;
        const fim    = Math.min(data.page * data.limit, data.total);
        info.textContent = `Exibindo ${inicio}–${fim} de ${data.total} registros`;
        prev.disabled = data.page <= 1;
        next.disabled = data.page >= data.pages;

    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="5" class="text-center text-danger py-4">
            <i class="bi bi-exclamation-triangle me-1"></i>Erro ao carregar histórico.</td></tr>`;
        console.error(e);
    }
}

document.getElementById('f-tipo').addEventListener('change',     () => carregar(1));
document.getElementById('f-operacao').addEventListener('change', () => carregar(1));
document.getElementById('limpar-filtros').addEventListener('click', () => {
    document.getElementById('f-tipo').value     = '';
    document.getElementById('f-operacao').value = '';
    carregar(1);
});
document.getElementById('pag-prev').addEventListener('click', () => { if (paginaAtual > 1) carregar(paginaAtual - 1); });
document.getElementById('pag-next').addEventListener('click', () => carregar(paginaAtual + 1));

carregar(1);
