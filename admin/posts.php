<?php
/**
 * Admin — blog posts list.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id  = (int)($_POST['id'] ?? 0);
    $act = (string)($_POST['act'] ?? '');
    if ($id > 0) {
        if ($act === 'delete') {
            $p = Database::one("SELECT cover FROM posts WHERE id = ?", [$id]);
            if ($p) {
                delete_upload($p['cover']);
            }
            Database::run("DELETE FROM posts WHERE id = ?", [$id]);
            admin_flash('نوشته حذف شد.');
        } elseif ($act === 'toggle') {
            Database::run("UPDATE posts SET status = 1 - status WHERE id = ?", [$id]);
        }
    }
    redirect('posts.php');
}

$rows = Database::all("SELECT * FROM posts ORDER BY published_at DESC, id DESC");
admin_head('بلاگ', 'posts');
?>
<div class="main-head">
  <h1>نوشته‌های بلاگ (<?= count($rows) ?>)</h1>
  <div class="actions"><a class="btn primary" href="post_edit.php">+ نوشته جدید</a></div>
</div>

<div class="card">
<?php if (!$rows): ?>
  <p class="muted">هنوز نوشته‌ای ندارید.</p>
<?php else: ?>
  <table class="tbl">
    <tr><th></th><th>عنوان</th><th>اسلاگ</th><th>تاریخ انتشار</th><th>وضعیت</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php if ($r['cover']): ?><img class="rowimg" src="../<?= e($r['cover']) ?>" alt=""><?php endif; ?></td>
      <td><strong><?= e($r['title_fa']) ?></strong><br><span class="muted" dir="ltr"><?= e($r['title_en']) ?></span></td>
      <td class="muted" dir="ltr"><?= e($r['slug']) ?></td>
      <td class="muted"><?= e($r['published_at']) ?></td>
      <td><?= $r['status'] ? '<span class="pill on">منتشر شده</span>' : '<span class="pill off">پیش‌نویس</span>' ?></td>
      <td>
        <div class="toolbar-row">
          <a class="btn small" href="post_edit.php?id=<?= (int)$r['id'] ?>">ویرایش</a>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="toggle"><button class="btn small green"><?= $r['status'] ? 'پنهان' : 'انتشار' ?></button></form>
          <form method="post" onsubmit="return confirm('این نوشته حذف شود؟')"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="delete"><button class="btn small danger">حذف</button></form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
</div>
<?php admin_foot(); ?>
