// historico.js - Tabela paginada de movimentações de bolsas

let paginaAtual = 1;

function badgeOperacao(op) {
    if (op === 'Entrada')  return '<span class="badge badge-green"><span class="dot"></span>Entrada</span>';
    if (op === 'Saída')    return '<span class="badge badge-blue"><span class="dot"></span>Saída</span>';
    if (op === 'Descarte') return '<span class="badge badge-gray"><span class="dot"></span>Descarte</span>';
    return `<span class="badge badge-gray">${escHtml(op)}</span>`;
}

async function carregar(page) {
    const tbody = document.getElementById('historico-body');
    const info  = document.getElementById('pag-info');
    const prev  = document.getElementById('pag-prev');
    const next  = document.getElementById('pag-next');

    tbody.innerHTML = `<tr><td colspan="5" class="text-center small muted" style="padding:20px;">Carregando…</td></tr>`;

    const params = { action: 'historico', page };
    const tipo   = document.getElementById('f-tipo').value;
    const oper   = document.getElementById('f-operacao').value;
    if (tipo) params.tipo = tipo;
    if (oper) params.operacao = oper;

    try {
        const data = await api.get('bolsas', params);

        if (!data.rows || data.rows.length === 0) {
            tbody.innerHTML = `<tr><td colspan="5" class="text-center small muted" style="padding:20px;">Nenhuma movimentação encontrada.</td></tr>`;
            info.textContent = '';
            prev.disabled = next.disabled = true;
            return;
        }

        tbody.innerHTML = data.rows.map(r => `
            <tr>
                <td>${badgeOperacao(r.operacao)}</td>
                <td><span class="bt">${escHtml(r.tipo_sanguineo)}</span></td>
                <td class="num tnum">${fmtLitros(r.quantidade)}</td>
                <td class="num tnum small">${fmtDataBR(r.data_evento)}</td>
                <td class="small muted">${escHtml(r.responsavel ?? '-')}</td>
            </tr>`).join('');

        paginaAtual = data.page;
        const inicio = (data.page - 1) * data.limit + 1;
        const fim    = Math.min(data.page * data.limit, data.total);
        info.textContent = `Exibindo ${inicio}–${fim} de ${data.total} registros`;
        prev.disabled = data.page <= 1;
        next.disabled = data.page >= data.pages;

    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="5" class="text-center small" style="padding:20px; color:var(--brand);">Erro ao carregar histórico.</td></tr>`;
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
