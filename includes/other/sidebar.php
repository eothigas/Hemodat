<?php
/**
 * sidebar.php - Sidebar fixa + topbar HEMODAT v2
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

$itens = [
    ['home',      'Dashboard',  'bi-grid-1x2'],
    ['entrada',   'Entrada',    'bi-arrow-down-circle'],
    ['saida',     'Saída',      'bi-arrow-up-circle'],
    ['relatorio', 'Relatórios', 'bi-bar-chart-line'],
    ['historico', 'Histórico',  'bi-clock-history'],
];
?>

<!-- ── Sidebar ─────────────────────────────────────────────── -->
<aside class="app-sidebar" id="app-sidebar">

    <!-- Logo -->
    <a class="sidebar-logo" href="<?= $B ?>/home">
        <?= svg_logo('logo.svg', 'sidebar-logo-svg') ?>
    </a>

    <!-- Nav -->
    <nav class="sidebar-nav" aria-label="Menu principal">
        <div class="sidebar-section">Operação</div>

        <?php foreach ($itens as [$slug, $label, $icon]): ?>
        <a href="<?= $B ?>/<?= $slug ?>"
           class="sidebar-item <?= $active === $slug ? 'active' : '' ?>"
           <?= $active === $slug ? 'aria-current="page"' : '' ?>>
            <i class="bi <?= $icon ?>"></i>
            <?= $label ?>
        </a>
        <?php endforeach; ?>

        <?php if ($role === 'admin'): ?>
        <div class="sidebar-section">Sistema</div>
        <a href="<?= $B ?>/admin"
           class="sidebar-item <?= $active === 'admin' ? 'active' : '' ?>"
           <?= $active === 'admin' ? 'aria-current="page"' : '' ?>>
            <i class="bi bi-gear"></i>
            Configurações
        </a>
        <?php endif; ?>
    </nav>

    <!-- Alerta validade -->
    <?php if ($vencidas_count > 0): ?>
    <a class="sidebar-alert sidebar-alert--danger" href="<?= $B ?>/home#alertas">
        <div class="sidebar-alert-title">
            <i class="bi bi-x-octagon-fill"></i>
            <?= $vencidas_count ?> bolsa<?= $vencidas_count > 1 ? 's' : '' ?> vencida<?= $vencidas_count > 1 ? 's' : '' ?>
        </div>
        <div class="sidebar-alert-sub">Descarte pendente</div>
    </a>
    <?php elseif ($vencendo_count > 0): ?>
    <a class="sidebar-alert" href="<?= $B ?>/home#alertas">
        <div class="sidebar-alert-title">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <?= $vencendo_count ?> bolsa<?= $vencendo_count > 1 ? 's' : '' ?> próxima<?= $vencendo_count > 1 ? 's' : '' ?> do vencimento
        </div>
        <div class="sidebar-alert-sub">Nos próximos <?= DIAS_ALERTA_VENCIMENTO ?> dias</div>
    </a>
    <?php endif; ?>

    <!-- Usuário -->
    <div class="sidebar-user">
        <div class="sidebar-user-avatar"><?= htmlspecialchars($iniciais) ?></div>
        <div style="min-width:0;">
            <div class="sidebar-user-name"><?= $nome ?></div>
            <div class="sidebar-user-role"><?= ucfirst($role) ?></div>
        </div>
        <button type="button" id="logout" class="sidebar-user-logout" title="Sair" aria-label="Sair">
            <i class="bi bi-box-arrow-right"></i>
        </button>
    </div>

</aside>
<div class="sidebar-backdrop" id="sidebar-backdrop"></div>

<!-- ── Main area ───────────────────────────────────────────── -->
<div class="app-main">

    <!-- Topbar -->
    <header class="app-topbar">
        <button type="button" class="topbar-icon-btn topbar-menu-btn" id="btn-menu"
                aria-label="Abrir menu" aria-controls="app-sidebar" aria-expanded="false">
            <i class="bi bi-list"></i>
        </button>

        <div class="topbar-title">
            <h1><?= htmlspecialchars($page_title) ?></h1>
            <?php if ($page_subtitle): ?>
                <p><?= htmlspecialchars($page_subtitle) ?></p>
            <?php endif; ?>
        </div>

        <!-- Ícones -->
        <div class="topbar-actions">
            <button type="button" id="btn-tema" class="topbar-icon-btn" title="Modo escuro" aria-label="Alternar tema">
                <i class="bi bi-moon"></i>
            </button>
            <a href="<?= $B ?>/home#alertas"
               class="topbar-icon-btn <?= $alertas_count > 0 ? 'topbar-notif-badge' : '' ?>"
               title="<?= $alertas_count > 0 ? $alertas_count . ' alerta(s) de validade' : 'Sem alertas' ?>"
               aria-label="Alertas">
                <i class="bi bi-bell"></i>
            </a>
        </div>
    </header>

<!-- app-content aberto pela página -->
