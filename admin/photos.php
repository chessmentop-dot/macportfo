<?php
/**
 * Admin — photo gallery.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'upload') {
        if (!empty($_FILES['files']['name'][0])) {
            $n = count($_FILES['files']['name']);
            $ok = 0;
            for ($i = 0; $i < $n; $i++) {
                $_FILES['one'] = [
                    'name' => $_FILES['files']['name'][$i],
                    'type' => $_FILES['files']['type'][$i] ?? null,
                    'tmp_name' => $_FILES['files']['tmp_name'][$i],
                    'error' => $_FILES['files']['error'][$i],
                    'size' => $_FILES['files']['size'][$i],
                ];
                $up = store_upload('one', 'photos', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 10);
                if ($up) {
                    Database::run(
                        "INSERT INTO photos (title_fa, title_en, image, sort_order, created_at) VALUES (?,?,?,?,?)",
                        [trim((string)$_POST['title_fa']), trim((string)$_POST['title_en']), $up,
                         (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM photos") + 1, date('Y-m-d H:i:s')]
                    );
                    $ok++;
                }
            }
            admin_flash("$ok عکس آپلود شد.");
        } else {
            admin_flash('هیچ فایلی انتخاب نشده بود.', 'err');
        }
    } elseif ($act === 'title') {
        Database::run(
            "UPDATE photos SET title_fa = ?, title_en = ? WHERE id = ?",
            [trim((string)$_POST['title_fa']), trim((string)$_POST['title_en']), (int)$_POST['id']]
        );
        admin_flash('عنوان عکس ذخیره شد.');
    } elseif ($act === 'delete') {
        $p = Database::one("SELECT image FROM photos WHERE id = ?", [(int)$_POST['id']]);
        if ($p) {
            delete_upload($p['image']);
        }
        Database::run("DELETE FROM photos WHERE id = ?", [(int)$_POST['id']]);
        admin_flash('عکس حذف شد.');
    }
    redirect('photos');
}

$rows = Database::all("SELECT * FROM photos ORDER BY sort_order ASC, id ASC");
admin_head('گالری عکس', 'photos');
?>
<div class="main-head"><h1>گالری عکس (<?= count($rows) ?>)</h1></div>

<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="upload">
  <h2>آپلود عکس جدید</h2>
  <div class="grid2">
    <div class="field"><label>عنوان مشترک (فارسی) — اختیاری</label><input type="text" name="title_fa"></div>
    <div class="field"><label>Title (English) — optional</label><input type="text" name="title_en" dir="ltr"></div>
  </div>
  <div class="field"><label>انتخاب فایل‌ها (می‌توانید چند عکس همزمان انتخاب کنید)</label><input type="file" name="files[]" accept=".jpg,.jpeg,.png,.webp,.svg" multiple data-imgedit></div>
  <button class="btn primary" type="submit">آپلود</button>
</form>

<div class="card">
  <h2>عکس‌ها</h2>
  <?php if (!$rows): ?><p class="muted">هنوز عکسی نیست.</p><?php endif; ?>
  <table class="tbl">
    <tr><th></th><th>عنوان (فارسی)</th><th>Title (EN)</th><th>فایل</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="../<?= e($r['image']) ?>" target="_blank"><img class="rowimg" src="../<?= e($r['image']) ?>" alt=""></a></td>
      <td>
        <form method="post" class="toolbar-row">
          <?= csrf_field() ?><input type="hidden" name="act" value="title"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="text" name="title_fa" value="<?= e($r['title_fa']) ?>" style="max-width:180px">
          <input type="text" name="title_en" value="<?= e($r['title_en']) ?>" dir="ltr" style="max-width:180px">
          <button class="btn small">ذخیره</button>
        </form>
      </td>
      <td class="muted" dir="ltr"><?= e($r['title_en']) ?></td>
      <td class="muted" dir="ltr" style="max-width:220px; overflow:hidden; text-overflow:ellipsis"><?= e($r['image']) ?></td>
      <td>
        <form method="post" onsubmit="return confirm('حذف شود؟')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">حذف</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_foot(); ?>
