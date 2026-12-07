<?php
declare(strict_types=1);

$local = __DIR__ . '/../config.local.php';
$GLOBALS['cfg'] = is_file($local) ? require $local : require __DIR__ . '/../config.example.php';

date_default_timezone_set('America/Sao_Paulo');
function cfg(string $k) { return $GLOBALS['cfg'][$k] ?? null; }
function h($v): string { return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

require __DIR__ . '/Http.php';
require __DIR__ . '/Firebase.php';
require __DIR__ . '/Auth.php';

session_name(cfg('session_name') ?: 'idle_admin');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict',
    'secure' => !empty($_SERVER['HTTPS'])]);
session_start();

function csrf(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); exit('Requisição inválida (CSRF).');
    }
}
function flash(?string $msg = null, string $tipo = 'ok') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $tipo]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function redirect(string $to): never { header('Location: ' . $to); exit; }
function db(): Firebase { static $f = null; return $f ??= new Firebase(cfg('project_id'), cfg('service_account_path'), cfg('database_url')); }
function ts(?int $ms): string { return $ms ? date('d/m/Y H:i', intdiv($ms, 1000)) : '—'; }
