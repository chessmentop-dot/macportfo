<?php
/**
 * Admin — photo gallery.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');

    /** Accept http(s) external image URLs for the gallery. */
    $validUrl = function (string $u): ?string {
        $u = trim($u);
        if ($u === '') {
            return null;
        }
        if (!preg_match('#^https?://#i', $u) || !filter_var($u, FILTER_VALIDATE_URL)) {
            return null;
        }
        if (mb_strlen($u) > 500) {
            return null;
        }
        return $u;
    };

    if ($act === 'upload') {
        $extUrl = $validUrl((string)($_POST['url_image'] ?? ''));
        if ($extUrl !== null) {
            Database::run(
                "INSERT INTO photos (title_fa, title_en, image, sort_order, created_at) VALUES (?,?,?,?,?)",
                [trim((string)$_POST['title_fa']), trim((string)$_POST['title_en']), $extUrl,
                 (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM photos") + 1, date('Y-m-d H:i:s')]
            );
            admin_flash('عکس با لینک خارجی اضافه شد.');
        } elseif (!empty($_FILES['files']['name'][0])) {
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
            admin_flash('هیچ فایلی انتخاب نشده بود و آدرس معتبری هم وارد نشده بود.', 'err');
        }
    } elseif ($act === 'title') {
        Database::run(
            "UPDATE photos SET title_fa = ?, title_en = ? WHERE id = ?",
            [trim((string)$_POST['title_fa']), trim((string)$_POST['title_en']), (int)$_POST['id']]
        );
        admin_flash('عنوان عکس ذخیره شد.');
    } elseif ($act === 'seturl') {
        $extUrl = $validUrl((string)($_POST['url_image'] ?? ''));
        if ($extUrl !== null) {
            Database::run("UPDATE photos SET image = ? WHERE id = ?", [$extUrl, (int)$_POST['id']]);
            admin_flash('لینک عکس به‌روزرسانی شد.');
        } else {
            admin_flash('آدرس واردشده معتبر نیست (باید با http:// یا https:// شروع شود).', 'err');
        }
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

/** Display helper: absolute URL for http(s), site-relative otherwise. */
$photoSrc = function (string $image): string {
    return preg_match('#^https?://#i', $image) ? $image : '../' . $image;
};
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
  <div class="field" style="margin-top:6px"><label>یا آدرس اینترنتی عکس (اختیاری) — بدون آپلود، مثلاً <span dir="ltr">https://example.com/pic.jpg</span></label>
    <input type="url" name="url_image" dir="ltr" placeholder="https://..."></div>
  <p class="muted" style="margin:4px 0 10px">اگر «آدرس اینترنتی» پر شده باشد، از لینک استفاده می‌شود و فایل آپلودشده نادیده گرفته می‌شود.</p>
  <button class="btn primary" type="submit">آپلود</button>
</form>

<div class="card">
  <h2>عکس‌ها</h2>
  <?php if (!$rows): ?><p class="muted">هنوز عکسی نیست.</p><?php endif; ?>
  <table class="tbl">
    <tr><th></th><th>عنوان (فارسی)</th><th>Title (EN)</th><th>فایل</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e($photoSrc($r['image'])) ?>" target="_blank"><img class="rowimg" src="<?= e($photoSrc($r['image'])) ?>" alt=""></a></td>
      <td>
        <form method="post" class="toolbar-row">
          <?= csrf_field() ?><input type="hidden" name="act" value="title"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="text" name="title_fa" value="<?= e($r['title_fa']) ?>" style="max-width:180px">
          <input type="text" name="title_en" value="<?= e($r['title_en']) ?>" dir="ltr" style="max-width:180px">
          <button class="btn small">ذخیره</button>
        </form>
      </td>
      <td class="muted" dir="ltr"><?= e($r['title_en']) ?></td>
      <td class="muted" dir="ltr" style="max-width:220px; overflow:hidden; text-overflow:ellipsis"><span title="<?= e($r['image']) ?>"><?= e($r['image']) ?></span>
        <?php if (preg_match('#^https?://#i', (string)$r['image'])): ?><span class="badge" style="background:#e7f0ff;color:#2b5db8;border-radius:8px;padding:1px 8px;font-size:11px">لینک خارجی</span><?php endif; ?>
      </td>
      <td>
        <form method="post" class="toolbar-row" style="margin-bottom:6px">
          <?= csrf_field() ?><input type="hidden" name="act" value="seturl"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <input type="url" name="url_image" dir="ltr" placeholder="https://..." style="max-width:190px; font-size:12px">
          <button class="btn small">تبدیل به لینک</button>
        </form>
        <form method="post" onsubmit="return confirm('حذف شود؟')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">حذف</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_foot(); ?>
