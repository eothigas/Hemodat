// relatorio.js - Gráfico de estoque por tipo com filtros + exportação PDF

const graficoEl = document.getElementById('grafico-relatorio');
const semDados  = document.getElementById('sem-dados');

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
            graficoEl.classList.add('d-none');
            semDados.classList.remove('d-none');
            return;
        }

        graficoEl.classList.remove('d-none');
        semDados.classList.add('d-none');
        graficoEl.innerHTML = HemoCharts.hbar(
            tipos.map((t, i) => ({ label: escHtml(t), value: qtds[i] || 0 })),
            { height: 320 }
        );
    } catch (err) {
        showToast('Erro ao carregar dados do relatório.', 'error');
        console.error(err);
    }
}

// ── Filtros ──────────────────────────────────────────────────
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
    if (!window.jspdf || !window.jspdf.jsPDF.API.autoTable || typeof Chart === 'undefined'
        || typeof gerarRelatorioPDF !== 'function') {
        showToast('Gerador de PDF ainda carregando. Tente novamente.', 'error');
        return;
    }
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.textContent = 'Gerando…';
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

// ── Carga inicial ─────────────────────────────────────────────
carregarGrafico();
