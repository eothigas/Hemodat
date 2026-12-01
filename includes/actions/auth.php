<?php
/**
 * auth.php - Actions de autenticação e gestão de usuários.
 * Rota via ?action=login | logout | session | listar_usuarios | cadastro |
 *                 alterar_role | remover_usuario | salvar_estoque_min
 */

require_once __DIR__ . '/../functions/config.php';
require_once __DIR__ . '/../functions/csrf.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

const LOGIN_MAX_TENTATIVAS = 5;
const LOGIN_BLOQUEIO_SEG   = 300;

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'login':              action_login();              break;
    case 'logout':             action_logout();             break;
    case 'session':            action_session();            break;
    case 'listar_usuarios':    action_listar_usuarios();    break;
    case 'cadastro':           action_cadastro();           break;
    case 'alterar_role':       action_alterar_role();       break;
    case 'remover_usuario':    action_remover_usuario();    break;
    case 'salvar_estoque_min': action_salvar_estoque_min(); break;
    default:
        json_out(['status' => 'error', 'message' => 'Ação inválida.'], 400);
}

// ─── Login / sessão ──────────────────────────────────────────────────────────

function action_login(): void {
    requer_post();
    csrf_validate();

    // Rate limit simples por sessão
    $bloq = $_SESSION['login_bloqueado_ate'] ?? 0;
    if ($bloq > time()) {
        $min = (int) ceil(($bloq - time()) / 60);
        json_out(['status' => 'error', 'message' => "Muitas tentativas. Tente novamente em {$min} min."], 429);
    }

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        json_out(['status' => 'error', 'message' => 'Por favor, preencha todos os campos!']);
    }

    $pdo  = db_connect();
    $stmt = $pdo->prepare("SELECT id, nome, email, senha, role FROM usuarios WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch();

    if (!$usuario || !password_verify($senha, $usuario['senha'])) {
        $_SESSION['login_falhas'] = ($_SESSION['login_falhas'] ?? 0) + 1;
        if ($_SESSION['login_falhas'] >= LOGIN_MAX_TENTATIVAS) {
            $_SESSION['login_bloqueado_ate'] = time() + LOGIN_BLOQUEIO_SEG;
            $_SESSION['login_falhas'] = 0;
        }
        json_out(['status' => 'error', 'message' => 'Email ou senha incorretos. Tente novamente!']);
    }

    // Rehash transparente se o algoritmo padrão mudou
    if (password_needs_rehash($usuario['senha'], PASSWORD_DEFAULT)) {
        $pdo->prepare("UPDATE usuarios SET senha = :s WHERE id = :id")
            ->execute([':s' => password_hash($senha, PASSWORD_DEFAULT), ':id' => $usuario['id']]);
    }

    // Previne session fixation
    session_regenerate_id(true);
    unset($_SESSION['login_falhas'], $_SESSION['login_bloqueado_ate'], $_SESSION['csrf_token']);

    $_SESSION['usuario_id']     = (int) $usuario['id'];
    $_SESSION['usuario_email']  = $usuario['email'];
    $_SESSION['usuario_nome']   = $usuario['nome'];
    $_SESSION['usuario_role']   = $usuario['role'] ?? 'operador';
    $_SESSION['usuario_logado'] = true;

    json_out([
        'status'   => 'success',
        'message'  => 'Login bem-sucedido!',
        'redirect' => BASE_URL . '/home',
    ]);
}

function action_logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    json_out(['status' => 'success', 'message' => 'Sessão encerrada.']);
}

function action_session(): void {
    if (!empty($_SESSION['usuario_logado']) && $_SESSION['usuario_logado'] === true) {
        json_out([
            'status'         => 'success',
            'usuario_logado' => true,
            'nome'           => $_SESSION['usuario_nome'] ?? '',
            'role'           => $_SESSION['usuario_role'] ?? 'operador',
        ]);
    }
    json_out(['status' => 'error', 'usuario_logado' => false, 'message' => 'Nenhum usuário logado.']);
}

// ─── Gestão de usuários (admin) ──────────────────────────────────────────────

function action_listar_usuarios(): void {
    requer_admin();
    $rows = db_connect()->query("SELECT id, nome, email, role FROM usuarios ORDER BY nome")->fetchAll();
    foreach ($rows as &$r) {
        $r['id']    = (int) $r['id'];
        $r['voce']  = $r['id'] === (int) $_SESSION['usuario_id'];
    }
    json_out($rows);
}

function action_cadastro(): void {
    requer_admin();
    requer_post();
    csrf_validate();

    $nome  = trim($_POST['nome']  ?? '');
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';
    $role  = $_POST['role']  ?? 'operador';

    if ($nome === '' || $email === '' || $senha === '') {
        json_out(['status' => 'error', 'message' => 'Por favor, preencha todos os campos!']);
    }
    if (mb_strlen($nome) > 50) {
        json_out(['status' => 'error', 'message' => 'Nome deve ter no máximo 50 caracteres.']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['status' => 'error', 'message' => 'E-mail inválido.']);
    }
    if (mb_strlen($senha) < SENHA_MIN) {
        json_out(['status' => 'error', 'message' => 'A senha deve ter pelo menos ' . SENHA_MIN . ' caracteres.']);
    }
    if (!in_array($role, ['admin', 'operador'], true)) {
        $role = 'operador';
    }

    $pdo  = db_connect();
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE email = :email LIMIT 1");
    $stmt->execute([':email' => $email]);
    if ($stmt->fetch()) {
        json_out(['status' => 'error', 'message' => 'O e-mail informado já está cadastrado.']);
    }

    $pdo->prepare("INSERT INTO usuarios (nome, email, senha, role) VALUES (:nome, :email, :senha, :role)")
        ->execute([
            ':nome'  => $nome,
            ':email' => $email,
            ':senha' => password_hash($senha, PASSWORD_DEFAULT),
            ':role'  => $role,
        ]);

    json_out(['status' => 'success', 'message' => 'Usuário cadastrado com sucesso!']);
}

function action_alterar_role(): void {
    requer_admin();
    requer_post();
    csrf_validate();

    $id   = (int) ($_POST['id'] ?? 0);
    $role = trim($_POST['role'] ?? '');

    if (!in_array($role, ['admin', 'operador'], true)) {
        json_out(['status' => 'error', 'message' => 'Permissão inválida.']);
    }
    if ($id === (int) $_SESSION['usuario_id']) {
        json_out(['status' => 'error', 'message' => 'Não é possível alterar sua própria permissão.']);
    }

    db_connect()->prepare("UPDATE usuarios SET role = :role WHERE id = :id")
        ->execute([':role' => $role, ':id' => $id]);
    json_out(['status' => 'success', 'message' => 'Permissão atualizada.']);
}

function action_remover_usuario(): void {
    requer_admin();
    requer_post();
    csrf_validate();

    $id = (int) ($_POST['id'] ?? 0);
    if ($id === (int) $_SESSION['usuario_id']) {
        json_out(['status' => 'error', 'message' => 'Não é possível remover a própria conta.']);
    }

    $stmt = db_connect()->prepare("DELETE FROM usuarios WHERE id = :id");
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() === 0) {
        json_out(['status' => 'error', 'message' => 'Usuário não encontrado.']);
    }
    json_out(['status' => 'success', 'message' => 'Usuário removido.']);
}

// ─── Parâmetros (admin) ──────────────────────────────────────────────────────

function action_salvar_estoque_min(): void {
    requer_admin();
    requer_post();
    csrf_validate();

    $minimos = $_POST['minimos'] ?? [];
    if (!is_array($minimos)) {
        json_out(['status' => 'error', 'message' => 'Dados inválidos.']);
    }

    $stmt = db_connect()->prepare(
        "INSERT INTO estoque_minimo (tipo_sanguineo, minimo_litros)
         VALUES (:tipo, :min)
         ON DUPLICATE KEY UPDATE minimo_litros = VALUES(minimo_litros)"
    );

    foreach ($minimos as $tipo => $min) {
        if (!in_array($tipo, TIPOS_VALIDOS, true)) continue;
        $stmt->execute([':tipo' => $tipo, ':min' => max(0, round((float) $min, 2))]);
    }

    json_out(['status' => 'success', 'message' => 'Configurações salvas.']);
}
