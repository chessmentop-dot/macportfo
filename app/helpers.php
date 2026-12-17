<?php
/**
 * Shared helpers: escaping, settings cache, CSRF, auth, uploads, i18n.
 */
declare(strict_types=1);

/** HTML-escape. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** JSON-encode for embedding inside <script> tags. */
function jembed($data): string
{
    return json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_SLASHES
    );
}

function json_out($data, int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/** Settings: cached per-request key/value store. */
function settings(?string $key = null, ?string $default = null)
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (Database::all("SELECT skey, svalue FROM settings") as $row) {
                $cache[$row['skey']] = $row['svalue'];
            }
        } catch (Throwable $e) {
            $cache = [];
        }
    }
    if ($key === null) {
        return $cache;
    }
    return $cache[$key] ?? $default;
}

function setting_set(string $key, string $value): void
{
    Schema::setSetting($key, $value);
}

/** Current site language (fa/en) resolved from query → cookie → default. */
function current_lang(): string
{
    static $lang = null;
    if ($lang !== null) {
        return $lang;
    }
    $q = $_GET['lang'] ?? null;
    if (is_string($q) && in_array($q, ['fa', 'en'], true)) {
        $lang = $q;
        setcookie('lang', $q, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
    } else {
        $c = $_COOKIE['lang'] ?? null;
        $lang = (is_string($c) && in_array($c, ['fa', 'en'], true))
            ? $c
            : (settings('default_lang', 'en') === 'fa' ? 'fa' : 'en');
    }
    return $lang;
}

function lang_dir(string $lang): string
{
    return $lang === 'fa' ? 'rtl' : 'ltr';
}

function lang_pair(string $rowFa, string $rowEn, string $lang): string
{
    $v = $lang === 'fa' ? $rowFa : $rowEn;
    if ($v === '' || $v === null) {
        $v = $lang === 'fa' ? $rowEn : $rowFa; // graceful fallback
    }
    return (string)$v;
}

/** Base URL path (handles installation inside a subfolder). */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $sn = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/');
    if (substr($sn, -1) === '/') {
        $sn .= 'index.php'; // directory request → emulate DirectoryIndex
    }
    $dir = rtrim(str_replace('\\', '/', dirname($sn)), '/');
    // index.php sits at the site root; api/, admin/ index scripts live one level deeper.
    if (preg_match('#/(api|admin)$#', $dir)) {
        $dir = substr($dir, 0, strrpos($dir, '/'));
    }
    if (substr($dir, -strlen('/install.php')) === '/install.php') {
        $dir = substr($dir, 0, -strlen('/install.php'));
    }
    $base = $dir === '' ? '' : $dir;
    return $base;
}

function url(string $path = ''): string
{
    return base_url() . '/' . ltrim($path, '/');
}

/** CSRF for forms. */
function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(20));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (!is_string($sent) || $sent === '' || !hash_equals($_SESSION['csrf'] ?? '', $sent)) {
        json_out(['ok' => false, 'error' => 'CSRF token mismatch'], 419);
    }
}

/** Admin session helpers. */
function admin_logged_in(): bool
{
    return (($_SESSION['admin_id'] ?? 0) > 0);
}

function require_admin(): void
{
    if (!admin_logged_in()) {
        header('Location: ' . url('admin'));
        exit;
    }
}

/** Simple login throttling (per session). */
function login_attempt_failed(): void
{
    $_SESSION['login_fails'] = ($_SESSION['login_fails'] ?? 0) + 1;
    $_SESSION['login_last_fail'] = time();
}

function login_is_locked(): bool
{
    $fails = $_SESSION['login_fails'] ?? 0;
    if ($fails < 5) {
        return false;
    }
    $since = time() - (int)($_SESSION['login_last_fail'] ?? 0);
    if ($since >= 600) {
        $_SESSION['login_fails'] = 0;
        return false;
    }
    return true;
}

function login_reset_attempts(): void
{
    $_SESSION['login_fails'] = 0;
}

/**
 * Validate and store an uploaded file. Returns relative path (for DB) or null.
 * $kinds: whitelist of extensions.
 */
function store_upload(string $field, string $subdir, array $kinds, int $maxMB = 20): ?string
{
    if (empty($_FILES[$field]['name']) || ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $tmp  = $_FILES[$field]['tmp_name'];
    $name = $_FILES[$field]['name'] ?? '';
    if (!is_uploaded_file($tmp)) {
        return null;
    }
    $sizeMB = ((int)($_FILES[$field]['size'] ?? 0)) / 1048576;
    if ($sizeMB > $maxMB) {
        return null;
    }
    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
    if (!in_array($ext, $kinds, true)) {
        return null;
    }
    // Verify real mime type with fileinfo
    $mimeMap = [
        'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml',
        'mp3' => 'audio/mpeg', 'pdf' => 'application/pdf',
    ];
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($tmp) ?: '';
    if (isset($mimeMap[$ext])) {
        $allowed = [$mimeMap[$ext]];
        if ($ext === 'svg') {
            $allowed = ['image/svg+xml', 'text/xml', 'text/plain', 'image/svg'];
        }
        if ($ext === 'mp3') {
            $allowed = ['audio/mpeg', 'audio/mp3', 'application/octet-stream'];
        }
        if ($ext === 'pdf') {
            $allowed = ['application/pdf'];
        }
        if (!in_array($mime, $allowed, true)) {
            return null;
        }
    } else {
        return null;
    }

    $dirAbs = dirname(__DIR__) . '/uploads/' . $subdir;
    if (!is_dir($dirAbs)) {
        @mkdir($dirAbs, 0755, true);
    }
    if (!is_writable($dirAbs)) {
        return null;
    }
    $safe = date('Ymd') . '-' . bin2hex(random_bytes(5)) . '.' . $ext;
    if (!move_uploaded_file($tmp, $dirAbs . '/' . $safe)) {
        return null;
    }
    return 'uploads/' . $subdir . '/' . $safe;
}

/** Delete an uploaded file (only inside uploads/). */
function delete_upload(?string $rel): void
{
    if (!$rel) {
        return;
    }
    $abs = realpath(dirname(__DIR__) . '/' . $rel);
    $root = realpath(dirname(__DIR__) . '/uploads');
    if ($abs && $root && strpos($abs, $root) === 0) {
        @unlink($abs);
    }
}

/** Turn "a, b, c" textarea/list into clean array. */
function lines_to_array(string $text): array
{
    $items = preg_split('/\r\n|\r|\n/', trim($text)) ?: [];
    return array_values(array_filter(array_map('trim', $items), fn($x) => $x !== ''));
}

function comma_to_array(string $text): array
{
    $items = preg_split('/[,،]/u', $text) ?: [];
    return array_values(array_filter(array_map('trim', $items), fn($x) => $x !== ''));
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text));
    if ($text === '') {
        return 'item-' . bin2hex(random_bytes(3));
    }
    if (preg_match('/^[a-z0-9\s\-_]+$/', $text)) {
        return preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    }
    // Non-latin (e.g. Persian): keep as-is but strip unsafe chars
    return preg_replace('/[^\p{L}\p{N}\-_]+/u', '-', $text) ?? '';
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

function redirect(string $to): void
{
    // Absolute URL or server-absolute path → use as-is.
    if (preg_match('#^(https?:)?//#i', $to) || ($to !== '' && $to[0] === '/')) {
        header('Location: ' . $to);
        exit;
    }
    // Relative admin target ("dashboard", "post_edit?id=3") → base-aware clean URL.
    header('Location: ' . url('admin/' . $to));
    exit;
}
