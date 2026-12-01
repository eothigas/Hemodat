<?php
require_once __DIR__ . '/includes/functions/config.php';
require_auth();

if (($_SESSION['usuario_role'] ?? '') !== 'admin') {
    header('Location: ' . BASE_URL . '/home');
    exit;
}

$titulo        = 'HEMODAT - Configurações';
$body_class    = 'dashboard-page';
require_once __DIR__ . '/includes/other/header.php';

$active        = 'admin';
$page_title    = 'Configurações';
$page_subtitle = 'Usuários e parâmetros do sistema';
require_once __DIR__ . '/includes/other/sidebar.php';
?>

<div class="page">
    <div class="page-head">
        <div>
            <h1>Configurações</h1>
            <p>Usuários e parâmetros do sistema.</p>
        </div>
    </div>

    <div class="tabs" id="admin-tabs" role="tablist">
        <button type="button" class="tab active" data-tab="usuarios" role="tab" aria-selected="true" aria-controls="tab-usuarios">Usuários</button>
        <button type="button" class="tab" data-tab="estoque" role="tab" aria-selected="false" aria-controls="tab-estoque">Estoque mínimo</button>
    </div>

    <!-- ── Aba Usuários ─────────────────────────────────────── -->
    <div class="card" id="tab-usuarios" data-panel>
        <div class="card-head"><div><h3>Usuários</h3><div class="ch-sub">Cadastre usuários e altere as permissões de acesso</div></div></div>

        <form id="form-novo-usuario" class="card-pad" autocomplete="off">
            <div class="row" style="gap:10px; flex-wrap:wrap; align-items:flex-end;">
                <label class="field" style="flex:1 1 160px;">
                    <span class="field-lbl">Nome</span>
                    <span class="input-wrap">
                        <span class="input-ic"><?= icon('user', ['size' => 16]) ?></span>
                        <input type="text" name="nome" maxlength="50" required>
                    </span>
                </label>
                <label class="field" style="flex:1 1 200px;">
                    <span class="field-lbl">E-mail</span>
                    <span class="input-wrap">
                        <span class="input-ic"><?= icon('mail', ['size' => 16]) ?></span>
                        <input type="email" name="email" required>
                    </span>
                </label>
                <label class="field" style="flex:1 1 160px;">
                    <span class="field-lbl">Senha inicial</span>
                    <span class="input-wrap">
                        <span class="input-ic"><?= icon('lock', ['size' => 16]) ?></span>
                        <input type="password" name="senha" minlength="<?= SENHA_MIN ?>" autocomplete="new-password" required>
                    </span>
                </label>
                <label class="field" style="flex:0 1 140px;">
                    <span class="field-lbl">Permissão</span>
                    <span class="input-wrap">
                        <select name="role">
                            <option value="operador">Operador</option>
                            <option value="admin">Admin</option>
                        </select>
                    </span>
                </label>
                <button type="submit" class="btn btn-primary">
                    <?= icon('plus', ['size' => 16]) ?>
                    Adicionar
                </button>
            </div>
        </form>

        <div class="tbl-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>E-mail</th>
                        <th>Permissão</th>
                        <th style="width:200px; text-align:right;">Ações</th>
                    </tr>
                </thead>
                <tbody id="usuarios-body">
                    <tr><td colspan="4" class="text-center small muted" style="padding:24px;">Carregando…</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- ── Aba Estoque Mínimo ───────────────────────────────── -->
    <div class="card d-none" id="tab-estoque" data-panel>
        <div class="card-head"><div><h3>Estoque mínimo</h3><div class="ch-sub">Limite (em litros) abaixo do qual um alerta é exibido no dashboard. Use 0 para desativar o alerta de um tipo.</div></div></div>
        <form id="form-estoque-min" class="card-pad">
            <div class="grid grid-4" id="estoque-min-campos">
                <div class="small muted">Carregando…</div>
            </div>
            <div class="row" style="justify-content:flex-end; margin-top:20px;">
                <button type="submit" class="btn btn-primary">
                    <?= icon('check', ['size' => 16]) ?>
                    Salvar
                </button>
            </div>
        </form>
    </div>

</div><!-- /page -->
</div><!-- /main -->
</div><!-- /app -->

<script src="<?= BASE_URL ?>/assets/js/padrao/app.js"></script>
<script src="<?= BASE_URL ?>/assets/js/custom/admin.js"></script>
</body>
</html>
