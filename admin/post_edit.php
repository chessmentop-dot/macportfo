<?php
/**
 * Admin — add/edit blog post.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

$id = (int)($_GET['id'] ?? 0);
$row = $id ? Database::one("SELECT * FROM posts WHERE id = ?", [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title_fa = trim((string)$_POST['title_fa']);
    $title_en = trim((string)$_POST['title_en']);
    $slug = trim((string)$_POST['slug']);
    if ($slug === '') {
        $slug = slugify($title_en !== '' ? $title_en : $title_fa);
    }
    $slug = mb_substr($slug, 0, 190);
    $dup = Database::one("SELECT id FROM posts WHERE slug = ? AND id != ?", [$slug, $id]);
    if ($dup) {
        $slug .= '-' . bin2hex(random_bytes(2));
    }

    $cover = trim((string)$_POST['cover_path']);
    $up = store_upload('cover_file', 'photos', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 8);
    if ($up) {
        delete_upload($cover);
        $cover = $up;
    }

    $published = trim((string)$_POST['published_at']);
    $published = $published !== '' ? str_replace('T', ' ', $published) . ':00' : date('Y-m-d H:i:s');

    $vals = [
        'slug' => $slug,
        'title_fa' => $title_fa,
        'title_en' => $title_en,
        'excerpt_fa' => trim((string)$_POST['excerpt_fa']),
        'excerpt_en' => trim((string)$_POST['excerpt_en']),
        'body_fa' => trim((string)$_POST['body_fa']),
        'body_en' => trim((string)$_POST['body_en']),
        'cover' => $cover,
        'status' => isset($_POST['status']) ? 1 : 0,
        'published_at' => $published,
    ];

    if ($id) {
        Database::run(
            "UPDATE posts SET slug=?, title_fa=?, title_en=?, excerpt_fa=?, excerpt_en=?, body_fa=?, body_en=?, cover=?, status=?, published_at=? WHERE id=?",
            [...array_values($vals), $id]
        );
        admin_flash('نوشته ذخیره شد.');
    } else {
        Database::run(
            "INSERT INTO posts (slug, title_fa, title_en, excerpt_fa, excerpt_en, body_fa, body_en, cover, status, published_at, created_at)
             VALUES (?,?,?,?,?,?,?,?,?,?,?)",
            [...array_values($vals), date('Y-m-d H:i:s')]
        );
        $id = Database::lastId();
        admin_flash('نوشته جدید ساخته شد.');
    }
    redirect('post_edit?id=' . $id);
}

admin_head($id ? 'ویرایش نوشته' : 'نوشته جدید', 'posts');
$v = fn(string $k) => e((string)($row[$k] ?? ''));
$published = $row && $row['published_at'] ? substr((string)$row['published_at'], 0, 16) : date('Y-m-d\TH:i');
?>
<div class="main-head">
  <h1><?= $id ? 'ویرایش نوشته' : 'نوشته جدید' ?></h1>
  <div class="actions"><a class="btn" href="posts">بازگشت</a></div>
</div>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>
  <div class="card">
    <h2>اطلاعات اصلی</h2>
    <div class="grid2">
      <div class="field"><label>عنوان (فارسی) *</label><input type="text" name="title_fa" required value="<?= $v('title_fa') ?>"></div>
      <div class="field"><label>Title (English) *</label><input type="text" name="title_en" required value="<?= $v('title_en') ?>" dir="ltr"></div>
      <div class="field"><label>اسلاگ — خالی بگذارید تا خودکار شود</label><input type="text" name="slug" value="<?= $v('slug') ?>" dir="ltr"></div>
      <div class="field"><label>تاریخ انتشار</label><input type="datetime-local" name="published_at" value="<?= e($published) ?>" dir="ltr"></div>
    </div>
    <div class="grid2">
      <div class="field"><label>خلاصه (فارسی)</label><textarea name="excerpt_fa" rows="2"><?= $v('excerpt_fa') ?></textarea></div>
      <div class="field"><label>Excerpt (English)</label><textarea name="excerpt_en" rows="2" dir="ltr"><?= $v('excerpt_en') ?></textarea></div>
    </div>
  </div>

  <div class="card">
    <h2>متن نوشته</h2>
    <p class="muted" style="margin:-6px 0 12px">
      پشتیبانی از مارک‌داون ساده: <span class="kbd">## تیتر</span> <span class="kbd">**بولد**</span> <span class="kbd">*ایتالیک*</span> <span class="kbd">`کد`</span> <span class="kbd">``` بلوک کد ```</span> <span class="kbd">- لیست</span> <span class="kbd">[متن](https://لینک)</span>
    </p>
    <div class="grid2">
      <div class="field"><label>متن (فارسی)</label><textarea name="body_fa" rows="14"><?= $v('body_fa') ?></textarea></div>
      <div class="field"><label>Body (English)</label><textarea name="body_en" rows="14" dir="ltr"><?= $v('body_en') ?></textarea></div>
    </div>
  </div>

  <div class="card">
    <h2>کاور</h2>
    <div class="grid2">
      <div>
        <?php if ($row['cover'] ?? null): ?><img class="img-prev" src="../<?= e($row['cover']) ?>" alt=""><br><br><?php endif; ?>
        <div class="field"><label>آپلود تصویر کاور</label><input type="file" name="cover_file" accept=".jpg,.jpeg,.png,.webp,.svg" data-imgedit></div>
      </div>
      <div class="field"><label>یا مسیر کاور از قبل آپلودشده</label><input type="text" name="cover_path" value="<?= $v('cover') ?>" dir="ltr" placeholder="assets/img/media/post-1.svg"></div>
    </div>
    <label class="toolbar-row" style="gap:6px"><input type="checkbox" name="status" <?= ($row ? (int)$row['status'] : 1) ? 'checked' : '' ?>> منتشر شده</label>
  </div>

  <button class="btn primary" type="submit">ذخیره نوشته</button>
</form>
<?php admin_foot(); ?>
