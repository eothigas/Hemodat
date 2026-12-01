<?php
/**
 * config.php - Configuração central da aplicação Hemodat.
 */

// Fixa timezone da aplicação independente do php.ini do host (produção/local
// podem divergir, ex: servidor em UTC/Europa vs operação no Brasil) — evita
// que date()/DateTime "hoje" fique horas à frente do horário real e rejeite
// datas válidas (ex: saída de bolsa "hoje" perto da meia-noite).
date_default_timezone_set('America/Sao_Paulo');

// ─── URLs / ambiente ─────────────────────────────────────────────────────────
define('BASE_URL_LOCAL',  'http://localhost/_Pessoal/Hemodat');
define('BASE_URL_ONLINE', 'https://hemodatgp.com');

// Detecção automática de ambiente por hostname
$_host = $_SERVER['HTTP_HOST'] ?? 'localhost';
define('IS_LOCAL',  in_array($_host, ['localhost', '127.0.0.1'], true));
define('BASE_URL',  IS_LOCAL ? BASE_URL_LOCAL : BASE_URL_ONLINE);

// ─── Erros: nunca expor stack trace/paths em produção ────────────────────────
if (!IS_LOCAL) {
    ini_set('display_errors', '0');
}
set_exception_handler(function (Throwable $e): void {
    error_log('[Hemodat] ' . $e::class . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    $isApi = str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/includes/');
    if ($isApi) {
        if (!headers_sent()) header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Erro interno. Tente novamente.']);
    } else {
        echo 'Erro interno. Tente novamente mais tarde.';
    }
});

// ─── Sessão (cookie endurecido) ──────────────────────────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    // Nome próprio: evita colisão com outros apps no mesmo host (PHPSESSID path=/)
    session_name('HEMODAT_SID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !IS_LOCAL,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Protege página: redireciona para login se não estiver autenticado.
 * Chame no topo de qualquer página que exija login (após include config.php).
 */
function require_auth(): void {
    if (empty($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}

// ─── Banco de dados (local × produção) ───────────────────────────────────────
// Credenciais de produção ficam em secrets.php (fora do git).
// Copie secrets.example.php → secrets.php e preencha.
$_secrets = is_file(__DIR__ . '/secrets.php') ? require __DIR__ . '/secrets.php' : [];
$_db      = $_secrets[IS_LOCAL ? 'local' : 'producao'] ?? [];

define('DB_HOST',    $_db['host'] ?? 'localhost');
define('DB_NAME',    $_db['name'] ?? 'efegduik_gphemodat');
define('DB_USER',    $_db['user'] ?? 'root');
define('DB_PASS',    $_db['pass'] ?? '');
define('DB_CHARSET', 'utf8mb4');
unset($_secrets, $_db);

// ─── Constantes de negócio ───────────────────────────────────────────────────
// Tipos sanguíneos aceitos (whitelist)
define('TIPOS_VALIDOS', ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-']);

// TTL do código de recuperação de senha (em minutos)
define('RESET_CODE_TTL', 15);

// Tentativas máximas de validação do código de recuperação
define('RESET_MAX_TENTATIVAS', 5);

// Dias de antecedência para alerta de vencimento de bolsas
define('DIAS_ALERTA_VENCIMENTO', 7);

// Tamanho mínimo de senha
define('SENHA_MIN', 9);

/**
 * Cria e retorna uma conexão PDO (singleton por request).
 * Em caso de falha, emite JSON de erro e encerra.
 */
function db_connect(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    try {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        return $pdo;
    } catch (PDOException $e) {
        error_log('[Hemodat] DB: ' . $e->getMessage());
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Erro ao conectar ao banco de dados.']);
        exit;
    }
}

/**
 * Converte DD/MM/AAAA em DateTime estrito (rejeita 31/02 etc). Retorna null se inválida.
 */
function parse_data_br(string $s): ?DateTime {
    $d = DateTime::createFromFormat('!d/m/Y', $s);
    return ($d && $d->format('d/m/Y') === $s) ? $d : null;
}

/**
 * Retorna um SVG de imagens/logo/ para uso inline (herda fonte/cor da página).
 *  - fill #0F172A vira currentColor (texto segue o tema)
 *  - $linhas = true adiciona --row em cada <rect> (animação "enchendo a gota")
 */
function svg_logo(string $arquivo, string $classe, string $label = 'HEMODAT', bool $linhas = false): string {
    $svg = @file_get_contents(__DIR__ . '/../../imagens/logo/' . basename($arquivo));
    if (!$svg) return '<span class="' . htmlspecialchars($classe) . '">HEMODAT</span>';
    $svg = preg_replace('/^<\?xml[^>]*>\s*/', '', $svg);
    $svg = preg_replace('/<title>.*?<\/title>\s*/s', '', $svg);
    $svg = str_replace('fill="#0F172A"', 'fill="currentColor"', $svg);
    if ($linhas) {
        $svg = preg_replace_callback('/<rect ([^>]*?)y="([\d.]+)"/', fn($m) =>
            '<rect style="--row:' . (int) round((float) $m[2] / 2.5) . '" ' . $m[1] . 'y="' . $m[2] . '"', $svg);
    }
    $attrs = 'class="' . htmlspecialchars($classe) . '" ' .
             ($label === '' ? 'aria-hidden="true" focusable="false"' : 'role="img" aria-label="' . htmlspecialchars($label) . '"');
    return preg_replace('/<svg /', '<svg ' . $attrs . ' ', $svg, 1);
}

/** Resposta JSON + exit. */
function json_out(array $data, int $code = 200): never {
    http_response_code($code);
    echo json_encode($data);
    exit;
}

/** Exige sessão autenticada em endpoints AJAX. */
function requer_sessao(): void {
    if (empty($_SESSION['usuario_logado']) || $_SESSION['usuario_logado'] !== true) {
        json_out(['status' => 'error', 'message' => 'Sessão inválida.'], 401);
    }
}

/** Exige papel admin em endpoints AJAX. */
function requer_admin(): void {
    requer_sessao();
    if (($_SESSION['usuario_role'] ?? '') !== 'admin') {
        json_out(['status' => 'error', 'message' => 'Acesso negado.'], 403);
    }
}

/** Exige método POST. */
function requer_post(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        json_out(['status' => 'error', 'message' => 'Método inválido.'], 405);
    }
}
