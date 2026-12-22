<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
define('UPLOAD_DIR', ROOT . '/uploads');
define('STORAGE', ROOT . '/storage');
const APP_VERSION = '1.13.0';

$CONFIG = is_file(ROOT . '/config.php') ? require ROOT . '/config.php' : null;
define('BASE', rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/'));

foreach (['helpers', 'db', 'auth', 'sanitize', 'upload', 'crud', 'results', 'resultcalc', 'resultnorms', 'backup', 'migrate', 'syscheck', 'appearance', 'labels', 'search', 'homedesign'] as $lib) {
    require APP . '/lib/' . $lib . '.php';
}

if (!$CONFIG) {
    header('Location: ' . BASE . '/install/');
    exit;
}

date_default_timezone_set($CONFIG['timezone'] ?? 'Asia/Kolkata');
mb_internal_encoding('UTF-8');
$debug = !empty($CONFIG['debug']);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/error.log');
error_reporting(E_ALL);

set_exception_handler(function (Throwable $e) use ($debug) {
    error_log(date('c') . ' ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
    }
    if (str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') || str_contains($_SERVER['REQUEST_URI'] ?? '', '/admin/media')) {
        echo json_encode(['ok' => false, 'error' => 'Server error']);
        exit;
    }
    echo '<!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Error</title>'
        . '<body style="font-family:system-ui;max-width:34rem;margin:15vh auto;padding:0 1rem"><h1>Something went wrong</h1>'
        . '<p>Please try again in a moment.</p>'
        . ($debug ? '<pre style="white-space:pre-wrap">' . htmlspecialchars((string) $e) . '</pre>' : '') . '</body>';
    exit;
});

migrate_run();

// Security headers
define('CSP_NONCE', rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '='));
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cross-Origin-Opener-Policy: same-origin');
if (is_https() && !$debug) {
    header('Strict-Transport-Security: max-age=15552000');
}
if (str_starts_with(request_path(), 'admin')) {
    header('Cache-Control: no-store, max-age=0');
    header('Pragma: no-cache');
}
foreach ($_GET as $k => $v) {   // query strings are always scalar here; ?x[]=y would otherwise raise type errors
    if (is_array($v)) {
        unset($_GET[$k]);
    }
}
header("Content-Security-Policy: default-src 'self'; object-src 'none'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'nonce-" . CSP_NONCE . "'; font-src 'self'; frame-src 'self' https://www.google.com https://maps.google.com https://www.youtube-nocookie.com https://player.vimeo.com; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
