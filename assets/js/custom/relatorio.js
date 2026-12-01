// relatorio.js - Gráfico de barras com filtros + exportação PDF

let chart = null;
const canvas   = document.getElementById('graficoBar');
const semDados = document.getElementById('sem-dados');

function filtros() {
    return {
        tipo:    document.getElementById('filtro-tipo').value,
        dataIni: document.getElementById('filtro-ini').value,
        dataFim: document.getElementById('filtro-fim').value,
    };
}

async function carregarGrafico() {
    const f = filtros();
    if (f.dataIni && f.dataFim && f.dataIni > f.dataFim) {
        showToast('Data inicial maior que a final.', 'error');
        return;
    }

    const params = { action: 'buscar_total' };
    if (f.tipo)    params.tipo     = f.tipo;
    if (f.dataIni) params.data_ini = f.dataIni;
    if (f.dataFim) params.data_fim = f.dataFim;

    try {
        const data  = await api.get('bolsas', params);
        const tipos = data.tipos_sanguineos ?? [];
        const qtds  = (data.quantidades ?? []).map(Number);

        if (tipos.length === 0) {
            canvas.classList.add('d-none');
            semDados.classList.remove('d-none');
            chart?.destroy(); chart = null;
            return;
        }

        canvas.classList.remove('d-none');
        semDados.classList.add('d-none');
        const cores = qtds.map(v => v < 1 ? 'rgba(245,158,11,.8)' : 'rgba(220,38,38,.8)');

        if (chart) {
            chart.data.labels = tipos;
            chart.data.datasets[0].data = qtds;
            chart.data.datasets[0].backgroundColor = cores;
            chart.update();
            return;
        }

        chartTheme();
        chart = new Chart(canvas.getContext('2d'), {
            type: 'bar',
            data: {
                labels: tipos,
                datasets: [{ label: 'Estoque (litros)', data: qtds, backgroundColor: cores, borderRadius: 6, borderSkipped: false }],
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
    } catch (err) {
        showToast('Erro ao carregar dados do relatório.', 'error');
        console.error(err);
    }
}

['filtro-tipo', 'filtro-ini', 'filtro-fim'].forEach(id =>
    document.getElementById(id).addEventListener('change', carregarGrafico));

document.getElementById('limpar-filtros').addEventListener('click', () => {
    document.getElementById('filtro-tipo').value = '';
    document.getElementById('filtro-ini').value  = '';
    document.getElementById('filtro-fim').value  = '';
    carregarGrafico();
});

// ── Exportação PDF (layout em relatorio_pdf.js) ──────────────
document.getElementById('export').addEventListener('click', async (e) => {
    const btn = e.currentTarget;
    if (!window.jspdf || !window.jspdf.jsPDF.API.autoTable || typeof gerarRelatorioPDF !== 'function') {
        showToast('Gerador de PDF ainda carregando. Tente novamente.', 'error');
        return;
    }
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm"></span>';
    try {
        await gerarRelatorioPDF(filtros());
        showToast('Relatório gerado.', 'success');
    } catch (err) {
        console.error(err);
        showToast('Erro ao gerar o PDF.', 'error');
    } finally {
        btn.disabled = false;
        btn.innerHTML = orig;
    }
});

// ── Carga inicial (aguarda Chart.js com defer) ───────────────
(function waitAndLoad() {
    if (typeof Chart !== 'undefined') { carregarGrafico(); return; }
    setTimeout(waitAndLoad, 60);
})();
