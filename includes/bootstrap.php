<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));
$config = require ROOT . '/config/app.php';
function app_config(): array { global $config; return $config; }
date_default_timezone_set($config['timezone']);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', ROOT . '/storage/php-error.log');
require ROOT . '/config/database.php';
require ROOT . '/includes/helpers.php';
require ROOT . '/includes/security.php';
spl_autoload_register(function (string $class): void {
    foreach (['services','models'] as $dir) {
        $file = ROOT . '/' . $dir . '/' . basename($class) . '.php';
        if (is_file($file)) { require_once $file; return; }
    }
});
if (PHP_SAPI !== 'cli') {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $sessionDirectory=ROOT . '/storage/sessions';
    if (!is_dir($sessionDirectory) && !mkdir($sessionDirectory,0700,true) && !is_dir($sessionDirectory)) {
        http_response_code(503); exit('Session storage is unavailable. Please contact the administrator.');
    }
    session_save_path($sessionDirectory);
    session_name('scholarmatch_' . substr(hash('sha256',$config['url']),0,12));
    session_set_cookie_params(['lifetime'=>0,'path'=>parse_url($config['url'], PHP_URL_PATH) ?: '/', 'secure'=>str_starts_with($config['url'], 'https://'), 'httponly'=>true,'samesite'=>'Lax']);
    if (!session_start()) { http_response_code(503); exit('Unable to start a secure session. Please try again later.'); }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'");
    header('Cache-Control: no-store');
}
