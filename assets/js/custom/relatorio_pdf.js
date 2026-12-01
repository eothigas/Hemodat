/**
 * relatorio_pdf.js - Relatório de estoque em PDF com a identidade visual HEMODAT.
 * Depende de: jsPDF 2.5.1, jspdf-autotable 3.8.2, Chart.js 4 e api.js.
 * Uso: gerarRelatorioPDF({ tipo, dataIni, dataFim })
 */
(function () {

    // ── Identidade visual (tokens do padrao.css) ─────────────
    const C = {
        navy:   [15, 23, 42],
        navy2:  [30, 41, 59],
        red:    [220, 38, 38],
        red50:  [254, 242, 242],
        blue:   [37, 99, 235],
        green:  [22, 163, 74],
        green50:[240, 253, 244],
        amber:  [180, 83, 9],
        amber50:[255, 251, 235],
        slate:  [71, 85, 105],
        slate3: [100, 116, 139],
        border: [226, 232, 240],
        bg:     [248, 250, 252],
        white:  [255, 255, 255],
    };
    const PAGE_W = 210, PAGE_H = 297, M = 14;          // A4 retrato, margem 14 mm
    const CONTENT_W = PAGE_W - M * 2;

    const nf  = (v, c = 2) => (Number(v) || 0).toLocaleString('pt-BR', { minimumFractionDigits: c, maximumFractionDigits: c });
    const L   = v => nf(v) + ' L';
    const br  = iso => iso ? String(iso).slice(0, 10).split('-').reverse().join('/') : '-';

    // ── Logo do sistema → PNG (marca do SVG + texto na fonte da marca) ──
    async function logoPNG(variant /* 'white' | 'dark' */) {
        const svgTxt = await fetch(BASE_URL + '/imagens/logo/logo.svg').then(r => r.text());
        const textColor = variant === 'white' ? '#FFFFFF' : '#0F172A';

        // Marca: SVG sem o <text> (só retângulos, não depende de fonte)
        const markOnly = svgTxt.replace(/<\?xml[^>]*>/, '').replace(/<text[\s\S]*?<\/text>/, '');
        const img = new Image();
        img.src = 'data:image/svg+xml;charset=utf-8,' + encodeURIComponent(markOnly);
        await img.decode();

        // viewBox 0 0 220 56 → render em alta resolução
        const S = 8, W = 220, H = 56;
        const cv = document.createElement('canvas');
        cv.width = W * S; cv.height = H * S;
        const ctx = cv.getContext('2d');
        ctx.drawImage(img, 0, 0, W * S, H * S);

        // Texto "HEMODAT" igual ao SVG: x=44 y=38, 30px, 800, letter-spacing -0.75
        try { await document.fonts.load(`800 ${30 * S}px "Plus Jakarta Sans"`); } catch {}
        ctx.fillStyle = textColor;
        ctx.font = `800 ${30 * S}px "Plus Jakarta Sans", Inter, system-ui, sans-serif`;
        if ('letterSpacing' in ctx) ctx.letterSpacing = `${-0.75 * S}px`;
        ctx.textBaseline = 'alphabetic';
        ctx.fillText('HEMODAT', 44 * S, 38 * S);

        // Recorta à largura real do texto
        const textW = ctx.measureText('HEMODAT').width;
        const realW = Math.min(W * S, Math.ceil(44 * S + textW + 4 * S));
        const out = document.createElement('canvas');
        out.width = realW; out.height = H * S;
        out.getContext('2d').drawImage(cv, 0, 0);
        return { data: out.toDataURL('image/png'), ratio: realW / (H * S) };
    }

    // ── Gráfico sempre no tema claro (independe do dark mode) ──
    async function graficoPNG(estoque) {
        const cv = document.createElement('canvas');
        cv.width = 800; cv.height = 270;   // tamanho lógico (fontes em px reais)
        cv.style.cssText = 'position:fixed;left:-99999px;top:0;width:800px;height:270px';
        document.body.appendChild(cv);

        const chart = new Chart(cv, {
            type: 'bar',
            data: {
                labels: estoque.map(e => e.tipo),
                datasets: [
                    {
                        label: 'Disponível (L)',
                        data: estoque.map(e => e.litros),
                        backgroundColor: estoque.map(e =>
                            e.status === 'ok' ? 'rgba(220,38,38,.88)' :
                            e.status === 'baixo' ? 'rgba(245,158,11,.9)' : 'rgba(148,163,184,.5)'),
                        borderRadius: 6, borderSkipped: false, barPercentage: .7, categoryPercentage: .7,
                    },
                    {
                        label: 'Mínimo (L)',
                        data: estoque.map(e => e.minimo),
                        backgroundColor: 'rgba(15,23,42,.14)',
                        borderColor: 'rgba(15,23,42,.45)', borderWidth: 1.5,
                        borderRadius: 6, borderSkipped: false, barPercentage: .7, categoryPercentage: .7,
                    },
                ],
            },
            options: {
                responsive: false, animation: false, devicePixelRatio: 3,
                plugins: {
                    legend: {
                        position: 'top', align: 'end',
                        labels: { color: '#475569', boxWidth: 12, boxHeight: 12, useBorderRadius: true, borderRadius: 3,
                                  font: { family: 'Inter', size: 12, weight: '600' } },
                    },
                },
                scales: {
                    x: { grid: { display: false }, border: { color: '#E2E8F0' },
                         ticks: { color: '#0F172A', font: { family: 'Inter', size: 13, weight: '700' } } },
                    y: { beginAtZero: true, grid: { color: '#EEF2F6' }, border: { display: false },
                         ticks: { color: '#64748B', font: { family: 'Inter', size: 11 }, callback: v => v + ' L' } },
                },
            },
        });
        const data = cv.toDataURL('image/png');
        chart.destroy();
        cv.remove();
        return data;
    }

    // ── Blocos de layout ─────────────────────────────────────
    function secao(doc, y, titulo, sub) {
        doc.setFillColor(...C.red);
        doc.roundedRect(M, y - 4.2, 1.4, 5.6, .7, .7, 'F');
        doc.setFont('helvetica', 'bold'); doc.setFontSize(11.5); doc.setTextColor(...C.navy);
        doc.text(titulo, M + 4, y);
        if (sub) {
            doc.setFont('helvetica', 'normal'); doc.setFontSize(8); doc.setTextColor(...C.slate3);
            doc.text(sub, PAGE_W - M, y, { align: 'right' });
        }
        return y + 5;
    }

    function kpi(doc, x, y, w, h, label, valor, unidade, cor, nota) {
        doc.setFillColor(...C.white); doc.setDrawColor(...C.border); doc.setLineWidth(.3);
        doc.roundedRect(x, y, w, h, 2.5, 2.5, 'FD');
        doc.setFillColor(...cor);
        doc.roundedRect(x, y + 4, 1.2, h - 8, .6, .6, 'F');

        doc.setFont('helvetica', 'bold'); doc.setFontSize(6.8); doc.setTextColor(...C.slate3);
        doc.text(label.toUpperCase(), x + 5, y + 7);

        doc.setFontSize(17); doc.setTextColor(...C.navy);
        doc.text(valor, x + 5, y + 16.5);
        if (unidade) {
            const vw = doc.getTextWidth(valor);
            doc.setFontSize(9); doc.setFont('helvetica', 'normal'); doc.setTextColor(...C.slate3);
            doc.text(unidade, x + 5 + vw + 1.2, y + 16.5);
        }
        if (nota) {
            doc.setFont('helvetica', 'normal'); doc.setFontSize(7); doc.setTextColor(...C.slate3);
            doc.text(nota, x + 5, y + h - 3.6);
        }
    }

    function cabecalho(doc, logo, dados) {
        // Faixa navy + acento vermelho (como o painel do login)
        doc.setFillColor(...C.navy);
        doc.rect(0, 0, PAGE_W, 30, 'F');
        doc.setFillColor(...C.navy2);
        doc.circle(PAGE_W - 18, -8, 34, 'F');
        doc.setFillColor(...C.red);
        doc.rect(0, 30, PAGE_W, 1.4, 'F');

        const h = 10;
        doc.addImage(logo.data, 'PNG', M, 10, h * logo.ratio, h);

        doc.setFont('helvetica', 'bold'); doc.setFontSize(7.5); doc.setTextColor(248, 113, 113);
        doc.text('RELATÓRIO DE ESTOQUE', PAGE_W - M, 13.5, { align: 'right' });
        doc.setFont('helvetica', 'normal'); doc.setFontSize(8.5); doc.setTextColor(203, 213, 225);
        const dt = new Date(dados.gerado_em.replace(' ', 'T'));
        doc.text(dt.toLocaleDateString('pt-BR', { day: '2-digit', month: 'long', year: 'numeric' }), PAGE_W - M, 19, { align: 'right' });
    }

    function cabecalhoContinuacao(doc, logoDark) {
        const h = 6;
        doc.addImage(logoDark.data, 'PNG', M, 8, h * logoDark.ratio, h);
        doc.setFont('helvetica', 'normal'); doc.setFontSize(7.5); doc.setTextColor(...C.slate3);
        doc.text('Relatório de Estoque (continuação)', PAGE_W - M, 12.5, { align: 'right' });
        doc.setDrawColor(...C.border); doc.setLineWidth(.3);
        doc.line(M, 17, PAGE_W - M, 17);
    }

    function rodapes(doc, dados) {
        const total = doc.getNumberOfPages();
        const quando = new Date(dados.gerado_em.replace(' ', 'T')).toLocaleString('pt-BR', { dateStyle: 'short', timeStyle: 'short' });
        for (let i = 1; i <= total; i++) {
            doc.setPage(i);
            doc.setDrawColor(...C.border); doc.setLineWidth(.3);
            doc.line(M, PAGE_H - 14, PAGE_W - M, PAGE_H - 14);
            doc.setFont('helvetica', 'bold'); doc.setFontSize(7.5); doc.setTextColor(...C.red);
            doc.text('HEMODAT', M, PAGE_H - 9);
            doc.setFont('helvetica', 'normal'); doc.setTextColor(...C.slate3);
            doc.text('Gestão de estoque de sangue', M + doc.getTextWidth('HEMODAT ') + 1, PAGE_H - 9);
            doc.text(`Gerado em ${quando}${dados.usuario ? ' por ' + dados.usuario : ''}`, PAGE_W / 2, PAGE_H - 9, { align: 'center' });
            doc.text(`Página ${i} de ${total}`, PAGE_W - M, PAGE_H - 9, { align: 'right' });
        }
    }

    // Estilo padrão das tabelas
    function tabela(doc, logoDark, opts) {
        doc.autoTable(Object.assign({
            margin: { left: M, right: M, top: 22, bottom: 20 },
            theme: 'plain',
            styles: { font: 'helvetica', fontSize: 8.6, textColor: C.navy, cellPadding: { top: 2.6, bottom: 2.6, left: 3, right: 3 },
                      lineColor: C.border, lineWidth: { bottom: .25 } },
            headStyles: { fillColor: C.navy, textColor: C.white, fontStyle: 'bold', fontSize: 7.6, lineWidth: 0 },
            footStyles: { fillColor: C.bg, textColor: C.navy, fontStyle: 'bold', lineWidth: { top: .4 }, lineColor: C.navy },
            alternateRowStyles: { fillColor: [252, 253, 254] },
            showFoot: 'lastPage',
            didDrawPage: d => { if (d.pageNumber > 1 && doc.getCurrentPageInfo().pageNumber > 1) cabecalhoContinuacao(doc, logoDark); },
        }, opts));
        return doc.lastAutoTable.finalY;
    }

    function garantirEspaco(doc, y, altura, logoDark) {
        if (y + altura > PAGE_H - 22) {
            doc.addPage();
            cabecalhoContinuacao(doc, logoDark);
            return 26;
        }
        return y;
    }

    // ── Geração ──────────────────────────────────────────────
    async function gerar(f, opcoes = {}) {
        const params = { action: 'relatorio' };
        if (f.tipo)    params.tipo     = f.tipo;
        if (f.dataIni) params.data_ini = f.dataIni;
        if (f.dataFim) params.data_fim = f.dataFim;

        const [dados, logoW, logoD] = await Promise.all([
            api.get('bolsas', params), logoPNG('white'), logoPNG('dark'),
        ]);
        if (!dados || !Array.isArray(dados.estoque)) throw new Error('Dados indisponíveis');

        const { jsPDF } = window.jspdf;
        const doc = new jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait' });
        doc.setProperties({ title: 'Relatório de Estoque - HEMODAT', author: dados.usuario || 'HEMODAT', creator: 'HEMODAT' });

        cabecalho(doc, logoW, dados);

        // ── Título + filtros ─────────────────────────────────
        let y = 44;
        doc.setFont('helvetica', 'bold'); doc.setFontSize(18); doc.setTextColor(...C.navy);
        doc.text('Relatório de Estoque', M, y);
        y += 6;
        doc.setFont('helvetica', 'normal'); doc.setFontSize(9); doc.setTextColor(...C.slate);
        doc.text('Visão consolidada do estoque de bolsas de sangue, movimentações e validade.', M, y);

        // chips de filtro
        y += 6;
        const fl = dados.filtros;
        const chips = [
            'Tipo: ' + (fl.tipo || 'Todos'),
            'Coleta: ' + (fl.data_ini || fl.data_fim ? `${br(fl.data_ini) === '-' ? 'início' : br(fl.data_ini)} a ${br(fl.data_fim) === '-' ? 'hoje' : br(fl.data_fim)}` : 'todas'),
            `Movimentações: ${br(dados.periodo.ini)} a ${br(dados.periodo.fim)}`,
        ];
        let x = M;
        doc.setFontSize(7.6);
        chips.forEach(c => {
            const w = doc.getTextWidth(c) + 6;
            doc.setFillColor(...C.bg); doc.setDrawColor(...C.border); doc.setLineWidth(.25);
            doc.roundedRect(x, y, w, 6, 3, 3, 'FD');
            doc.setTextColor(...C.slate);
            doc.text(c, x + 3, y + 4.1);
            x += w + 2.5;
        });
        y += 12;

        // ── KPIs ─────────────────────────────────────────────
        const est      = dados.estoque;
        const totalL   = est.reduce((a, e) => a + e.litros, 0);
        const totalB   = est.reduce((a, e) => a + e.bolsas, 0);
        const tiposOk  = est.filter(e => e.litros > 0).length;
        const baixos   = est.filter(e => e.status !== 'ok').length;
        const vencidas = dados.validade.filter(v => v.dias < 0);
        const vencendo = dados.validade.filter(v => v.dias >= 0);

        const kw = (CONTENT_W - 3 * 4) / 4, kh = 24;
        kpi(doc, M,               y, kw, kh, 'Estoque disponível', nf(totalL, 2), 'L', C.red,   `${totalB} bolsa${totalB === 1 ? '' : 's'} válida${totalB === 1 ? '' : 's'}`);
        kpi(doc, M + (kw + 4),    y, kw, kh, 'Tipos disponíveis', String(tiposOk), `/ ${est.length}`, C.green, 'Com estoque > 0');
        kpi(doc, M + (kw + 4) * 2, y, kw, kh, 'Abaixo do mínimo', String(baixos), '', C.amber, baixos ? 'Requerem reposição' : 'Tudo dentro do mínimo');
        kpi(doc, M + (kw + 4) * 3, y, kw, kh, `Validade (${dados.dias_alerta} dias)`, String(vencendo.length), '', C.blue,
            vencidas.length ? `+ ${vencidas.length} vencida${vencidas.length > 1 ? 's' : ''} p/ descarte` : 'Bolsas vencendo');
        y += kh + 10;

        // ── Gráfico ──────────────────────────────────────────
        y = secao(doc, y, 'Estoque por tipo sanguíneo', 'Disponível x mínimo configurado');
        const gh = CONTENT_W * (270 / 800);
        doc.setFillColor(...C.white); doc.setDrawColor(...C.border); doc.setLineWidth(.3);
        doc.roundedRect(M, y, CONTENT_W, gh + 6, 2.5, 2.5, 'FD');
        doc.addImage(await graficoPNG(est), 'PNG', M + 3, y + 3, CONTENT_W - 6, gh);
        y += gh + 13;

        // ── Tabela de estoque ────────────────────────────────
        y = garantirEspaco(doc, y, 60, logoD);
        y = secao(doc, y, 'Detalhamento do estoque', 'Somente bolsas dentro da validade');
        const STATUS = {
            ok:     { txt: 'Adequado', fg: C.green, bg: C.green50 },
            baixo:  { txt: 'Abaixo do mínimo', fg: C.amber, bg: C.amber50 },
            zerado: { txt: 'Sem estoque', fg: C.red, bg: C.red50 },
        };
        y = tabela(doc, logoD, {
            startY: y,
            head: [['Tipo', 'Bolsas', 'Disponível', 'Mínimo', 'Próx. validade', 'Situação']],
            body: est.map(e => [e.tipo, String(e.bolsas), L(e.litros), e.minimo > 0 ? L(e.minimo) : '-', br(e.proxima_validade), e.status]),
            foot: [['Total', String(totalB), L(totalL), '', '', '']],
            columnStyles: {
                0: { fontStyle: 'bold', cellWidth: 18 },
                1: { halign: 'right', cellWidth: 20 },
                2: { halign: 'right' },
                3: { halign: 'right' },
                4: { halign: 'center' },
                5: { cellWidth: 42 },
            },
            headStyles: { fillColor: C.navy, textColor: C.white, fontStyle: 'bold', fontSize: 7.6, halign: 'left' },
            didParseCell: d => {
                if (d.section === 'body' && d.column.index === 5) d.cell.text = [''];
                if (d.section !== 'body' && [1, 2, 3].includes(d.column.index)) d.cell.styles.halign = 'right';
                if (d.section !== 'body' && d.column.index === 4) d.cell.styles.halign = 'center';
            },
            didDrawCell: d => {
                if (d.section !== 'body' || d.column.index !== 5) return;
                const s = STATUS[d.row.raw[5]] || STATUS.ok;
                doc.setFontSize(7.2); doc.setFont('helvetica', 'bold');
                const w = doc.getTextWidth(s.txt) + 6;
                const px = d.cell.x + 3, py = d.cell.y + (d.cell.height - 5.2) / 2;
                doc.setFillColor(...s.bg);
                doc.roundedRect(px, py, w, 5.2, 2.6, 2.6, 'F');
                doc.setFillColor(...s.fg);
                doc.circle(px + 2.6, py + 2.6, .8, 'F');
                doc.setTextColor(...s.fg);
                doc.text(s.txt, px + 4.4, py + 3.6);
            },
        }) + 10;

        // ── Movimentações ────────────────────────────────────
        y = garantirEspaco(doc, y, 60, logoD);
        y = secao(doc, y, 'Movimentações no período', `${br(dados.periodo.ini)} a ${br(dados.periodo.fim)}`);
        const mv  = dados.movimentos;
        const sum = k => mv.reduce((a, m) => a + m[k], 0);
        const saldo = m => m.entradas - m.saidas - m.descartes;
        y = tabela(doc, logoD, {
            startY: y,
            head: [['Tipo', 'Entradas', 'Saídas (uso)', 'Descartes', 'Saldo']],
            body: mv.map(m => [m.tipo, L(m.entradas), L(m.saidas), L(m.descartes), (saldo(m) > 0 ? '+' : '') + L(saldo(m))]),
            foot: [['Total', L(sum('entradas')), L(sum('saidas')), L(sum('descartes')),
                    (sum('entradas') - sum('saidas') - sum('descartes') > 0 ? '+' : '') + L(sum('entradas') - sum('saidas') - sum('descartes'))]],
            columnStyles: { 0: { fontStyle: 'bold', cellWidth: 18 }, 1: { halign: 'right' }, 2: { halign: 'right' }, 3: { halign: 'right' }, 4: { halign: 'right', fontStyle: 'bold' } },
            didParseCell: d => {
                if (d.section !== 'body' && d.column.index > 0) d.cell.styles.halign = 'right';
                if (d.section === 'body' && d.column.index === 4) {
                    const v = saldo(mv[d.row.index]);
                    d.cell.styles.textColor = v > 0 ? C.green : v < 0 ? C.red : C.slate3;
                }
            },
        }) + 10;

        // ── Validade ─────────────────────────────────────────
        y = garantirEspaco(doc, y, 34, logoD);
        y = secao(doc, y, 'Controle de validade', `Vencidas e vencendo em até ${dados.dias_alerta} dias`);
        if (!dados.validade.length) {
            doc.setFillColor(...C.green50); doc.setDrawColor(187, 247, 208); doc.setLineWidth(.3);
            doc.roundedRect(M, y, CONTENT_W, 12, 2.5, 2.5, 'FD');
            doc.setFillColor(...C.green); doc.circle(M + 6, y + 6, 1.4, 'F');
            doc.setFont('helvetica', 'bold'); doc.setFontSize(9); doc.setTextColor(21, 128, 61);
            doc.text(`Nenhuma bolsa vencida ou vencendo nos próximos ${dados.dias_alerta} dias.`, M + 10, y + 7.3);
        } else {
            tabela(doc, logoD, {
                startY: y,
                head: [['Tipo', 'Quantidade', 'Coleta', 'Validade', 'Situação']],
                body: dados.validade.map(v => [
                    v.tipo_sanguineo, L(v.quantidade), br(v.data_coleta), br(v.data_validade),
                    v.dias < 0 ? `Vencida há ${-v.dias} dia${-v.dias > 1 ? 's' : ''} - descartar`
                               : v.dias == 0 ? 'Vence hoje' : `Vence em ${v.dias} dia${v.dias > 1 ? 's' : ''}`,
                ]),
                columnStyles: { 0: { fontStyle: 'bold', cellWidth: 18 }, 1: { halign: 'right' }, 2: { halign: 'center' }, 3: { halign: 'center' } },
                didParseCell: d => {
                    if (d.section === 'head' && d.column.index === 1) d.cell.styles.halign = 'right';
                    if (d.section === 'head' && [2, 3].includes(d.column.index)) d.cell.styles.halign = 'center';
                    if (d.section === 'body' && d.column.index === 4) {
                        const v = dados.validade[d.row.index];
                        d.cell.styles.textColor = v.dias < 0 ? C.red : C.amber;
                        d.cell.styles.fontStyle = 'bold';
                    }
                },
            });
        }

        rodapes(doc, dados);
        if (opcoes.preview) return doc;           // pré-visualização/testes: não baixa
        doc.save(`relatorio-hemodat-${dados.gerado_em.slice(0, 10)}.pdf`);
    }

    window.gerarRelatorioPDF = gerar;
})();
