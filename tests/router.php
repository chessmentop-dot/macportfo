<?php
/**
 * Dev router for `php -S 127.0.0.1:8090 tests/router.php`
 * Mirrors the production .htaccess rules (clean URLs, protection rules).
 */
declare(strict_types=1);

$root = dirname(__DIR__);
$uri  = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/');
if ($uri === '') { $uri = '/'; }

// ── protection rules (same as .htaccess) ─────────────────────────────
if (preg_match('#\.(sql|md|log|sqlite|sqlite3|db)$#i', $uri)) { http_response_code(404); exit('404'); }
if (preg_match('#^.*/data/.*$#', $uri)) { http_response_code(404); exit('404'); }
if (preg_match('#^.*/(config|app)/.*$#', $uri) && !preg_match('#^.*/(assets|api|admin|uploads)(/|$)#', $uri)) {
    http_response_code(404); exit('404');
}
if (preg_match('#/(\.git|\.htaccess)#', $uri)) { http_response_code(404); exit('404'); }

// ── /index.php and /admin/index.php → "/" and "/admin/" ─────────────
if (preg_match('#^(.*)/index(\.php)?$#', $uri, $mm)) {
    $to = $mm[1] . '/';
    if ($to === '/') { $to = '/'; }
    header('Location: ' . $to, true, 301); exit;
}

// ── direct .php request → clean URL (301) ────────────────────────────
if (preg_match('#^(.+)\.php$#', $uri, $mm) && $uri !== '/router.php') {
    // emulate Apache: only redirect if the target file actually exists
    if (is_file($root . $uri)) {
        $qs = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
        header('Location: ' . $mm[1] . $qs, true, 301); exit;
    }
}

// ── static files & directories ───────────────────────────────────────
$file = $root . $uri;
if ($uri !== '/' && is_file($file)) { return false; } // php -S serves it natively
if (is_dir($file)) {
    if (is_file($file . '/index.php')) { $target = $file . '/index.php'; goto require_it; }
    http_response_code(403); exit('403');
}

// ── clean URL → .php file ────────────────────────────────────────────
if (is_file($file . '.php')) { $target = $file . '.php'; goto require_it; }

http_response_code(404);
exit('404 — not found');

require_it:
// make base_url() behave exactly like production (SCRIPT_NAME = requested path)
$_SERVER['SCRIPT_NAME'] = $uri;
$_SERVER['PHP_SELF']    = $uri;
chdir(dirname($target));
require $target;
