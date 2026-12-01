<?php
/**
 * senha.php - Actions de recuperação e alteração de senha.
 * Rota via ?action=recuperar | validar | alterar
 *
 * Estado do fluxo fica em chaves próprias da sessão (reset_*), separadas da
 * sessão de login. A troca de senha só é liberada após validar o código.
 */

require_once __DIR__ . '/../functions/config.php';
require_once __DIR__ . '/../functions/csrf.php';

header('Content-Type: application/json');
header('Cache-Control: no-store');

const RESET_COOLDOWN_SEG = 60;

$action = $_GET['action'] ?? $_POST['action'] ?? '';

switch ($action) {
    case 'recuperar': action_recuperar(); break;
    case 'validar':   action_validar();   break;
    case 'alterar':   action_alterar();   break;
    default:
        json_out(['status' => 'error', 'message' => 'Ação inválida.'], 400);
}

// ─── Handlers ────────────────────────────────────────────────────────────────

function reset_limpar(): void {
    unset($_SESSION['reset_email'], $_SESSION['reset_validado'], $_SESSION['reset_tentativas']);
}

function action_recuperar(): void {
    requer_post();
    csrf_validate();

    $usuario = trim($_POST['usuario'] ?? '');
    $email   = trim($_POST['email']   ?? '');

    if ($usuario === '' || $email === '') {
        json_out(['status' => 'error', 'message' => 'Por favor, preencha todos os campos!']);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        json_out(['status' => 'error', 'message' => 'E-mail inválido.']);
    }

    $ultimo = $_SESSION['reset_ultimo_envio'] ?? 0;
    if (time() - $ultimo < RESET_COOLDOWN_SEG) {
        $falta = RESET_COOLDOWN_SEG - (time() - $ultimo);
        json_out(['status' => 'error', 'message' => "Aguarde {$falta}s para solicitar um novo código."], 429);
    }
    $_SESSION['reset_ultimo_envio'] = time();

    reset_limpar();
    $_SESSION['reset_email']      = $email;
    $_SESSION['reset_tentativas'] = 0;

    // Resposta genérica: não revela se usuário/e-mail existem
    $resposta = [
        'status'  => 'success',
        'message' => 'Se os dados estiverem corretos, você receberá um código por e-mail.',
    ];

    $pdo  = db_connect();
    $stmt = $pdo->prepare("SELECT nome FROM usuarios WHERE nome = :usuario AND email = :email LIMIT 1");
    $stmt->execute([':usuario' => $usuario, ':email' => $email]);
    $row = $stmt->fetch();
    if (!$row) {
        json_out($resposta);
    }

    $codigo = strtoupper(bin2hex(random_bytes(4)));
    $pdo->prepare("DELETE FROM recuperar_senha WHERE email = :email")->execute([':email' => $email]);
    $pdo->prepare(
        "INSERT INTO recuperar_senha (usuario, email, codigo, criado_em) VALUES (:usuario, :email, :codigo, NOW())"
    )->execute([':usuario' => $row['nome'], ':email' => $email, ':codigo' => $codigo]);

    // Em ambiente local mail() não envia — expõe código no JSON para testes
    if (IS_LOCAL) {
        $resposta['debug'] = "[LOCAL] Código: $codigo";
        json_out($resposta);
    }

    if (!enviar_email_codigo($email, $row['nome'], $codigo)) {
        error_log('[Hemodat] Falha mail() recuperação para ' . $email);
        json_out(['status' => 'error', 'message' => 'Erro ao enviar o e-mail. Tente novamente.']);
    }
    json_out($resposta);
}

function action_validar(): void {
    requer_post();
    csrf_validate();

    $email = $_SESSION['reset_email'] ?? '';
    if ($email === '') {
        json_out(['status' => 'error', 'message' => 'Sessão expirada. Solicite um novo código.']);
    }

    $tentativas = ($_SESSION['reset_tentativas'] ?? 0) + 1;
    $_SESSION['reset_tentativas'] = $tentativas;
    if ($tentativas > RESET_MAX_TENTATIVAS) {
        db_connect()->prepare("DELETE FROM recuperar_senha WHERE email = :email")->execute([':email' => $email]);
        reset_limpar();
        json_out(['status' => 'error', 'message' => 'Muitas tentativas. Solicite um novo código.'], 429);
    }

    $codigo = strtoupper(trim($_POST['code'] ?? ''));
    if ($codigo === '') {
        json_out(['status' => 'error', 'message' => 'Por favor, insira o código.']);
    }

    // TTL verificado no SQL — elimina mismatch de timezone PHP vs MySQL
    $stmt = db_connect()->prepare(
        "SELECT id FROM recuperar_senha
         WHERE email = :email
           AND codigo = :codigo
           AND criado_em >= NOW() - INTERVAL :ttl MINUTE
         LIMIT 1"
    );
    $stmt->bindValue(':email',  $email);
    $stmt->bindValue(':codigo', $codigo);
    $stmt->bindValue(':ttl',    RESET_CODE_TTL, PDO::PARAM_INT);
    $stmt->execute();

    if (!$stmt->fetch()) {
        json_out(['status' => 'error', 'message' => 'Código inválido ou expirado.']);
    }

    db_connect()->prepare("DELETE FROM recuperar_senha WHERE email = :email")->execute([':email' => $email]);
    $_SESSION['reset_validado'] = time();
    json_out(['status' => 'success', 'message' => 'Código validado!']);
}

function action_alterar(): void {
    requer_post();
    csrf_validate();

    $email    = $_SESSION['reset_email']    ?? '';
    $validado = $_SESSION['reset_validado'] ?? 0;

    // Só permite troca após validação do código, dentro do TTL
    if ($email === '' || !$validado || time() - $validado > RESET_CODE_TTL * 60) {
        reset_limpar();
        json_out(['status' => 'error', 'message' => 'Sessão expirada. Refaça a recuperação.'], 403);
    }

    $senha        = $_POST['senha']         ?? '';
    $confirmSenha = $_POST['confirm-senha'] ?? '';

    if ($senha === '' || $confirmSenha === '') {
        json_out(['status' => 'error', 'message' => 'Por favor, preencha todos os campos.']);
    }
    if ($senha !== $confirmSenha) {
        json_out(['status' => 'error', 'message' => 'As senhas não coincidem.']);
    }
    if (mb_strlen($senha) < SENHA_MIN) {
        json_out(['status' => 'error', 'message' => 'A senha deve ter pelo menos ' . SENHA_MIN . ' caracteres.']);
    }

    db_connect()->prepare("UPDATE usuarios SET senha = :senha WHERE email = :email")
        ->execute([':senha' => password_hash($senha, PASSWORD_DEFAULT), ':email' => $email]);

    reset_limpar();
    // Encerra qualquer login ativo nesta sessão
    unset($_SESSION['usuario_logado'], $_SESSION['usuario_id'], $_SESSION['usuario_email'],
          $_SESSION['usuario_nome'], $_SESSION['usuario_role']);
    session_regenerate_id(true);

    json_out([
        'status'   => 'success',
        'message'  => 'Senha alterada! Faça login novamente.',
        'redirect' => BASE_URL . '/login',
    ]);
}

// ─── E-mail ──────────────────────────────────────────────────────────────────

function enviar_email_codigo(string $email, string $usuario, string $codigo): bool {
    $nome    = htmlspecialchars($usuario, ENT_QUOTES, 'UTF-8');
    $ttl     = RESET_CODE_TTL;
    $ano     = date('Y');
    $subject = mb_encode_mimeheader('Código de Recuperação de Senha — Hemodat', 'UTF-8', 'B', "\r\n");

    $message = <<<HTML
<!DOCTYPE html>
<html lang="pt-BR">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>
<body style="margin:0;padding:0;background:#F1F5F9;font-family:'Segoe UI',Arial,sans-serif;">
  <table width="100%" cellpadding="0" cellspacing="0" style="padding:40px 0;">
    <tr><td align="center">
      <table width="520" cellpadding="0" cellspacing="0"
             style="background:#fff;border-radius:12px;box-shadow:0 2px 16px rgba(0,0,0,.08);overflow:hidden;">
        <tr>
          <td style="background:#DC2626;padding:28px 40px;text-align:center;">
            <span style="font-size:22px;font-weight:700;color:#fff;letter-spacing:1px;">HEMODAT</span>
          </td>
        </tr>
        <tr>
          <td style="padding:36px 40px;">
            <p style="margin:0 0 12px;font-size:16px;color:#1E293B;">Olá, <strong>{$nome}</strong>!</p>
            <p style="margin:0 0 24px;font-size:14px;color:#475569;line-height:1.6;">
              Recebemos uma solicitação de recuperação de senha para a sua conta no Hemodat.
              Use o código abaixo para continuar:
            </p>
            <div style="text-align:center;margin:0 0 24px;">
              <span style="display:inline-block;background:#FEF2F2;border:2px dashed #DC2626;
                           border-radius:10px;padding:18px 40px;font-size:34px;font-weight:700;
                           letter-spacing:8px;color:#DC2626;">{$codigo}</span>
            </div>
            <p style="margin:0 0 8px;font-size:13px;color:#94A3B8;text-align:center;">
              Este código expira em <strong>{$ttl} minutos</strong>.
            </p>
            <hr style="border:none;border-top:1px solid #E2E8F0;margin:24px 0;">
            <p style="margin:0;font-size:12px;color:#94A3B8;line-height:1.6;">
              Se você não solicitou a recuperação de senha, ignore este e-mail.
              Sua senha permanece inalterada.
            </p>
          </td>
        </tr>
        <tr>
          <td style="background:#F8FAFC;padding:16px 40px;text-align:center;border-top:1px solid #E2E8F0;">
            <p style="margin:0;font-size:11px;color:#94A3B8;">
              © {$ano} Hemodat &nbsp;·&nbsp;
              <a href="mailto:suporte@hemodatgp.com" style="color:#DC2626;text-decoration:none;">suporte@hemodatgp.com</a>
            </p>
          </td>
        </tr>
      </table>
    </td></tr>
  </table>
</body>
</html>
HTML;

    $headers  = "From: Hemodat <noreply@hemodatgp.com>\r\nReply-To: suporte@hemodatgp.com\r\n";
    $headers .= "MIME-Version: 1.0\r\nContent-Type: text/html; charset=UTF-8\r\n";

    return mail($email, $subject, $message, $headers);
}
