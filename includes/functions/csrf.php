<?php
/**
 * csrf.php - Geração e validação de tokens CSRF.
 * GET  /includes/functions/csrf.php → retorna {'token':'<hex>'}
 */

require_once __DIR__ . '/config.php';

function csrf_generate(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_validate(): void {
    $token  = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    $stored = $_SESSION['csrf_token'] ?? '';

    if (empty($token) || empty($stored) || !hash_equals($stored, $token)) {
        header('Content-Type: application/json');
        http_response_code(403);
        echo json_encode(['status' => 'error', 'message' => 'Token de segurança inválido. Recarregue a página.']);
        exit;
    }
}

// Endpoint GET: retorna token apenas quando csrf.php é acessado diretamente
if ($_SERVER['REQUEST_METHOD'] === 'GET' &&
    realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    echo json_encode(['token' => csrf_generate()]);
    exit;
}
