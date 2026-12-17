<?php
/**
 * Admin — skills categories.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'save') {
        $ids = array_map('intval', (array)($_POST['ids'] ?? []));
        foreach ($ids as $rid) {
            $catFa = trim((string)($_POST['cat_fa'][$rid] ?? ''));
            $catEn = trim((string)($_POST['cat_en'][$rid] ?? ''));
            $items = comma_to_array((string)($_POST['items'][$rid] ?? ''));
            if ($catFa === '' && $catEn === '') {
                continue;
            }
            $exists = Database::one("SELECT id FROM skills WHERE id = ?", [$rid]);
            if ($exists) {
                Database::run(
                    "UPDATE skills SET category_fa=?, category_en=?, items_json=? WHERE id=?",
                    [$catFa, $catEn, json_encode($items, JSON_UNESCAPED_UNICODE), $rid]
                );
            }
        }
        admin_flash('مهارت‌ها ذخیره شدند.');
    } elseif ($act === 'add') {
        $catFa = trim((string)($_POST['new_cat_fa'] ?? ''));
        $catEn = trim((string)($_POST['new_cat_en'] ?? ''));
        $items = comma_to_array((string)($_POST['new_items'] ?? ''));
        if ($catFa !== '' || $catEn !== '') {
            $max = (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM skills") + 1;
            Database::run(
                "INSERT INTO skills (category_fa, category_en, items_json, sort_order) VALUES (?,?,?,?)",
                [$catFa, $catEn, json_encode($items, JSON_UNESCAPED_UNICODE), $max]
            );
            admin_flash('دسته جدید اضافه شد.');
        }
    } elseif ($act === 'delete') {
        Database::run("DELETE FROM skills WHERE id = ?", [(int)($_POST['id'] ?? 0)]);
        admin_flash('دسته حذف شد.');
    } elseif ($act === 'move') {
        $rid = (int)($_POST['id'] ?? 0);
        $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
        $r = Database::one("SELECT sort_order FROM skills WHERE id = ?", [$rid]);
        if ($r) {
            $cur = (int)$r['sort_order'];
            $other = Database::one("SELECT id, sort_order FROM skills WHERE sort_order = ? LIMIT 1", [$cur + $dir]);
            if ($other) {
                Database::run("UPDATE skills SET sort_order = ? WHERE id = ?", [(int)$other['sort_order'], $rid]);
                Database::run("UPDATE skills SET sort_order = ? WHERE id = ?", [$cur, (int)$other['id']]);
            }
        }
    }
    redirect('skills.php');
}

$rows = Database::all("SELECT * FROM skills ORDER BY sort_order ASC, id ASC");
admin_head('مهارت‌ها', 'skills');
?>
<div class="main-head"><h1>مهارت‌ها</h1></div>

<form method="post">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="save">
  <div class="card">
    <?php if (!$rows): ?><p class="muted">هنوز دسته‌ای ندارید.</p><?php endif; ?>
    <?php foreach ($rows as $r): ?>
    <fieldset>
      <legend>دسته #<?= (int)$r['id'] ?></legend>
      <input type="hidden" name="ids[]" value="<?= (int)$r['id'] ?>">
      <div class="grid2">
        <div class="field"><label>نام دسته (فارسی)</label><input type="text" name="cat_fa[<?= (int)$r['id'] ?>]" value="<?= e($r['category_fa']) ?>"></div>
        <div class="field"><label>Category (English)</label><input type="text" name="cat_en[<?= (int)$r['id'] ?>]" value="<?= e($r['category_en']) ?>" dir="ltr"></div>
      </div>
      <div class="field"><label>مهارت‌ها (با ویرگول جدا کنید)</label>
        <input type="text" name="items[<?= (int)$r['id'] ?>]" value="<?= e(implode('، ', json_decode((string)$r['items_json'], true) ?: [])) ?>">
      </div>
      <div class="toolbar-row">
        <button class="btn small" type="submit" name="act2" value="">ذخیره این دسته</button>
      </div>
    </fieldset>
    <?php endforeach; ?>
    <button class="btn primary" type="submit" onclick="this.form.act.value='save'">ذخیره همه</button>
  </div>
</form>

<div class="grid2">
  <form method="post" class="card">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="add">
    <h2>افزودن دسته جدید</h2>
    <div class="field"><label>نام دسته (فارسی)</label><input type="text" name="new_cat_fa"></div>
    <div class="field"><label>Category (English)</label><input type="text" name="new_cat_en" dir="ltr"></div>
    <div class="field"><label>مهارت‌ها (با ویرگول)</label><input type="text" name="new_items"></div>
    <button class="btn primary" type="submit">افزودن</button>
  </form>

  <div class="card">
    <h2>حذف و جابجایی</h2>
    <table class="tbl">
      <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= e($r['category_fa']) ?></td>
        <td>
          <div class="toolbar-row">
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="move"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="dir" value="up"><button class="btn small">↑</button></form>
            <form method="post"><?= csrf_field() ?><input type="hidden" name="act" value="move"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="dir" value="down"><button class="btn small">↓</button></form>
            <form method="post" onsubmit="return confirm('این دسته حذف شود؟')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">حذف</button></form>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </table>
  </div>
</div>
<?php admin_foot(); ?>
