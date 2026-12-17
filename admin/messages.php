<?php
/**
 * Admin — contact messages inbox.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    $id  = (int)($_POST['id'] ?? 0);
    if ($act === 'delete' && $id) {
        Database::run("DELETE FROM messages WHERE id = ?", [$id]);
        admin_flash('پیام حذف شد.');
        redirect('messages.php');
    }
    if ($act === 'delete_all_read') {
        Database::run("DELETE FROM messages WHERE is_read = 1");
        admin_flash('پیام‌های خوانده‌شده حذف شدند.');
        redirect('messages.php');
    }
}

$view = (int)($_GET['view'] ?? 0);
$msg = $view ? Database::one("SELECT * FROM messages WHERE id = ?", [$view]) : null;
if ($msg && !$msg['is_read']) {
    Database::run("UPDATE messages SET is_read = 1 WHERE id = ?", [$view]);
    $msg['is_read'] = 1;
}

$rows = Database::all("SELECT * FROM messages ORDER BY id DESC LIMIT 200");
$unread = unread_messages_count();
admin_head('پیام‌ها', 'messages');
?>
<div class="main-head">
  <h1>پیام‌ها <?= $unread ? "<span class='pill unread'>$unread خوانده‌نشده</span>" : "" ?></h1>
  <div class="actions">
    <form method="post" onsubmit="return confirm('همه پیام‌های خوانده‌شده حذف شوند؟')">
      <?= csrf_field() ?><input type="hidden" name="act" value="delete_all_read">
      <button class="btn danger">حذف خوانده‌شده‌ها</button>
    </form>
  </div>
</div>

<?php if ($msg): ?>
<div class="card">
  <div class="toolbar-row" style="margin-bottom:12px">
    <a class="btn small" href="messages.php">← بازگشت به فهرست</a>
    <span class="spacer"></span>
    <a class="btn small primary" href="mailto:<?= e($msg['email']) ?>?subject=<?= rawurlencode('Re: ' . (string)$msg['subject']) ?>">پاسخ با ایمیل</a>
    <form method="post" onsubmit="return confirm('حذف شود؟')">
      <?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$msg['id'] ?>">
      <button class="btn small danger">حذف</button>
    </form>
  </div>
  <h2><?= e($msg['subject'] ?: 'بدون موضوع') ?></h2>
  <p class="muted">
    از: <strong><?= e($msg['name']) ?></strong> &lt;<?= e($msg['email']) ?>&gt; ·
    <?= e($msg['created_at']) ?> · IP: <span dir="ltr"><?= e($msg['ip']) ?></span>
  </p>
  <div class="msg-view"><?= nl2br(e($msg['body'])) ?></div>
</div>
<?php endif; ?>

<div class="card">
  <?php if (!$rows): ?><p class="muted">صندوق خالی است.</p><?php else: ?>
  <table class="tbl">
    <tr><th>وضعیت</th><th>فرستنده</th><th>ایمیل</th><th>موضوع</th><th>تاریخ</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr style="<?= $r['is_read'] ? '' : 'font-weight:600' ?>">
      <td><?= $r['is_read'] ? '<span class="pill off">خوانده</span>' : '<span class="pill unread">جدید</span>' ?></td>
      <td><?= e($r['name']) ?></td>
      <td dir="ltr"><?= e($r['email']) ?></td>
      <td><?= e($r['subject'] ?: '—') ?></td>
      <td class="muted"><?= e($r['created_at']) ?></td>
      <td><a class="btn small <?= $r['is_read'] ? '' : 'primary' ?>" href="messages.php?view=<?= (int)$r['id'] ?>">مشاهده</a></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <?php endif; ?>
</div>
<?php admin_foot(); ?>
