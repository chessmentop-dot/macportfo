<?php
/**
 * Dev router that mirrors production Apache behaviour EXACTLY:
 *  - DirectorySlash: "/api" (a directory, no trailing slash) → 301 to "/api/"
 *    (this is what breaks POST bodies on real cPanel hosts)
 *  - /index.php → /, direct .php → clean URL 301 (GET/HEAD only, like Apache
 *    after our fix; before the fix it redirected POSTs too)
 *  - clean URL → .php internal rewrite
 *  - protection rules from .htaccess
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
    if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        header('Location: ' . $to, true, 301); exit;
    }
    $uri = $to; // internal: POST stays
}

// ── Apache mod_dir DirectorySlash emulation: directory without slash → 301
// (this is the production behaviour that used to destroy POST /api)
$file = $root . $uri;
if ($uri !== '/' && is_dir($file) && !preg_match('#/$#', $uri)) {
    if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
        $qs = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
        header('Location: ' . $uri . '/' . $qs, true, 301); exit;
    }
    // After our .htaccess fix Apache internally rewrites POST /api → api/index.php
    // (no external redirect). Emulate that here for POST/PUT:
    if (is_file($file . '/index.php')) {
        $target = $file . '/index.php';
        goto require_it;
    }
    http_response_code(403); exit('403');
}

// ── direct .php request → clean URL (301, GET/HEAD only) ─────────────
if (preg_match('#^(.+)\.php$#', $uri, $mm) && $uri !== '/router.php') {
    if (is_file($root . $uri)) {
        if (in_array($_SERVER['REQUEST_METHOD'], ['GET', 'HEAD'], true)) {
            $qs = ($_SERVER['QUERY_STRING'] ?? '') !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
            header('Location: ' . $mm[1] . $qs, true, 301); exit;
        }
        // POST to a .php file: keep it (fix #2 in .htaccess mirrors this)
        $target = $root . $uri;
        goto require_it;
    }
}

// ── static files & directories ───────────────────────────────────────
if ($uri !== '/' && is_file($root . $uri)) { return false; } // php -S serves it natively
if (is_dir($root . $uri)) {
    if (is_file($root . $uri . '/index.php')) {
        $target = $root . $uri . '/index.php';
        goto require_it;
    }
    http_response_code(403); exit('403');
}

// ── clean URL → .php file ────────────────────────────────────────────
if (is_file($root . $uri . '.php')) { $target = $root . $uri . '.php'; goto require_it; }

http_response_code(404);
exit('404 — not found');

require_it:
// make base_url() behave exactly like production (SCRIPT_NAME = requested path)
$_SERVER['SCRIPT_NAME'] = $uri;
$_SERVER['PHP_SELF']    = $uri;
chdir(dirname($target));
require $target;
