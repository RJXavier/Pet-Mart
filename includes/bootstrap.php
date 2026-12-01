<?php
/**
 * Loaded by every page. Sets up config, errors, session, security headers
 * and pulls in the helper libraries.
 */
declare(strict_types=1);

define('ROOT_PATH', dirname(__DIR__));
define('STORAGE_PATH', ROOT_PATH . '/storage');

$GLOBALS['config'] = require ROOT_PATH . '/config.php';

function config(string $key, $default = null)
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

date_default_timezone_set((string) config('app.timezone', 'UTC'));

// ---------------------------------------------------------------- errors ---
error_reporting(E_ALL);
ini_set('display_errors', config('app.debug') ? '1' : '0');
ini_set('log_errors', '1');
if (!is_dir(STORAGE_PATH . '/logs')) {
    @mkdir(STORAGE_PATH . '/logs', 0775, true);
}
ini_set('error_log', STORAGE_PATH . '/logs/php-error.log');

set_exception_handler(function (Throwable $e): void {
    error_log((string) $e);
    if (PHP_SAPI === 'cli') {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
    if (!headers_sent()) {
        http_response_code(500);
    }
    $detail = config('app.debug')
        ? '<pre style="white-space:pre-wrap;text-align:left;font-size:.8rem">' . htmlspecialchars((string) $e) . '</pre>'
        : '';
    echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Something went wrong</title></head>'
        . '<body style="font-family:Montserrat,Arial,sans-serif;text-align:center;padding:4rem 1rem;color:#312f3a">'
        . '<h1 style="color:#e32f2f">Something went wrong</h1><p>Please try again in a moment.</p>' . $detail
        . '</body></html>';
});

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/cart.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/upload.php';

if (PHP_SAPI === 'cli') {
    return;
}

// --------------------------------------------------------------- headers ---
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

// --------------------------------------------------------------- session ---
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
session_name('petsmart_sid');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => base_path() === '' ? '/' : base_path() . '/',
    'secure'   => $https,
    'httponly' => true,
    'samesite' => 'Lax',
]);
ini_set('session.use_strict_mode', '1');
session_start();
