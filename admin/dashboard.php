<?php
/**
 * Admin dashboard.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

$counts = [
    'projects' => (int)Database::value("SELECT COUNT(*) FROM projects"),
    'posts'    => (int)Database::value("SELECT COUNT(*) FROM posts"),
    'photos'   => (int)Database::value("SELECT COUNT(*) FROM photos"),
    'tracks'   => (int)Database::value("SELECT COUNT(*) FROM tracks"),
    'messages' => (int)Database::value("SELECT COUNT(*) FROM messages"),
    'unread'   => unread_messages_count(),
];
$recent = Database::all("SELECT * FROM messages ORDER BY id DESC LIMIT 5");
$me = Database::one("SELECT username, last_login_at FROM admin_users WHERE id = ?", [(int)$_SESSION['admin_id']]);

$checks = [
    'نسخه PHP (≥ 7.4)'  => version_compare(PHP_VERSION, '7.4.0', '>=') ? 'ok' : 'bad',
    'افزونه PDO MySQL'  => extension_loaded('pdo_mysql') || Database::driver() === 'sqlite' ? 'ok' : 'bad',
    'افزونه mbstring'   => extension_loaded('mbstring') ? 'ok' : 'bad',
    'افزونه fileinfo'   => extension_loaded('fileinfo') ? 'ok' : 'bad',
    'دسترسی نوشتن uploads/' => is_writable(dirname(__DIR__) . '/uploads') ? 'ok' : 'bad',
    'فایل install.php حذف شده' => !is_file(dirname(__DIR__) . '/install.php') ? 'ok' : 'warn',
];

admin_head('داشبورد', 'dashboard');
?>
<div class="main-head">
  <h1>داشبورد</h1>
  <div class="actions">
    <a class="btn primary" href="../index.php" target="_blank">مشاهده سایت ↗</a>
    <a class="btn" href="import_export.php">ایمپورت / اکسپورت</a>
  </div>
</div>

<div class="grid4" style="margin-bottom:18px">
  <div class="stat accent"><div class="s-val"><?= $counts['projects'] ?></div><div class="s-label">پروژه</div></div>
  <div class="stat green"><div class="s-val"><?= $counts['posts'] ?></div><div class="s-label">نوشته بلاگ</div></div>
  <div class="stat"><div class="s-val"><?= $counts['photos'] ?></div><div class="s-label">عکس گالری</div></div>
  <div class="stat red"><div class="s-val"><?= $counts['unread'] ?></div><div class="s-label">پیام خوانده‌نشده</div></div>
</div>

<div class="grid2">
  <div class="card">
    <h2>آخرین پیام‌ها</h2>
    <?php if (!$recent): ?><p class="muted">هنوز پیامی نرسیده است.</p><?php else: ?>
    <table class="tbl">
      <tr><th>فرستنده</th><th>موضوع</th><th>تاریخ</th><th></th></tr>
      <?php foreach ($recent as $m): ?>
      <tr>
        <td><?= e($m['name']) ?><?= $m['is_read'] ? '' : ' <span class="pill unread">جدید</span>' ?></td>
        <td><?= e($m['subject'] ?: '—') ?></td>
        <td class="muted"><?= e($m['created_at']) ?></td>
        <td><a class="btn small" href="messages.php?view=<?= (int)$m['id'] ?>">مشاهده</a></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>وضعیت سیستم</h2>
    <table class="tbl">
      <?php foreach ($checks as $label => $state): ?>
      <tr>
        <td><?= e($label) ?></td>
        <td><?= $state === 'ok' ? '<span class="pill on">سالم</span>' : '<span class="pill off">نیاز به توجه</span>' ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <p class="muted" style="margin-top:10px">
      درایور دیتابیس: <?= Database::driver() === 'sqlite' ? 'SQLite (فقط برای تست محلی)' : 'MySQL' ?> ·
      آخرین ورود: <?= e($me['last_login_at'] ?? '—') ?>
    </p>
  </div>
</div>

<div class="card">
  <h2>دسترسی سریع</h2>
  <div class="toolbar-row">
    <a class="btn" href="project_edit.php">+ پروژه جدید</a>
    <a class="btn" href="post_edit.php">+ نوشته جدید</a>
    <a class="btn" href="profile.php">ویرایش پروفایل</a>
    <a class="btn" href="settings.php">تنظیمات ظاهر</a>
    <a class="btn" href="messages.php">صندوق پیام‌ها</a>
  </div>
</div>
<?php admin_foot(); ?>
