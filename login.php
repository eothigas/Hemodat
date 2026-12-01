<?php
require_once __DIR__ . '/includes/functions/config.php';

// Já logado → dashboard
if (!empty($_SESSION['usuario_logado'])) {
    header('Location: ' . BASE_URL . '/home');
    exit;
}

$titulo     = 'HEMODAT - Login';
$body_class = 'login-page';
require_once __DIR__ . '/includes/other/header.php';
?>

<main class="login-shell">

    <!-- ── Painel da marca ─────────────────────────────────────── -->
    <section class="login-hero" aria-hidden="true">
        <div class="login-hero-glow"></div>
        <div class="login-hero-grid"></div>

        <div class="login-hero-top">
            <?= svg_logo('logo-white.svg', 'login-hero-logo', '') ?>
        </div>

        <div class="login-hero-center">
            <?= svg_logo('mark.svg', 'login-mark', '', true) ?>

            <h2 class="login-hero-title">Cada bolsa conta.</h2>
            <p class="login-hero-sub">
                Controle de estoque de sangue com rastreio de validade,
                alertas automáticos e relatórios em um só lugar.
            </p>

            <ul class="login-hero-features">
                <li><i class="bi bi-activity"></i><span>Estoque em tempo real</span></li>
                <li><i class="bi bi-hourglass-split"></i><span>Alertas de validade</span></li>
                <li><i class="bi bi-file-earmark-bar-graph"></i><span>Relatórios em PDF</span></li>
                <li><i class="bi bi-shield-lock"></i><span>Acesso por perfil</span></li>
            </ul>
        </div>

        <div class="login-hero-foot">
            © <?= date('Y') ?> HEMODAT · Gestão de estoque de sangue
        </div>
    </section>

    <!-- ── Painel do formulário ────────────────────────────────── -->
    <section class="login-panel">

        <button type="button" id="btn-tema" class="login-theme-btn" title="Modo escuro" aria-label="Alternar tema">
            <i class="bi bi-moon"></i>
        </button>

        <div class="login-box">

            <div class="login-box-logo">
                <?= svg_logo('logo.svg', 'login-logo-mobile') ?>
            </div>

            <header class="login-box-header">
                <span class="login-eyebrow"><span class="login-eyebrow-dot"></span>Sistema restrito</span>
                <h1>Bem-vindo de volta</h1>
                <p>Entre com suas credenciais para acessar o painel.</p>
            </header>

            <div id="login-erro" class="login-alert d-none" role="alert">
                <i class="bi bi-exclamation-circle-fill"></i>
                <span></span>
            </div>

            <form id="login" class="login-form" method="post" novalidate
                  action="<?= BASE_URL ?>/includes/actions/auth.php?action=login">

                <div class="login-field">
                    <label for="email">E-mail</label>
                    <div class="input-icon">
                        <i class="bi bi-envelope"></i>
                        <input type="email" id="email" name="email"
                               class="form-control form-control-lg"
                               placeholder="seu@email.com"
                               autocomplete="username" autofocus required>
                    </div>
                </div>

                <div class="login-field">
                    <div class="d-flex justify-content-between align-items-baseline">
                        <label for="senha">Senha</label>
                        <a href="<?= BASE_URL ?>/forgot_password" class="forgot-link mt-0">Esqueci minha senha</a>
                    </div>
                    <div class="input-icon input-icon--password">
                        <i class="bi bi-lock"></i>
                        <input type="password" id="senha" name="senha"
                               class="form-control form-control-lg"
                               placeholder="••••••••••"
                               autocomplete="current-password" required>
                        <button type="button" class="pwd-toggle" aria-label="Mostrar senha" aria-controls="senha">
                            <i class="bi bi-eye"></i>
                        </button>
                    </div>
                    <small id="caps-aviso" class="login-caps d-none">
                        <i class="bi bi-capslock-fill"></i> Caps Lock ativado
                    </small>
                </div>

                <button type="submit" id="logar" class="btn btn-primary btn-lg w-100 login-submit">
                    <span class="login-submit-label">Entrar</span>
                    <i class="bi bi-arrow-right login-submit-icon"></i>
                    <span class="spinner-border spinner-border-sm d-none" aria-hidden="true"></span>
                </button>
            </form>

            <p class="login-note">
                <i class="bi bi-info-circle"></i>
                Contas são criadas pelo administrador do sistema.
            </p>
        </div>
    </section>
</main>

<script src="<?= BASE_URL ?>/assets/js/custom/login.js"></script>
</body>
</html>
