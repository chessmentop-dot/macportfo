<?php
/**
 * Bootstrap: config, autoload, DB, session.
 */
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

// --- Config ---------------------------------------------------------------
$cfgFile = APP_ROOT . '/config/config.php';
if (!is_file($cfgFile)) {
    // Not installed yet → go to the installer.
    // Compute the app base path from SCRIPT_NAME so the redirect works both at
    // the domain root and when the app lives in a subfolder (e.g. /mac).
    $sn = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    if (substr($sn, -1) === '/') {
        $sn .= 'index.php'; // directory request → emulate DirectoryIndex
    }
    $dir = rtrim(str_replace('\\', '/', dirname($sn)), '/');
    if (preg_match('#/(api|admin)$#', $dir)) {
        $dir = substr($dir, 0, strrpos($dir, '/'));
    }
    if (substr($dir, -strlen('/install.php')) === '/install.php') {
        $dir = substr($dir, 0, -strlen('/install.php'));
    }
    header('Location: ' . ($dir === '' ? '' : $dir) . '/install.php');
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

// Secret pepper used for hashing visitor ids (privacy: raw IPs are never stored).
define('APP_SECRET', (string)($config['app_secret'] ?? 'macportfo-default-secret'));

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
require_once APP_ROOT . '/app/icons.php';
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
    // Versioned upgrades for existing installations (idempotent, cheap no-op afterwards).
    Schema::upgrade();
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
