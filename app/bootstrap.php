<?php
declare(strict_types=1);

define('ROOT', dirname(__DIR__));
define('APP', __DIR__);
define('STORAGE', ROOT . '/storage');
define('PGMS_VERSION', '1.0.0');

$cfgFile = ROOT . '/config/config.php';
if (!is_file($cfgFile)) {
    if (PHP_SAPI === 'cli') { fwrite(STDERR, "Not installed\n"); exit(1); }
    header('Location: install/index.php');
    exit;
}
define('CONFIG', require $cfgFile);

date_default_timezone_set(CONFIG['timezone'] ?? 'Asia/Riyadh');
mb_internal_encoding('UTF-8');

error_reporting(E_ALL);
ini_set('display_errors', !empty(CONFIG['debug']) ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', STORAGE . '/logs/php-error.log');

require APP . '/core/DB.php';
require APP . '/core/helpers.php';
require APP . '/core/Core.php';
require APP . '/core/Auth.php';
require APP . '/core/Perm.php';
require APP . '/core/View.php';

spl_autoload_register(function ($c) {
    $alias = ['Baseline' => 'Lifecycle', 'Scheduler' => 'Integration'];
    if (isset($alias[$c])) $c = $alias[$c];
    foreach (['services', 'controllers'] as $d) {
        $f = APP . "/$d/$c.php";
        if (is_file($f)) { require $f; return; }
    }
});

set_exception_handler(function (Throwable $e) {
    error_log($e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine() . "\n" . $e->getTraceAsString());
    if (PHP_SAPI === 'cli') { fwrite(STDERR, (string) $e); exit(1); }
    http_response_code(500);
    if (!empty(CONFIG['debug'])) {
        echo '<pre style="direction:ltr;text-align:left">' . htmlspecialchars((string) $e) . '</pre>';
    } else {
        echo '<h2 style="font-family:sans-serif;text-align:center;margin-top:3em">حدث خطأ غير متوقع / Unexpected error</h2>';
    }
});

DB::connect(CONFIG['db']);

if (PHP_SAPI !== 'cli') {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('PGMSSESSID');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_start();

    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; frame-ancestors 'self'");
    if ($secure) header('Strict-Transport-Security: max-age=31536000');
}

Lang::init();
