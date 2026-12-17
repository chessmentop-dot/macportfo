<?php
/**
 * Bootstrap: config, autoload, DB, session.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

// --- Config ---------------------------------------------------------------
$cfgFile = APP_ROOT . '/config/config.php';
if (!is_file($cfgFile)) {
    // Not installed yet → installer will handle everything.
    header('Location: ' . (function_exists('base_url') ? '' : '') . 'install.php');
    // Fallback relative redirect works from any depth because only index.php/api/admin include bootstrap.
    exit;
}
$config = require $cfgFile;

if (!is_array($config)) {
    http_response_code(500);
    exit('Invalid config file. Please reinstall.');
}
if (($config['driver'] ?? 'mysql') === 'mysql' && empty($config['db']['name'])) {
    http_response_code(500);
    exit('Invalid config file (missing database name). Please reinstall.');
}

// --- Error reporting (off in production) -----------------------------------
ini_set('display_errors', '0');
error_reporting(E_ALL);
ini_set('log_errors', '1');
@mkdir(APP_ROOT . '/data', 0755, true);
ini_set('error_log', APP_ROOT . '/data/php-error.log');

// --- Load core --------------------------------------------------------------
require_once APP_ROOT . '/app/db.php';
require_once APP_ROOT . '/app/schema.php';
require_once APP_ROOT . '/app/helpers.php';
require_once APP_ROOT . '/app/content.php';

try {
    Database::init($config);
    // Self-heal: if tables are missing (fresh DB), create them + seed sample content.
    try {
        Database::run("SELECT 1 FROM settings LIMIT 1");
    } catch (Throwable $e) {
        require_once APP_ROOT . '/app/schema.php';
        Schema::migrate();
        Schema::seed();
    }
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><body style="font-family:sans-serif;background:#16171b;color:#f2f2f5;display:grid;place-items:center;height:100vh;margin:0">';
    echo '<div style="text-align:center"><h1 style="font-size:22px">خطای اتصال به دیتابیس / Database connection error</h1>';
    echo '<p style="color:#9a9aa3">اطلاعات اتصال در <code>config/config.php</code> را بررسی کنید یا نصب‌کننده را دوباره اجرا کنید.</p></div>';
    exit;
}

// --- Session ----------------------------------------------------------------
if (session_status() !== PHP_SESSION_ACTIVE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == '443');
    session_name('macportfo_sess');
    session_set_cookie_params([
        'lifetime' => $config['session_lifetime'] ?? 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $https,
    ]);
    session_start();
}
