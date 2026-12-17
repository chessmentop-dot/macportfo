<?php
/**
 * Admin — music tracks.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');
    if ($act === 'add') {
        $url = trim((string)$_POST['url']);
        $up = store_upload('file', 'music', ['mp3'], 30);
        if ($up) {
            $url = $up;
        }
        $cover = trim((string)$_POST['cover']);
        $upCover = store_upload('cover_file', 'music', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 8);
        if ($upCover) {
            $cover = $upCover;
        }
        if ($url !== '') {
            Database::run(
                "INSERT INTO tracks (title_fa, title_en, artist, cover, url, sort_order) VALUES (?,?,?,?,?,?)",
                [
                    trim((string)$_POST['title_fa']), trim((string)$_POST['title_en']),
                    trim((string)$_POST['artist']), $cover, $url,
                    (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM tracks") + 1,
                ]
            );
            admin_flash('آهنگ اضافه شد.');
        } else {
            admin_flash('یک فایل MP3 آپلود یا آدرس URL وارد کنید.', 'err');
        }
    } elseif ($act === 'delete') {
        $t = Database::one("SELECT cover, url FROM tracks WHERE id = ?", [(int)$_POST['id']]);
        if ($t) {
            delete_upload($t['cover']);
            delete_upload($t['url']);
        }
        Database::run("DELETE FROM tracks WHERE id = ?", [(int)$_POST['id']]);
        admin_flash('آهنگ حذف شد.');
    }
    redirect('music');
}

$rows = Database::all("SELECT * FROM tracks ORDER BY sort_order ASC, id ASC");
admin_head('موسیقی', 'music');
?>
<div class="main-head"><h1>آهنگ‌ها (<?= count($rows) ?>)</h1></div>

<form method="post" enctype="multipart/form-data" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="add">
  <h2>افزودن آهنگ</h2>
  <div class="grid2">
    <div class="field"><label>عنوان (فارسی) *</label><input type="text" name="title_fa" required></div>
    <div class="field"><label>Title (English) *</label><input type="text" name="title_en" dir="ltr" required></div>
    <div class="field"><label>هنرمند</label><input type="text" name="artist"></div>
    <div class="field"><label>فایل MP3 (حداکثر ۳۰MB) — یا آدرس زیر</label><input type="file" name="file" accept=".mp3"></div>
    <div class="field"><label>یا آدرس فایل صوتی (URL)</label><input type="url" name="url" dir="ltr" placeholder="https://…/song.mp3"></div>
    <div class="field"><label>کاور — آپلود</label><input type="file" name="cover_file" accept=".jpg,.jpeg,.png,.webp,.svg" data-imgedit></div>
    <div class="field"><label>کاور — یا مسیر/URL</label><input type="text" name="cover" dir="ltr" placeholder="assets/img/media/music-1.svg"></div>
  </div>
  <button class="btn primary" type="submit">افزودن آهنگ</button>
</form>

<div class="card">
  <h2>فهرست پخش</h2>
  <?php if (!$rows): ?><p class="muted">آهنگی نیست.</p><?php endif; ?>
  <table class="tbl">
    <tr><th></th><th>عنوان</th><th>هنرمند</th><th>فایل</th><th></th></tr>
    <?php foreach ($rows as $r): ?>
    <tr>
      <td><?php if ($r['cover']): ?><img class="thumb" src="../<?= e($r['cover']) ?>" alt=""><?php endif; ?></td>
      <td><strong><?= e($r['title_fa']) ?></strong><br><span class="muted" dir="ltr"><?= e($r['title_en']) ?></span></td>
      <td><?= e($r['artist']) ?></td>
      <td class="muted" dir="ltr" style="max-width:260px; overflow:hidden; text-overflow:ellipsis"><?= e($r['url']) ?></td>
      <td>
        <form method="post" onsubmit="return confirm('حذف شود؟')"><?= csrf_field() ?><input type="hidden" name="act" value="delete"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><button class="btn small danger">حذف</button></form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
</div>
<?php admin_foot(); ?>
