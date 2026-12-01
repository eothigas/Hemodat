// entrada.js - registro de entrada + resumo do estoque

async function carregarEstoque() {
    const wrap = document.getElementById('estoque-resumo');
    try {
        const raw   = await api.get('bolsas', { action: 'buscar_total' });
        const tipos = raw.tipos_sanguineos ?? [];
        const qtds  = raw.quantidades      ?? [];

        if (tipos.length === 0) {
            wrap.innerHTML = '<p class="text-muted small mb-0">Sem estoque disponível.</p>';
            return;
        }

        const max   = Math.max(...qtds.map(q => parseFloat(q) || 0), 1);
        const items = tipos.map((t, i) => {
            const q   = parseFloat(qtds[i]) || 0;
            const pct = Math.round((q / max) * 100);
            const cls = q <= 0 ? '' : q < 1 ? 'warn' : 'ok';
            return `<li>
                <span class="estoque-tipo">${escHtml(t)}</span>
                <div class="estoque-bar-wrap"><div class="estoque-bar ${cls}" style="width:${pct}%"></div></div>
                <span class="estoque-litros">${fmtLitros(q)}</span>
            </li>`;
        }).join('');

        wrap.innerHTML = `<ul class="estoque-list">${items}</ul>`;
    } catch {
        wrap.innerHTML = '<p class="text-muted small mb-0">Erro ao carregar estoque.</p>';
    }
}

initMovimentacao({ formId: 'entrada', action: 'entrada', onSuccess: carregarEstoque });
carregarEstoque();
