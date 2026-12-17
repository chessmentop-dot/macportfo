<?php
/**
 * Admin — experience & education entries.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'add') {
        Database::run(
            "INSERT INTO experience (kind, title_fa, title_en, org_fa, org_en, period_fa, period_en, description_fa, description_en, sort_order)
             VALUES (?,?,?,?,?,?,?,?,?,?)",
            [
                ($_POST['kind'] ?? 'work') === 'education' ? 'education' : 'work',
                trim((string)$_POST['title_fa']), trim((string)$_POST['title_en']),
                trim((string)$_POST['org_fa']), trim((string)$_POST['org_en']),
                trim((string)$_POST['period_fa']), trim((string)$_POST['period_en']),
                trim((string)$_POST['description_fa']), trim((string)$_POST['description_en']),
                (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM experience") + 1,
            ]
        );
        admin_flash('مورد جدید اضافه شد.');
    } elseif ($act === 'delete') {
        Database::run("DELETE FROM experience WHERE id = ?", [(int)($_POST['id'] ?? 0)]);
        admin_flash('مورد حذف شد.');
    } elseif ($act === 'move') {
        $rid = (int)($_POST['id'] ?? 0);
        $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
        $r = Database::one("SELECT sort_order FROM experience WHERE id = ?", [$rid]);
        if ($r) {
            $cur = (int)$r['sort_order'];
            $other = Database::one("SELECT id, sort_order FROM experience WHERE sort_order = ? LIMIT 1", [$cur + $dir]);
            if ($other) {
                Database::run("UPDATE experience SET sort_order = ? WHERE id = ?", [(int)$other['sort_order'], $rid]);
                Database::run("UPDATE experience SET sort_order = ? WHERE id = ?", [$cur, (int)$other['id']]);
            }
        }
    }
    redirect('experience.php');
}

$rows = Database::all("SELECT * FROM experience ORDER BY sort_order ASC, id ASC");
admin_head('تحصیلات و سوابق', 'experience');
?>
<div class="main-head"><h1>سوابق کاری و تحصیلی</h1></div>

<div class="card">
  <h2>فهرست (به ترتیب نمایش)</h2>
  <?php if (!$rows): ?><p class="muted">موردی ثبت نشده است.</p><?php endif; ?>
  <table class="tbl">
    <tr><th>نوع</th><th>عنوان</th><th>سازمان</th><th>دوره</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= $r['kind'] === 'education' ? '<span class="pill tag">تحصیلات</span>' : '<span class="pill on">کاری</span>' ?></td>
      <td><strong><?= e($r['title_fa']) ?></strong><br><span class="muted" dir="ltr"><?= e($r['title_en']) ?></span></td>
      <td><?= e($r['org_fa']) ?></td>
      <td><?= e($r['period_fa']) ?></td>
      <td>
        <div class="toolbar-row">
          <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="move"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="dir" value="up"><button class="btn small">↑</button></form>
          <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="move"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="dir" value="down"><button class="btn small">↓</button></form>
          <form method="post" onsubmit="return confirm('حذف شود؟')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">حذف</button></form>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="add">
  <h2>افزودن مورد جدید</h2>
  <div class="grid2">
    <div class="field"><label>نوع</label>
      <select name="kind"><option value="work">سابقه کاری</option><option value="education">تحصیلات</option></select>
    </div>
    <div class="field"><label>عنوان (فارسی) *</label><input type="text" name="title_fa" required></div>
    <div class="field"><label>Title (English)</label><input type="text" name="title_en" dir="ltr"></div>
    <div class="field"><label>سازمان / شرکت (فارسی)</label><input type="text" name="org_fa"></div>
    <div class="field"><label>Organization (English)</label><input type="text" name="org_en" dir="ltr"></div>
    <div class="field"><label>دوره (فارسی)</label><input type="text" name="period_fa" placeholder="۱۴۰۲ تاکنون"></div>
    <div class="field"><label>Period (English)</label><input type="text" name="period_en" dir="ltr" placeholder="2023 - Present"></div>
    <div class="field"><label>توضیح (فارسی)</label><textarea name="description_fa" rows="2"></textarea></div>
    <div class="field"><label>Description (English)</label><textarea name="description_en" rows="2" dir="ltr"></textarea></div>
  </div>
  <button class="btn primary" type="submit">افزودن</button>
</form>
<?php admin_foot(); ?>
