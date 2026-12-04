<?php
require_once __DIR__ . '/icons.php';
// Shared request setup. Operational details are logged, never printed to customers.
ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);
date_default_timezone_set('Asia/Manila');
ob_start();
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function formatPeso($amount): string { return '₱' . number_format((float)$amount, 2); }
function inputText(array $input, string $key): string { return isset($input[$key]) && is_string($input[$key]) ? trim($input[$key]) : ''; }
function redirect(string $route): never { header('Location: ' . $route, true, 303); exit; }
function friendlyError(int $status, string $title, string $message): never {
    while (ob_get_level()) ob_end_clean();
    http_response_code($status);
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.h($title).' | PizzaHub</title><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@75..100,400..800&display=swap"><link rel="stylesheet" href="/css/style.css?v=dark-4"></head><body><main class="error-shell"><a class="brand" href="/index.php"><img class="brand-logo" src="/images/Icon.png?v=2" alt="PizzaHub"><strong>PizzaHub</strong></a><div class="empty-state"><span class="eyebrow">A little interruption</span><h1>'.h($title).'</h1><p>'.h($message).'</p><a class="btn btn-primary" href="/index.php">Back to Home</a></div></main></body></html>';
    exit;
}
set_exception_handler(function(Throwable $error): void {
    error_log((string)$error);
    friendlyError(503, 'We’ll be right back.', 'Something went wrong. Please try again in a moment.');
});
set_error_handler(function(int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) return false;
    throw new ErrorException($message, 0, $severity, $file, $line);
});
register_shutdown_function(function(): void {
    $error=error_get_last();
    if ($error && in_array($error['type'], [E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR], true)) {
        error_log(json_encode($error));
        friendlyError(500, 'Something went wrong.', 'Please try again in a moment.');
    }
});
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) $_SESSION['cart']=[];
if (empty($_SESSION['csrf_token'])) $_SESSION['csrf_token']=bin2hex(random_bytes(32));
function csrfField(): string { return '<input type="hidden" name="csrf_token" value="'.h($_SESSION['csrf_token']).'">'; }
function verifyCsrf(): void {
    if (!hash_equals($_SESSION['csrf_token'], inputText($_POST, 'csrf_token'))) {
        friendlyError(403, 'Please refresh this page.', 'This form is no longer current. Go back, refresh, and try again.');
    }
}
function newActionToken(): string {
    $token=bin2hex(random_bytes(24));
    $_SESSION['action_tokens'][$token]=time();
    $_SESSION['action_tokens']=array_slice($_SESSION['action_tokens'], -50, null, true);
    return $token;
}
function consumeActionToken(): bool {
    $token=inputText($_POST,'action_token');
    if (!isset($_SESSION['action_tokens'][$token])) return false;
    unset($_SESSION['action_tokens'][$token]);
    return true;
}
function flash(string $message, string $type='success'): void { $_SESSION['flash']=['message'=>$message,'type'=>$type]; }
function safeNext(string $next): string {
    return in_array($next, ['checkout.php','cart.php','profile.php','orders.php','view.php','manage_orders.php','dashboard.php'], true) ? $next : 'index.php';
}
