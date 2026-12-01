// saida.js - registro de saída + últimas saídas

async function carregarUltimas() {
    const wrap = document.getElementById('ultimas-saidas');
    try {
        const data = await api.get('bolsas', { action: 'historico', operacao: 'saida', page: 1 });
        const rows = (data.rows ?? []).slice(0, 8);

        if (rows.length === 0) {
            wrap.innerHTML = '<p class="text-muted small mb-0">Nenhuma saída registrada.</p>';
            return;
        }

        wrap.innerHTML = '<ul class="estoque-list">' + rows.map(r => `<li>
                <span class="estoque-tipo">${escHtml(r.tipo_sanguineo)}</span>
                <span class="estoque-litros">${fmtLitros(r.quantidade)}</span>
                ${r.operacao === 'Descarte' ? '<span class="badge bg-secondary-subtle text-secondary-emphasis">descarte</span>' : ''}
                <span style="font-size:11.5px;color:var(--hemo-text-3);margin-left:auto;">${fmtDataBR(r.data_evento)}</span>
            </li>`).join('') + '</ul>';
    } catch {
        wrap.innerHTML = '<p class="text-muted small mb-0">Erro ao carregar saídas.</p>';
    }
}

initMovimentacao({ formId: 'saida', action: 'saida', onSuccess: carregarUltimas });
carregarUltimas();
