<?php
// index.php - raiz: encaminha para o dashboard ou login.
require_once __DIR__ . '/includes/functions/config.php';
header('Location: ' . BASE_URL . (!empty($_SESSION['usuario_logado']) ? '/home' : '/login'));
exit;
