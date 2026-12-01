// home.js - dashboard: stat cards + alertas + gráfico estoque

const DIAS_ALERTA = 7;

function linhaAlerta(esq, badge) {
    return `<div class="d-flex justify-content-between align-items-center py-2 alerta-linha">
        <span>${esq}</span>${badge}
    </div>`;
}

function blocoAlerta(cor, icone, titulo, linhas, extra = '') {
    return `<div class="mb-3">
        <div class="alerta-titulo" style="color:${cor};">
            <i class="bi ${icone}"></i> ${titulo} ${extra}
        </div>
        ${linhas}
    </div>`;
}

function diasAte(iso) {
    const d    = new Date(iso + 'T00:00:00');
    const hoje = new Date(); hoje.setHours(0, 0, 0, 0);
    return Math.round((d - hoje) / 86400000);
}

async function carregarDashboard() {
    const safe = p => p.catch(() => null);
    const [totalRaw, vencendo, vencidas, baixo] = await Promise.all([
        safe(api.get('bolsas', { action: 'buscar_total' })),
        safe(api.get('bolsas', { action: 'vencimento' })),
        safe(api.get('bolsas', { action: 'vencidas' })),
        safe(api.get('bolsas', { action: 'estoque_alerta' })),
    ]);

    const tipos = totalRaw?.tipos_sanguineos ?? [];
    const qtds  = (totalRaw?.quantidades ?? []).map(Number);
    const venc  = Array.isArray(vencendo) ? vencendo : [];
    const vcd   = Array.isArray(vencidas) ? vencidas : [];
    const bx    = Array.isArray(baixo)    ? baixo    : [];

    // ── Stat cards ───────────────────────────────────────────
    const totalLitros = qtds.reduce((a, q) => a + q, 0);
    const totalTipos  = qtds.filter(q => q > 0).length;
    const alertasN    = venc.length + vcd.length + bx.length;

    document.getElementById('stat-grid').innerHTML = `
        <div class="stat-card">
            <div class="stat-card-label"><span class="stat-icon stat-icon-red"><i class="bi bi-droplet-fill"></i></span>Estoque disponível</div>
            <div class="stat-card-value">${totalLitros.toLocaleString('pt-BR', { maximumFractionDigits: 1 })}<span class="stat-card-unit">L</span></div>
            <div class="stat-card-sub">Bolsas dentro da validade</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label"><span class="stat-icon stat-icon-green"><i class="bi bi-check-circle-fill"></i></span>Tipos disponíveis</div>
            <div class="stat-card-value">${totalTipos}<span class="stat-card-unit">/ 8</span></div>
            <div class="stat-card-sub">Tipos com estoque &gt; 0</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label"><span class="stat-icon stat-icon-amber"><i class="bi bi-exclamation-triangle-fill"></i></span>Alertas ativos</div>
            <div class="stat-card-value">${alertasN}</div>
            <div class="stat-card-sub">${alertasN === 0 ? 'Tudo dentro do normal' : 'Requerem atenção'}</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label"><span class="stat-icon stat-icon-blue"><i class="bi bi-calendar-event-fill"></i></span>Vencendo em breve</div>
            <div class="stat-card-value">${venc.length}</div>
            <div class="stat-card-sub">Tipos com bolsas vencendo em ${DIAS_ALERTA} dias</div>
        </div>`;

    // ── Alertas ──────────────────────────────────────────────
    let html = '';

    if (vcd.length) {
        const linhas = vcd.map(b => linhaAlerta(
            `<strong>${escHtml(b.tipo_sanguineo)}</strong> - ${fmtLitros(b.quantidade)}`,
            `<span class="badge bg-danger">Venceu ${fmtDataBR(b.data_validade)}</span>`
        )).join('');
        html += blocoAlerta('var(--hemo-red-fg)', 'bi-x-octagon-fill',
            `${vcd.length} tipo${vcd.length > 1 ? 's' : ''} com bolsas vencidas`, linhas,
            `<button type="button" id="btn-descartar" class="btn btn-sm btn-outline-danger ms-auto py-0">
                <i class="bi bi-trash3 me-1"></i>Descartar vencidas</button>`);
    }

    if (venc.length) {
        const linhas = venc.map(b => {
            const d = diasAte(b.data_validade);
            return linhaAlerta(
                `<strong>${escHtml(b.tipo_sanguineo)}</strong> - ${fmtLitros(b.quantidade)}`,
                `<span class="badge bg-warning text-dark">${d === 0 ? 'Vence hoje' : `Vence em ${d}d`}</span>`
            );
        }).join('');
        html += blocoAlerta('var(--hemo-warning-fg)', 'bi-exclamation-triangle-fill',
            `${venc.length} tipo${venc.length > 1 ? 's' : ''} vencendo em breve`, linhas);
    }

    if (bx.length) {
        const linhas = bx.map(b => linhaAlerta(
            `<strong>${escHtml(b.tipo)}</strong>`,
            `<span class="badge bg-danger-subtle text-danger-emphasis">${fmtLitros(b.atual)} / mín. ${fmtLitros(b.minimo)}</span>`
        )).join('');
        html += blocoAlerta('var(--hemo-red-fg)', 'bi-droplet-half',
            `Estoque abaixo do mínimo - ${bx.length} tipo${bx.length > 1 ? 's' : ''}`, linhas);
    }

    document.getElementById('alertas-container').innerHTML = html || `
        <div class="d-flex align-items-center gap-2 py-2" style="font-size:13px;color:var(--hemo-text-3);">
            <i class="bi bi-check-circle-fill" style="color:var(--hemo-success);"></i>
            Estoque dentro dos parâmetros normais.
        </div>`;

    document.getElementById('btn-descartar')?.addEventListener('click', descartarVencidas);

    desenharGrafico(tipos, qtds);
}

async function descartarVencidas(e) {
    const btn = e.currentTarget;
    // Confirmação em 2 cliques (sem dialog bloqueante)
    if (btn.dataset.confirm !== '1') {
        btn.dataset.confirm = '1';
        btn.innerHTML = '<i class="bi bi-exclamation-circle me-1"></i>Confirmar descarte?';
        setTimeout(() => {
            if (!btn.isConnected || btn.disabled) return;
            btn.dataset.confirm = '';
            btn.innerHTML = '<i class="bi bi-trash3 me-1"></i>Descartar vencidas';
        }, 4000);
        return;
    }
    btn.disabled = true;
    try {
        const r = await api.post('bolsas', 'descartar_vencidas', {});
        showToast(r.message, r.status === 'success' ? 'success' : 'error');
        if (r.status === 'success') setTimeout(() => window.location.reload(), 900);
        else btn.disabled = false;
    } catch {
        showToast('Erro de comunicação. Tente novamente.', 'error');
        btn.disabled = false;
    }
}

let chart = null;
function desenharGrafico(labels, values) {
    const canvas = document.getElementById('graficoEstoque');
    const vazio  = document.getElementById('grafico-vazio');
    if (!labels.length) {
        canvas.classList.add('d-none');
        vazio.classList.remove('d-none');
        return;
    }
    const run = () => {
        if (typeof Chart === 'undefined') return setTimeout(run, 50);
        chartTheme();
        chart?.destroy();
        chart = new Chart(canvas, {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Estoque (L)',
                    data: values,
                    backgroundColor: values.map(v => v < 1 ? 'rgba(245,158,11,.8)' : 'rgba(220,38,38,.8)'),
                    borderRadius: 6,
                    borderSkipped: false,
                }],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: ctx => ' ' + fmtLitros(ctx.parsed.y) } },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { font: { family: 'Inter', size: 12, weight: '600' } } },
                    y: { beginAtZero: true, grid: { color: Chart.defaults.borderColor },
                         ticks: { font: { family: 'Inter', size: 11 }, callback: v => v + ' L' } },
                },
            },
        });
    };
    run();
}

carregarDashboard();
