<?php
/**
 * Admin — projects list (delete / publish toggle / reorder).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id  = (int)($_POST['id'] ?? 0);
    $act = (string)($_POST['act'] ?? '');
    if ($id > 0) {
        if ($act === 'delete') {
            $p = Database::one("SELECT cover, images_json FROM projects WHERE id = ?", [$id]);
            if ($p) {
                delete_upload($p['cover']);
                foreach (json_decode((string)$p['images_json'], true) ?: [] as $img) {
                    delete_upload($img);
                }
            }
            Database::run("DELETE FROM projects WHERE id = ?", [$id]);
            admin_flash('پروژه حذف شد.');
        } elseif ($act === 'toggle') {
            Database::run("UPDATE projects SET status = 1 - status WHERE id = ?", [$id]);
        } elseif ($act === 'move') {
            $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
            $row = Database::one("SELECT sort_order FROM projects WHERE id = ?", [$id]);
            if ($row) {
                $cur = (int)$row['sort_order'];
                $other = Database::one(
                    "SELECT id, sort_order FROM projects WHERE sort_order = ? LIMIT 1",
                    [$cur + $dir]
                );
                if ($other) {
                    Database::run("UPDATE projects SET sort_order = ? WHERE id = ?", [$other['sort_order'], $id]);
                    Database::run("UPDATE projects SET sort_order = ? WHERE id = ?", [$cur, (int)$other['id']]);
                } else {
                    Database::run("UPDATE projects SET sort_order = ? WHERE id = ?", [$cur + $dir, $id]);
                }
            }
        }
    }
    redirect('projects.php');
}

$rows = Database::all("SELECT * FROM projects ORDER BY sort_order ASC, id ASC");
admin_head('پروژه‌ها', 'projects');
?>
<div class="main-head">
  <h1>پروژه‌ها (<?= count($rows) ?>)</h1>
  <div class="actions">
    <a class="btn primary" href="project_edit.php">+ پروژه جدید</a>
  </div>
</div>

<div class="card">
<?php if (!$rows): ?>
  <p class="muted">هنوز پروژه‌ای ندارید. با دکمه «پروژه جدید» اولین پروژه را اضافه کنید.</p>
<?php else: ?>
  <table class="tbl">
    <tr><th></th><th>عنوان</th><th>اسلاگ</th><th>سال</th><th>برچسب‌ها</th><th>وضعیت</th><th>ترتیب</th><th></th></tr>
    <?php foreach ($rows as $r): $tags = json_decode((string)$r['tags_json'], true) ?: []; ?>
    <tr>
      <td><?php if ($r['cover']): ?><img class="rowimg" src="../<?= e($r['cover']) ?>" alt=""><?php endif; ?></td>
      <td>
        <strong><?= e($r['title_fa']) ?></strong><br>
        <span class="muted" dir="ltr"><?= e($r['title_en']) ?></span>
      </td>
      <td class="muted" dir="ltr"><?= e($r['slug']) ?></td>
      <td><?= e($r['year']) ?></td>
      <td><?php foreach (array_slice($tags, 0, 3) as $tg): ?><span class="pill tag"><?= e($tg) ?></span><?php endforeach; ?></td>
      <td><?= $r['status'] ? '<span class="pill on">نمایش</span>' : '<span class="pill off">پیش‌نویس</span>' ?></td>
      <td>
        <form method="post" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="move"><input type="hidden" name="dir" value="up">
          <button class="btn small" title="بالا">↑</button>
        </form>
        <form method="post" style="display:inline">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="move"><input type="hidden" name="dir" value="down">
          <button class="btn small" title="پایین">↓</button>
        </form>
      </td>
      <td>
        <div class="toolbar-row">
          <a class="btn small" href="project_edit.php?id=<?= (int)$r['id'] ?>">ویرایش</a>
          <form method="post">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="toggle">
            <button class="btn small green"><?= $r['status'] ? 'پنهان' : 'نمایش' ?></button>
          </form>
          <form method="post" onsubmit="return confirm('این پروژه و تصاویرش برای همیشه حذف شود؟')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="act" value="delete">
            <button class="btn small danger">حذف</button>
          </form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
<?php endif; ?>
</div>
<?php admin_foot(); ?>
