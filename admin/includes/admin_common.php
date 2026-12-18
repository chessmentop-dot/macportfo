<?php
/**
 * Admin shared layout + guard (+ SPA partial mode).
 *
 * SPA contract:
 *  - Requests carrying header "X-Requested-With: macportfo-fetch" (or ?partial=1)
 *    get ONLY the inner content fragment wrapped in MACPORTFO markers.
 *  - admin/assets/admin.js swaps fragments into <main class="main"> and keeps
 *    the address bar clean (history.pushState).
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

/** Does the caller want a partial fragment (SPA navigation)? */
function wants_partial(): bool
{
    return (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'macportfo-fetch')
        || (($_GET['partial'] ?? '') === '1');
}

if (!admin_logged_in()) {
    if (wants_partial()) {
        json_out(['ok' => false, 'auth' => false], 401);
    }
    redirect('index');
}

function admin_flash(?string $msg = null, string $type = 'ok')
{
    if ($msg !== null) {
        $_SESSION['admin_flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['admin_flash'] ?? null;
    unset($_SESSION['admin_flash']);
    return $f;
}

function unread_messages_count(): int
{
    try {
        return (int)Database::value("SELECT COUNT(*) FROM messages WHERE is_read = 0");
    } catch (Throwable $e) {
        return 0;
    }
}

/** Map an admin page file name to its sidebar key. */
function admin_page_key(string $script): string
{
    $map = [
        'dashboard' => 'dashboard', 'profile' => 'profile', 'projects' => 'projects',
        'project_edit' => 'projects', 'skills' => 'skills', 'experience' => 'experience',
        'posts' => 'posts', 'post_edit' => 'posts', 'photos' => 'photos',
        'music' => 'music', 'messages' => 'messages', 'settings' => 'settings',
        'import_export' => 'io', 'stats' => 'stats',
        'apps' => 'apps', 'files' => 'files', 'icons' => 'icons', 'widgets' => 'widgets',
    ];
    $base = strtolower(pathinfo($script, PATHINFO_FILENAME));
    return $map[$base] ?? '';
}

function admin_head(string $title, string $active = ''): void
{
    $partial = wants_partial();
    $flash = admin_flash();
    $unread = unread_messages_count();

    if ($partial) {
        echo "\n<!--MACPORTFO-MAIN-START-->\n";
        echo '<template data-spa-meta data-page="' . e($active) . '" data-unread="' . (int)$unread
            . '" data-title="' . e($title . ' — پنل مدیریت') . '"></template>';
        if ($flash) {
            echo '<div class="alert ' . e($flash['type']) . '">' . e($flash['msg']) . '</div>';
        }
        return;
    }

    $me = Database::one("SELECT username, last_login_at FROM admin_users WHERE id = ?", [(int)$_SESSION['admin_id']]);
    $links = [
        ['dashboard', 'داشبورد'],
        ['profile', 'درباره من و پروفایل'],
        ['projects', 'پروژه‌ها'],
        ['skills', 'مهارت‌ها'],
        ['experience', 'تحصیلات و سوابق'],
        ['posts', 'بلاگ'],
        ['photos', 'گالری عکس'],
        ['music', 'موسیقی'],
        ['files', 'فایل‌ها و پوشه‌ها'],
        ['apps', 'برنامه‌ها و داک'],
        ['widgets', 'مدیریت ویجت‌ها'],
        ['icons', 'آیکن برنامه‌ها'],
        ['messages', 'پیام‌ها'],
        ['stats', 'آمار بازدید'],
        ['settings', 'تنظیمات سایت'],
        ['import_export', 'ایمپورت / اکسپورت'],
    ];
    ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — پنل مدیریت</title>
<link rel="icon" type="image/png" href="../assets/img/apps/settings.png">
<link rel="stylesheet" href="assets/admin.css?v=5.0">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><span class="dot"></span> پنل مدیریت پورتفولیو</div>
    <div class="side-sec">محتوا</div>
    <?php foreach ($links as [$key, $label]): if ($key === 'messages'): ?>
      <a class="side-link <?= $active === $key ? 'active' : '' ?>" href="<?= e(url('admin/' . $key)) ?>" data-page="<?= e($key) ?>">
        <?= e($label) ?> <?= $unread ? '<span class="badge">' . $unread . '</span>' : '' ?>
      </a>
    <?php else: ?>
      <a class="side-link <?= $active === $key ? 'active' : '' ?>" href="<?= e(url('admin/' . $key)) ?>" data-page="<?= e($key) ?>"><?= e($label) ?></a>
    <?php endif; endforeach; ?>
    <div class="side-sec">ادمین</div>
    <a class="side-link" href="<?= e(url()) ?>" target="_blank">مشاهده سایت ↗</a>
    <a class="side-link" href="<?= e(url('admin/logout')) ?>">خروج (<?= e($me['username'] ?? '') ?>)</a>
    <div class="side-foot">
      <div>macOS-style Portfolio · PHP + MySQL</div>
    </div>
  </aside>
  <main class="main">
    <?php if ($flash): ?>
      <div class="alert <?= e($flash['type']) ?>"><?= e($flash['msg']) ?></div>
    <?php endif; ?>
    <?php
}

function admin_foot(): void
{
    if (wants_partial()) {
        echo "\n<!--MACPORTFO-MAIN-END-->\n";
        return;
    }
    ?>
  </main>
</div>
<script src="assets/admin.js?v=5.0"></script>
<script src="assets/img-editor.js?v=5.0"></script>
</body>
</html>
    <?php
}
