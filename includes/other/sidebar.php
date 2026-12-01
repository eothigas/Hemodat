<?php
/**
 * sidebar.php - Sidebar + Topbar HEMODAT (design system v2).
 * Vars esperadas (defina antes de incluir):
 *   $active        string  'home'|'entrada'|'saida'|'relatorio'|'historico'|'admin'
 *   $page_title    string  Título exibido na topbar
 *   $page_subtitle string  Subtítulo na topbar
 */
$active         = $active         ?? 'home';
$page_title     = $page_title     ?? 'HEMODAT';
$page_subtitle  = $page_subtitle  ?? '';
$B              = BASE_URL;
$nome_raw       = trim($_SESSION['usuario_nome'] ?? 'Usuário');
$nome           = htmlspecialchars($nome_raw);
$role           = $_SESSION['usuario_role'] ?? 'operador';

// Iniciais do usuário para o avatar
$partes   = preg_split('/\s+/', $nome_raw);
$iniciais = mb_strtoupper(mb_substr($partes[0], 0, 1) . (isset($partes[1]) ? mb_substr($partes[1], 0, 1) : ''));

$NAV_PRIMARY = [
    ['key' => 'home',      'href' => 'home',      'label' => 'Dashboard',  'icon' => 'dashboard'],
    ['key' => 'entrada',   'href' => 'entrada',   'label' => 'Entrada',    'icon' => 'arrow-down'],
    ['key' => 'saida',     'href' => 'saida',     'label' => 'Saída',      'icon' => 'arrow-up'],
    ['key' => 'relatorio', 'href' => 'relatorio', 'label' => 'Relatórios', 'icon' => 'chart'],
    ['key' => 'historico', 'href' => 'historico', 'label' => 'Histórico',  'icon' => 'clock'],
];

// Contagem de alertas de validade (sidebar + sino)
$vencendo_count = 0;
$vencidas_count = 0;
try {
    $row = db_connect()->query(
        "SELECT
            SUM(data_validade BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL " . (int) DIAS_ALERTA_VENCIMENTO . " DAY)) AS vencendo,
            SUM(data_validade < CURDATE()) AS vencidas
         FROM bolsas_sangue WHERE quantidade > 0"
    )->fetch();
    $vencendo_count = (int) ($row['vencendo'] ?? 0);
    $vencidas_count = (int) ($row['vencidas'] ?? 0);
} catch (Exception $ignored) {}
$alertas_count = $vencendo_count + $vencidas_count;
?>

<!-- ── Sidebar ─────────────────────────────────────────────── -->
<aside class="sidebar" id="app-sidebar">

    <a class="sb-brand" href="<?= $B ?>/home" style="text-decoration:none;">
        <?= logo_horizontal(26) ?>
    </a>

    <nav class="sb-nav" aria-label="Menu principal">
        <div class="sb-section-label">Operação</div>
        <?php foreach ($NAV_PRIMARY as $it): ?>
            <a href="<?= $B ?>/<?= $it['href'] ?>"
               class="sb-item<?= $active === $it['key'] ? ' active' : '' ?>"
               <?= $active === $it['key'] ? 'aria-current="page"' : '' ?>>
                <?= icon($it['icon'], ['size' => 17, 'class' => 'sb-ic']) ?>
                <span><?= $it['label'] ?></span>
            </a>
        <?php endforeach; ?>

        <?php if ($role === 'admin'): ?>
        <div class="sb-section-label">Sistema</div>
        <a href="<?= $B ?>/admin"
           class="sb-item<?= $active === 'admin' ? ' active' : '' ?>"
           <?= $active === 'admin' ? 'aria-current="page"' : '' ?>>
            <?= icon('settings', ['size' => 17, 'class' => 'sb-ic']) ?>
            <span>Configurações</span>
        </a>
        <?php endif; ?>
    </nav>

    <div class="sb-foot">
        <?php if ($vencidas_count > 0): ?>
        <a class="alert alert-brand" href="<?= $B ?>/home#alertas" style="margin-bottom:10px; font-size:12px; text-decoration:none;">
            <?= icon('alert', ['size' => 16]) ?>
            <div>
                <div style="font-weight:600;">
                    <?= $vencidas_count ?> bolsa<?= $vencidas_count > 1 ? 's' : '' ?> vencida<?= $vencidas_count > 1 ? 's' : '' ?>
                </div>
                <div style="opacity:.8; margin-top:2px;">Descarte pendente</div>
            </div>
        </a>
        <?php elseif ($vencendo_count > 0): ?>
        <a class="alert alert-amber" href="<?= $B ?>/home#alertas" style="margin-bottom:10px; font-size:12px; text-decoration:none;">
            <?= icon('alert', ['size' => 16]) ?>
            <div>
                <div style="font-weight:600;">
                    <?= $vencendo_count ?> bolsa<?= $vencendo_count > 1 ? 's' : '' ?> próxima<?= $vencendo_count > 1 ? 's' : '' ?> do vencimento
                </div>
                <div style="opacity:.8; margin-top:2px;">Nos próximos <?= DIAS_ALERTA_VENCIMENTO ?> dias</div>
            </div>
        </a>
        <?php endif; ?>

        <div class="sb-user">
            <span class="sb-avatar"><?= htmlspecialchars($iniciais) ?></span>
            <div class="sb-user-meta">
                <span class="sb-user-name"><?= $nome ?></span>
                <span class="sb-user-role"><?= ucfirst($role) ?></span>
            </div>
            <button type="button" id="logout" class="tb-icon-btn" style="margin-left:auto;" title="Sair" aria-label="Sair">
                <?= icon('logout', ['size' => 16]) ?>
            </button>
        </div>
    </div>

</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

<!-- ── Main area ───────────────────────────────────────────── -->
<div class="main">

    <header class="topbar">
        <button type="button" class="tb-icon-btn tb-menu-btn" id="btn-menu"
                aria-label="Abrir menu" aria-controls="app-sidebar" aria-expanded="false">
            <?= icon('menu', ['size' => 18]) ?>
        </button>
        <div>
            <h1 class="tb-title"><?= htmlspecialchars($page_title) ?></h1>
            <?php if ($page_subtitle): ?>
                <div class="small muted" style="margin-top:2px;"><?= htmlspecialchars($page_subtitle) ?></div>
            <?php endif; ?>
        </div>
        <div class="tb-spacer"></div>
        <div class="tb-actions">
            <button type="button" id="btn-tema" class="tb-icon-btn" title="Modo escuro" aria-label="Alternar tema"><?= icon('moon', ['size' => 17]) ?></button>
            <a href="<?= $B ?>/home#alertas" class="tb-icon-btn"
               title="<?= $alertas_count > 0 ? $alertas_count . ' alerta(s) de validade' : 'Sem alertas' ?>"
               aria-label="Alertas">
                <?= icon('bell', ['size' => 17]) ?>
                <?php if ($alertas_count > 0): ?><span class="dot"></span><?php endif; ?>
            </a>
        </div>
    </header>
