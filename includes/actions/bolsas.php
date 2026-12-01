<?php
/**
 * bolsas.php - Actions de gestão de bolsas de sangue.
 * Rota via ?action=entrada | saida | descartar_vencidas | buscar_total |
 *                 vencimento | vencidas | estoque_alerta | historico | estoque_min_get
 *
 * Estoque disponível = bolsas com quantidade > 0 e data_validade >= hoje.
 * Bolsas vencidas não contam no estoque e aparecem como alerta até serem descartadas.
 */

require_once __DIR__ . '/../functions/config.php';
require_once __DIR__ . '/../functions/csrf.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

requer_sessao();

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'entrada':            action_entrada();            break;
    case 'saida':              action_saida();              break;
    case 'descartar_vencidas': action_descartar_vencidas(); break;
    case 'buscar_total':       action_buscar_total();       break;
    case 'vencimento':         action_vencimento();         break;
    case 'vencidas':           action_vencidas();           break;
    case 'estoque_alerta':     action_estoque_alerta();     break;
    case 'historico':          action_historico();          break;
    case 'estoque_min_get':    action_estoque_min_get();    break;
    case 'relatorio':          action_relatorio();          break;
    case 'serie_diaria':       action_serie_diaria();       break;
    case 'movimentacoes_hoje': action_movimentacoes_hoje(); break;
    default:
        json_out(['status' => 'error', 'message' => 'Ação inválida.'], 400);
}

// ─── Movimentações ───────────────────────────────────────────────────────────

function action_entrada(): void {
    requer_post();
    csrf_validate();

    $tipo     = trim($_POST['tipo']     ?? '');
    $litros   = (float) str_replace(',', '.', $_POST['litros'] ?? '0');
    $coleta   = parse_data_br(trim($_POST['coleta']   ?? ''));
    $validade = parse_data_br(trim($_POST['validade'] ?? ''));

    if ($tipo === '' || !$litros || empty($_POST['coleta']) || empty($_POST['validade'])) {
        json_out(['status' => 'error', 'message' => 'Por favor, preencha todos os campos!']);
    }
    if (!in_array($tipo, TIPOS_VALIDOS, true)) {
        json_out(['status' => 'error', 'message' => 'Tipo sanguíneo inválido.']);
    }
    if ($litros <= 0 || $litros > 1000) {
        json_out(['status' => 'error', 'message' => 'Quantidade deve ser entre 0,01 e 1000 litros.']);
    }
    if (!$coleta || !$validade) {
        json_out(['status' => 'error', 'message' => 'Data inválida. Use DD/MM/AAAA.']);
    }
    $hoje = new DateTime('today');
    if ($coleta > $hoje) {
        json_out(['status' => 'error', 'message' => 'Data de coleta não pode ser futura.']);
    }
    if ($validade <= $coleta) {
        json_out(['status' => 'error', 'message' => 'Data de validade deve ser posterior à data de coleta.']);
    }
    if ($validade < $hoje) {
        json_out(['status' => 'error', 'message' => 'Bolsa já vencida não pode entrar no estoque.']);
    }

    $params = [
        ':tipo'     => $tipo,
        ':litros'   => round($litros, 2),
        ':coleta'   => $coleta->format('Y-m-d'),
        ':validade' => $validade->format('Y-m-d'),
    ];

    $pdo = db_connect();
    try {
        $pdo->beginTransaction();
        $pdo->prepare(
            "INSERT INTO bolsas_sangue (tipo_sanguineo, quantidade, data_coleta, data_validade)
             VALUES (:tipo, :litros, :coleta, :validade)"
        )->execute($params);
        $pdo->prepare(
            "INSERT INTO entradas_log (email, tipo_sanguineo, quantidade, data_coleta, data_validade)
             VALUES (:email, :tipo, :litros, :coleta, :validade)"
        )->execute($params + [':email' => $_SESSION['usuario_email'] ?? null]);
        $pdo->commit();
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log('[Hemodat] entrada: ' . $e->getMessage());
        json_out(['status' => 'error', 'message' => 'Erro ao registrar entrada.'], 500);
    }

    json_out(['status' => 'success', 'message' => 'Entrada registrada com sucesso!']);
}

/**
 * Saída FIFO: consome das bolsas válidas na data de saída, da que vence primeiro
 * para a última, até atingir a quantidade pedida.
 */
function action_saida(): void {
    requer_post();
    csrf_validate();

    $tipo       = trim($_POST['tipo'] ?? '');
    $quantidade = round((float) str_replace(',', '.', $_POST['litros'] ?? '0'), 2);
    $saida      = parse_data_br(trim($_POST['saida'] ?? ''));

    if ($tipo === '' || !$quantidade || empty($_POST['saida'])) {
        json_out(['status' => 'error', 'message' => 'Todos os campos são obrigatórios.']);
    }
    if (!in_array($tipo, TIPOS_VALIDOS, true)) {
        json_out(['status' => 'error', 'message' => 'Tipo sanguíneo inválido.']);
    }
    if ($quantidade <= 0) {
        json_out(['status' => 'error', 'message' => 'Quantidade deve ser maior que zero.']);
    }
    if (!$saida) {
        json_out(['status' => 'error', 'message' => 'Data inválida. Use DD/MM/AAAA.']);
    }
    if ($saida < new DateTime('today')) {
        json_out(['status' => 'error', 'message' => 'Data de saída não pode ser anterior a hoje.']);
    }
    $saidaFmt = $saida->format('Y-m-d');

    $pdo = db_connect();
    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare(
            "SELECT id, quantidade
             FROM bolsas_sangue
             WHERE tipo_sanguineo = :tipo
               AND quantidade > 0
               AND data_validade >= :saida
             ORDER BY data_validade ASC, id ASC
             FOR UPDATE"
        );
        $stmt->execute([':tipo' => $tipo, ':saida' => $saidaFmt]);
        $bolsas = $stmt->fetchAll();

        $disponivel = round(array_sum(array_column($bolsas, 'quantidade')), 2);
        if ($quantidade > $disponivel) {
            $pdo->rollBack();
            $fmt = number_format($disponivel, 2, ',', '.');
            json_out(['status' => 'error', 'message' => "Quantidade indisponível. Estoque válido de {$tipo} em {$saida->format('d/m/Y')}: {$fmt} L."]);
        }

        $upd = $pdo->prepare("UPDATE bolsas_sangue SET quantidade = :q WHERE id = :id");
        $del = $pdo->prepare("DELETE FROM bolsas_sangue WHERE id = :id");
        $restante = $quantidade;
        foreach ($bolsas as $b) {
            if ($restante <= 0) break;
            $q = (float) $b['quantidade'];
            if ($q <= $restante + 0.001) {
                $del->execute([':id' => $b['id']]);
                $restante = round($restante - $q, 2);
            } else {
                $upd->execute([':q' => round($q - $restante, 2), ':id' => $b['id']]);
                $restante = 0;
            }
        }

        $pdo->prepare(
            "INSERT INTO saida_bolsas_sangue (email, tipo_sanguineo, quantidade, data_saida, motivo)
             VALUES (:email, :tipo, :qtd, :saida, 'uso')"
        )->execute([
            ':email' => $_SESSION['usuario_email'],
            ':tipo'  => $tipo,
            ':qtd'   => $quantidade,
            ':saida' => $saidaFmt,
        ]);

        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[Hemodat] saida: ' . $e->getMessage());
        json_out(['status' => 'error', 'message' => 'Erro ao registrar saída.'], 500);
    }

    json_out(['status' => 'success', 'message' => 'Saída registrada com sucesso!']);
}

/**
 * Remove do estoque todas as bolsas vencidas, registrando cada tipo como saída por descarte.
 */
function action_descartar_vencidas(): void {
    requer_post();
    csrf_validate();

    $pdo = db_connect();
    try {
        $pdo->beginTransaction();
        $rows = $pdo->query(
            "SELECT tipo_sanguineo, SUM(quantidade) AS quantidade
             FROM bolsas_sangue
             WHERE quantidade > 0 AND data_validade < CURDATE()
             GROUP BY tipo_sanguineo"
        )->fetchAll();

        if (!$rows) {
            $pdo->rollBack();
            json_out(['status' => 'success', 'message' => 'Nenhuma bolsa vencida para descartar.']);
        }

        $ins = $pdo->prepare(
            "INSERT INTO saida_bolsas_sangue (email, tipo_sanguineo, quantidade, data_saida, motivo)
             VALUES (:email, :tipo, :qtd, CURDATE(), 'descarte')"
        );
        foreach ($rows as $r) {
            $ins->execute([
                ':email' => $_SESSION['usuario_email'],
                ':tipo'  => $r['tipo_sanguineo'],
                ':qtd'   => $r['quantidade'],
            ]);
        }
        $pdo->exec("DELETE FROM bolsas_sangue WHERE data_validade < CURDATE()");
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        error_log('[Hemodat] descarte: ' . $e->getMessage());
        json_out(['status' => 'error', 'message' => 'Erro ao descartar bolsas.'], 500);
    }

    $total = number_format(array_sum(array_column($rows, 'quantidade')), 2, ',', '.');
    json_out(['status' => 'success', 'message' => "{$total} L de bolsas vencidas descartados."]);
}

// ─── Consultas ───────────────────────────────────────────────────────────────

/**
 * Estoque disponível por tipo (opcionalmente filtrado por tipo e período de coleta).
 */
function action_buscar_total(): void {
    $tipo     = trim($_GET['tipo']     ?? '');
    $data_ini = trim($_GET['data_ini'] ?? '');
    $data_fim = trim($_GET['data_fim'] ?? '');

    $conditions = ['quantidade > 0', 'data_validade >= CURDATE()'];
    $params     = [];

    if ($tipo !== '' && in_array($tipo, TIPOS_VALIDOS, true)) {
        $conditions[]    = 'tipo_sanguineo = :tipo';
        $params[':tipo'] = $tipo;
    }
    if ($data_ini !== '' && DateTime::createFromFormat('!Y-m-d', $data_ini)) {
        $conditions[]        = 'data_coleta >= :data_ini';
        $params[':data_ini'] = $data_ini;
    }
    if ($data_fim !== '' && DateTime::createFromFormat('!Y-m-d', $data_fim)) {
        $conditions[]        = 'data_coleta <= :data_fim';
        $params[':data_fim'] = $data_fim;
    }

    $stmt = db_connect()->prepare(
        "SELECT tipo_sanguineo, SUM(quantidade) AS quantidade
         FROM bolsas_sangue
         WHERE " . implode(' AND ', $conditions) . "
         GROUP BY tipo_sanguineo
         ORDER BY FIELD(tipo_sanguineo, 'A+','A-','B+','B-','AB+','AB-','O+','O-')"
    );
    $stmt->execute($params);
    $bolsas = $stmt->fetchAll();

    json_out([
        'tipos_sanguineos' => array_column($bolsas, 'tipo_sanguineo'),
        'quantidades'      => array_map('floatval', array_column($bolsas, 'quantidade')),
    ]);
}

/** Bolsas que vencem em até DIAS_ALERTA_VENCIMENTO dias (agrupadas por tipo). */
function action_vencimento(): void {
    $stmt = db_connect()->prepare(
        "SELECT tipo_sanguineo,
                SUM(quantidade)    AS quantidade,
                MIN(data_validade) AS data_validade
         FROM bolsas_sangue
         WHERE quantidade > 0
           AND data_validade BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL :dias DAY)
         GROUP BY tipo_sanguineo
         ORDER BY data_validade ASC"
    );
    $stmt->bindValue(':dias', DIAS_ALERTA_VENCIMENTO, PDO::PARAM_INT);
    $stmt->execute();
    json_out($stmt->fetchAll());
}

/** Bolsas já vencidas e ainda no estoque (agrupadas por tipo). */
function action_vencidas(): void {
    $rows = db_connect()->query(
        "SELECT tipo_sanguineo,
                SUM(quantidade)    AS quantidade,
                MIN(data_validade) AS data_validade
         FROM bolsas_sangue
         WHERE quantidade > 0 AND data_validade < CURDATE()
         GROUP BY tipo_sanguineo
         ORDER BY data_validade ASC"
    )->fetchAll();
    json_out($rows);
}

/** Tipos cujo estoque disponível está abaixo do mínimo configurado. */
function action_estoque_alerta(): void {
    $pdo  = db_connect();
    $mins = $pdo->query("SELECT tipo_sanguineo, minimo_litros FROM estoque_minimo")
                ->fetchAll(PDO::FETCH_KEY_PAIR);

    $estoques = $pdo->query(
        "SELECT tipo_sanguineo, SUM(quantidade) AS total
         FROM bolsas_sangue
         WHERE quantidade > 0 AND data_validade >= CURDATE()
         GROUP BY tipo_sanguineo"
    )->fetchAll(PDO::FETCH_KEY_PAIR);

    $alertas = [];
    foreach (TIPOS_VALIDOS as $tipo) {
        $min   = (float) ($mins[$tipo] ?? 0);
        $atual = (float) ($estoques[$tipo] ?? 0);
        if ($min > 0 && $atual < $min) {
            $alertas[] = ['tipo' => $tipo, 'atual' => round($atual, 2), 'minimo' => round($min, 2)];
        }
    }
    json_out($alertas);
}

/**
 * Histórico paginado de entradas + saídas.
 * GET params: page, tipo, operacao (entrada|saida|'')
 */
function action_historico(): void {
    $pdo    = db_connect();
    $page   = max(1, (int) ($_GET['page'] ?? 1));
    $limit  = 15;
    $offset = ($page - 1) * $limit;
    $tipo   = trim($_GET['tipo']     ?? '');
    $oper   = trim($_GET['operacao'] ?? '');

    if (!in_array($tipo, TIPOS_VALIDOS, true)) $tipo = '';
    if (!in_array($oper, ['entrada', 'saida'], true)) $oper = '';

    $filtroTipo = $tipo ? 'AND tipo_sanguineo = :tipo' : '';
    $parts      = [];

    if ($oper !== 'saida') {
        $parts[] = "SELECT 'Entrada'   AS operacao,
                           tipo_sanguineo,
                           quantidade,
                           data_coleta AS data_evento,
                           email       AS responsavel,
                           criado_em
                    FROM entradas_log
                    WHERE 1=1 $filtroTipo";
    }
    if ($oper !== 'entrada') {
        $tipoS   = $tipo ? 'AND tipo_sanguineo = :tipo2' : '';
        $parts[] = "SELECT IF(motivo = 'descarte', 'Descarte', 'Saída') AS operacao,
                           tipo_sanguineo,
                           quantidade,
                           data_saida  AS data_evento,
                           email       AS responsavel,
                           criado_em
                    FROM saida_bolsas_sangue
                    WHERE 1=1 $tipoS";
    }

    $union  = implode(' UNION ALL ', $parts);
    $params = [];
    if ($tipo) {
        if ($oper !== 'saida')   $params[':tipo']  = $tipo;
        if ($oper !== 'entrada') $params[':tipo2'] = $tipo;
    }

    $stmt = $pdo->prepare(
        "SELECT * FROM ($union) t
         ORDER BY criado_em DESC, data_evento DESC
         LIMIT $limit OFFSET $offset"
    );
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $cnt = $pdo->prepare("SELECT COUNT(*) FROM ($union) t");
    $cnt->execute($params);
    $total = (int) $cnt->fetchColumn();

    json_out([
        'rows'  => $rows,
        'total' => $total,
        'page'  => $page,
        'pages' => (int) ceil($total / $limit),
        'limit' => $limit,
    ]);
}

/** Configurações de estoque mínimo (todos os tipos, com default 0). */
function action_estoque_min_get(): void {
    $mins = db_connect()->query("SELECT tipo_sanguineo, minimo_litros FROM estoque_minimo")
                        ->fetchAll(PDO::FETCH_KEY_PAIR);
    $rows = array_map(
        fn($t) => ['tipo_sanguineo' => $t, 'minimo_litros' => (float) ($mins[$t] ?? 0)],
        TIPOS_VALIDOS
    );
    json_out($rows);
}

/**
 * Dados completos para o relatório PDF.
 * GET: tipo, data_ini, data_fim (Y-m-d). Datas filtram coleta (estoque) e o período
 * das movimentações; sem datas, movimentações = últimos 30 dias.
 */
function action_relatorio(): void {
    $pdo  = db_connect();
    $tipo = trim($_GET['tipo'] ?? '');
    if (!in_array($tipo, TIPOS_VALIDOS, true)) $tipo = '';
    $ini  = trim($_GET['data_ini'] ?? '');
    $fim  = trim($_GET['data_fim'] ?? '');
    if ($ini !== '' && !DateTime::createFromFormat('!Y-m-d', $ini)) $ini = '';
    if ($fim !== '' && !DateTime::createFromFormat('!Y-m-d', $fim)) $fim = '';

    $tipos = $tipo ? [$tipo] : TIPOS_VALIDOS;
    $in    = implode(',', array_fill(0, count($tipos), '?'));

    // ── Estoque disponível por tipo ──────────────────────────
    $cond = ["quantidade > 0", "data_validade >= CURDATE()", "tipo_sanguineo IN ($in)"];
    $par  = $tipos;
    if ($ini) { $cond[] = 'data_coleta >= ?'; $par[] = $ini; }
    if ($fim) { $cond[] = 'data_coleta <= ?'; $par[] = $fim; }
    $st = $pdo->prepare(
        "SELECT tipo_sanguineo, SUM(quantidade) AS litros, COUNT(*) AS bolsas, MIN(data_validade) AS proxima_validade
         FROM bolsas_sangue WHERE " . implode(' AND ', $cond) . " GROUP BY tipo_sanguineo"
    );
    $st->execute($par);
    $est  = [];
    foreach ($st->fetchAll() as $r) $est[$r['tipo_sanguineo']] = $r;
    $mins = $pdo->query("SELECT tipo_sanguineo, minimo_litros FROM estoque_minimo")->fetchAll(PDO::FETCH_KEY_PAIR);

    $estoque = [];
    foreach ($tipos as $t) {
        $litros = (float) ($est[$t]['litros'] ?? 0);
        $min    = (float) ($mins[$t] ?? 0);
        $estoque[] = [
            'tipo'             => $t,
            'litros'           => round($litros, 2),
            'bolsas'           => (int) ($est[$t]['bolsas'] ?? 0),
            'minimo'           => round($min, 2),
            'proxima_validade' => $est[$t]['proxima_validade'] ?? null,
            'status'           => $litros <= 0 ? 'zerado' : ($min > 0 && $litros < $min ? 'baixo' : 'ok'),
        ];
    }

    // ── Período das movimentações ────────────────────────────
    $pIni = $ini ?: (new DateTime('-30 days'))->format('Y-m-d');
    $pFim = $fim ?: date('Y-m-d');

    $mov = array_fill_keys($tipos, ['entradas' => 0.0, 'saidas' => 0.0, 'descartes' => 0.0]);
    $st = $pdo->prepare(
        "SELECT tipo_sanguineo, SUM(quantidade) FROM entradas_log
         WHERE DATE(criado_em) BETWEEN ? AND ? AND tipo_sanguineo IN ($in) GROUP BY tipo_sanguineo"
    );
    $st->execute(array_merge([$pIni, $pFim], $tipos));
    foreach ($st->fetchAll(PDO::FETCH_KEY_PAIR) as $t => $q) $mov[$t]['entradas'] = round((float) $q, 2);

    $st = $pdo->prepare(
        "SELECT tipo_sanguineo, motivo, SUM(quantidade) AS q FROM saida_bolsas_sangue
         WHERE data_saida BETWEEN ? AND ? AND tipo_sanguineo IN ($in) GROUP BY tipo_sanguineo, motivo"
    );
    $st->execute(array_merge([$pIni, $pFim], $tipos));
    foreach ($st->fetchAll() as $r) {
        $mov[$r['tipo_sanguineo']][$r['motivo'] === 'descarte' ? 'descartes' : 'saidas'] = round((float) $r['q'], 2);
    }
    $movimentos = [];
    foreach ($mov as $t => $m) $movimentos[] = ['tipo' => $t] + $m;

    // ── Bolsas vencendo / vencidas ───────────────────────────
    $st = $pdo->prepare(
        "SELECT tipo_sanguineo, quantidade, data_coleta, data_validade,
                DATEDIFF(data_validade, CURDATE()) AS dias
         FROM bolsas_sangue
         WHERE quantidade > 0 AND tipo_sanguineo IN ($in)
           AND data_validade <= DATE_ADD(CURDATE(), INTERVAL ? DAY)
         ORDER BY data_validade ASC, tipo_sanguineo"
    );
    $st->execute(array_merge($tipos, [DIAS_ALERTA_VENCIMENTO]));
    $validade = $st->fetchAll();

    json_out([
        'gerado_em'  => date('Y-m-d H:i:s'),
        'usuario'    => $_SESSION['usuario_nome'] ?? '',
        'filtros'    => ['tipo' => $tipo, 'data_ini' => $ini, 'data_fim' => $fim],
        'periodo'    => ['ini' => $pIni, 'fim' => $pFim],
        'dias_alerta'=> DIAS_ALERTA_VENCIMENTO,
        'estoque'    => $estoque,
        'movimentos' => $movimentos,
        'validade'   => $validade,
    ]);
}

/**
 * Série diária de entradas x saídas dos últimos N dias (dashboard).
 * GET params: days (default 14, máx 90)
 */
function action_serie_diaria(): void {
    $pdo  = db_connect();
    $days = min(90, max(1, (int) ($_GET['days'] ?? 14)));

    $st = $pdo->prepare(
        "SELECT DATE(criado_em) AS dia, SUM(quantidade) AS total
         FROM entradas_log
         WHERE criado_em >= CURDATE() - INTERVAL :dias DAY
         GROUP BY DATE(criado_em)"
    );
    $st->execute([':dias' => $days - 1]);
    $entradas = array_map('floatval', $st->fetchAll(PDO::FETCH_KEY_PAIR));

    $st = $pdo->prepare(
        "SELECT data_saida AS dia, SUM(quantidade) AS total
         FROM saida_bolsas_sangue
         WHERE data_saida >= CURDATE() - INTERVAL :dias DAY
         GROUP BY data_saida"
    );
    $st->execute([':dias' => $days - 1]);
    $saidas = array_map('floatval', $st->fetchAll(PDO::FETCH_KEY_PAIR));

    $serie = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $dia = date('Y-m-d', strtotime("-$i day"));
        $serie[] = [
            'label'    => date('d/m', strtotime($dia)),
            'entradas' => round($entradas[$dia] ?? 0, 2),
            'saidas'   => round($saidas[$dia] ?? 0, 2),
        ];
    }
    json_out($serie);
}

/** Contagem de movimentações (entradas + saídas) de hoje. */
function action_movimentacoes_hoje(): void {
    $pdo = db_connect();
    $ent = (int) $pdo->query("SELECT COUNT(*) FROM entradas_log WHERE DATE(criado_em) = CURDATE()")->fetchColumn();
    $sai = (int) $pdo->query("SELECT COUNT(*) FROM saida_bolsas_sangue WHERE data_saida = CURDATE()")->fetchColumn();
    json_out(['entradas' => $ent, 'saidas' => $sai, 'total' => $ent + $sai]);
}
