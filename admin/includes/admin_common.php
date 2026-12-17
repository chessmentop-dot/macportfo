<?php
/**
 * Admin shared layout + guard.
 */
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/app/bootstrap.php';

if (!admin_logged_in()) {
    redirect('index.php');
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

function admin_head(string $title, string $active = ''): void
{
    $flash = admin_flash();
    $unread = unread_messages_count();
    $me = Database::one("SELECT username, last_login_at FROM admin_users WHERE id = ?", [(int)$_SESSION['admin_id']]);
    $links = [
        ['dashboard.php', 'dashboard', 'داشبورد'],
        ['profile.php', 'profile', 'درباره من و پروفایل'],
        ['projects.php', 'projects', 'پروژه‌ها'],
        ['skills.php', 'skills', 'مهارت‌ها'],
        ['experience.php', 'experience', 'تحصیلات و سوابق'],
        ['posts.php', 'posts', 'بلاگ'],
        ['photos.php', 'photos', 'گالری عکس'],
        ['music.php', 'music', 'موسیقی'],
        ['messages.php', 'messages', 'پیام‌ها'],
        ['settings.php', 'settings', 'تنظیمات سایت'],
        ['import_export.php', 'io', 'ایمپورت / اکسپورت'],
    ];
    ?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title><?= e($title) ?> — پنل مدیریت</title>
<link rel="icon" type="image/svg+xml" href="../assets/img/apps/settings.svg">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><span class="dot"></span> پنل مدیریت پورتفولیو</div>
    <div class="side-sec">محتوا</div>
    <?php foreach ($links as $i => [$href, $key, $label]): if ($key === 'messages'): ?>
      <a class="side-link <?= $active === $key ? 'active' : '' ?>" href="<?= e($href) ?>">
        پیام‌ها <?= $unread ? '<span class="badge">' . $unread . '</span>' : '' ?>
      </a>
    <?php else: ?>
      <a class="side-link <?= $active === $key ? 'active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
    <?php endif; endforeach; ?>
    <div class="side-sec">ادمین</div>
    <a class="side-link" href="../index.php" target="_blank">مشاهده سایت ↗</a>
    <a class="side-link" href="logout.php">خروج (<?= e($me['username'] ?? '') ?>)</a>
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
    ?>
  </main>
</div>
</body>
</html>
    <?php
}
