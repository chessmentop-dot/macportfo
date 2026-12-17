<?php
/**
 * Admin — add/edit project.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

$id = (int)($_GET['id'] ?? 0);
$row = $id ? Database::one("SELECT * FROM projects WHERE id = ?", [$id]) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $title_fa = trim((string)$_POST['title_fa']);
    $title_en = trim((string)$_POST['title_en']);
    $slug = trim((string)$_POST['slug']);
    if ($slug === '') {
        $slug = slugify($title_en !== '' ? $title_en : $title_fa);
    }
    $slug = mb_substr($slug, 0, 190);

    // uniqueness
    $dup = Database::one("SELECT id FROM projects WHERE slug = ? AND id != ?", [$slug, $id]);
    if ($dup) {
        $slug .= '-' . bin2hex(random_bytes(2));
    }

    $tags = comma_to_array((string)$_POST['tags']);
    $cover = trim((string)$_POST['cover_path']);
    $upCover = store_upload('cover_file', 'projects', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 8);
    if ($upCover) {
        delete_upload($cover);
        $cover = $upCover;
    }

    // gallery: existing paths (from hidden inputs) + new uploads
    $images = [];
    foreach ((array)($_POST['img_path'] ?? []) as $p) {
        $p = trim((string)$p);
        if ($p !== '') {
            $images[] = $p;
        }
    }
    if (!empty($_FILES['img_files']['name'][0])) {
        $n = count($_FILES['img_files']['name']);
        for ($i = 0; $i < $n; $i++) {
            $_FILES['single_img'] = [
                'name' => $_FILES['img_files']['name'][$i],
                'type' => $_FILES['img_files']['type'][$i] ?? null,
                'tmp_name' => $_FILES['img_files']['tmp_name'][$i],
                'error' => $_FILES['img_files']['error'][$i],
                'size' => $_FILES['img_files']['size'][$i],
            ];
            $up = store_upload('single_img', 'projects', ['jpg', 'jpeg', 'png', 'webp', 'svg'], 8);
            if ($up) {
                $images[] = $up;
            }
        }
    }

    $vals = [
        'slug' => $slug,
        'title_fa' => $title_fa,
        'title_en' => $title_en,
        'summary_fa' => trim((string)$_POST['summary_fa']),
        'summary_en' => trim((string)$_POST['summary_en']),
        'description_fa' => trim((string)$_POST['description_fa']),
        'description_en' => trim((string)$_POST['description_en']),
        'tags_json' => json_encode($tags, JSON_UNESCAPED_UNICODE),
        'cover' => $cover,
        'images_json' => json_encode($images, JSON_UNESCAPED_UNICODE),
        'live_url' => trim((string)$_POST['live_url']),
        'repo_url' => trim((string)$_POST['repo_url']),
        'year' => trim((string)$_POST['year']),
        'featured' => isset($_POST['featured']) ? 1 : 0,
        'status' => isset($_POST['status']) ? 1 : 0,
    ];

    if ($id) {
        Database::run(
            "UPDATE projects SET slug=?, title_fa=?, title_en=?, summary_fa=?, summary_en=?, description_fa=?, description_en=?,
             tags_json=?, cover=?, images_json=?, live_url=?, repo_url=?, year=?, featured=?, status=? WHERE id=?",
            [...array_values($vals), $id]
        );
        admin_flash('پروژه ذخیره شد.');
    } else {
        $maxSort = (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM projects") + 1;
        Database::run(
            "INSERT INTO projects (slug, title_fa, title_en, summary_fa, summary_en, description_fa, description_en,
             tags_json, cover, images_json, live_url, repo_url, year, featured, status, created_at, sort_order)
             VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?," . $maxSort . ")",
            [...array_values($vals), date('Y-m-d H:i:s')]
        );
        $id = Database::lastId();
        admin_flash('پروژه جدید ساخته شد.');
    }
    redirect('project_edit?id=' . $id);
}

admin_head($id ? 'ویرایش پروژه' : 'پروژه جدید', 'projects');
$v = fn(string $k) => e((string)($row[$k] ?? ''));
$tags = $row ? implode('، ', json_decode((string)$row['tags_json'], true) ?: []) : '';
$images = $row ? (json_decode((string)$row['images_json'], true) ?: []) : [];
?>
<div class="main-head">
  <h1><?= $id ? 'ویرایش پروژه' : 'پروژه جدید' ?></h1>
  <div class="actions">
    <a class="btn" href="projects">بازگشت به فهرست</a>
    <?php if ($id): ?><a class="btn" href="../" target="_blank">مشاهده در سایت ↗</a><?php endif; ?>
  </div>
</div>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="card">
    <h2>اطلاعات اصلی</h2>
    <div class="grid2">
      <div class="field"><label>عنوان (فارسی) *</label><input type="text" name="title_fa" required value="<?= $v('title_fa') ?>"></div>
      <div class="field"><label>Title (English) *</label><input type="text" name="title_en" required value="<?= $v('title_en') ?>" dir="ltr"></div>
      <div class="field"><label>اسلاگ (آدرس) — خالی بگذارید تا خودکار ساخته شود</label><input type="text" name="slug" value="<?= $v('slug') ?>" dir="ltr"></div>
      <div class="field"><label>سال</label><input type="text" name="year" value="<?= $v('year') ?>" placeholder="1403"></div>
      <div class="field"><label>خلاصه کوتاه (فارسی) — در کارت پروژه نمایش داده می‌شود</label><textarea name="summary_fa" rows="2"><?= $v('summary_fa') ?></textarea></div>
      <div class="field"><label>Short summary (English)</label><textarea name="summary_en" rows="2" dir="ltr"><?= $v('summary_en') ?></textarea></div>
    </div>
  </div>

  <div class="card">
    <h2>توضیحات کامل</h2>
    <p class="muted" style="margin:-6px 0 12px">می‌توانید از <b>**بولد**</b>، <b>*ایتالیک*</b> و لیست با <span class="kbd">-</span> استفاده کنید.</p>
    <div class="grid2">
      <div class="field"><label>توضیحات (فارسی)</label><textarea name="description_fa" rows="8"><?= $v('description_fa') ?></textarea></div>
      <div class="field"><label>Description (English)</label><textarea name="description_en" rows="8" dir="ltr"><?= $v('description_en') ?></textarea></div>
    </div>
  </div>

  <div class="card">
    <h2>تصاویر</h2>
    <div class="grid2">
      <div>
        <?php if ($row['cover'] ?? null): ?><img class="img-prev" src="../<?= e($row['cover']) ?>" alt=""><br><br><?php endif; ?>
        <div class="field"><label>آپلود تصویر کاور</label><input type="file" name="cover_file" accept=".jpg,.jpeg,.png,.webp,.svg" data-imgedit></div>
        <div class="field"><label>یا مسیر کاور از قبل آپلودشده</label><input type="text" name="cover_path" value="<?= $v('cover') ?>" dir="ltr" placeholder="assets/img/media/cover-1.svg"></div>
      </div>
      <div>
        <div class="field"><label>آپلود چند عکس برای گالری پروژه</label><input type="file" name="img_files[]" accept=".jpg,.jpeg,.png,.webp,.svg" multiple data-imgedit></div>
        <p class="muted">عکس‌های فعلی گالری:</p>
        <div class="toolbar-row">
          <?php foreach ($images as $im): ?>
            <span class="toolbar-row" style="border:1px solid var(--line); border-radius:10px; padding:6px">
              <img class="thumb" src="../<?= e($im) ?>" alt="">
              <input type="hidden" name="img_path[]" value="<?= e($im) ?>">
              <button type="button" class="btn small danger" onclick="this.closest('span').remove()">×</button>
            </span>
          <?php endforeach; ?>
        </div>
        <p class="hint muted" style="margin-top:6px">برای نگه‌داشتن عکس‌ها کاری نکنید؛ با دکمه × حذفشان کنید. (با ذخیره اعمال می‌شود)</p>
      </div>
    </div>
  </div>

  <div class="card">
    <h2>لینک‌ها و برچسب‌ها</h2>
    <div class="grid2">
      <div class="field"><label>لینک دموی زنده</label><input type="url" name="live_url" value="<?= $v('live_url') ?>" dir="ltr"></div>
      <div class="field"><label>لینک سورس‌کد (GitHub)</label><input type="url" name="repo_url" value="<?= $v('repo_url') ?>" dir="ltr"></div>
      <div class="field"><label>برچسب‌ها (با ویرگول جدا کنید)</label><input type="text" name="tags" value="<?= e($tags) ?>" placeholder="Laravel, Vue, MySQL"></div>
    </div>
    <div class="toolbar-row" style="margin-top:6px">
      <label class="toolbar-row" style="gap:6px"><input type="checkbox" name="featured" <?= ($row['featured'] ?? 0) ? 'checked' : '' ?>> پروژه ویژه (در فیلتر «ویژه» سافاری نمایش داده می‌شود)</label>
      <label class="toolbar-row" style="gap:6px"><input type="checkbox" name="status" <?= ($row ? (int)$row['status'] : 1) ? 'checked' : '' ?>> نمایش در سایت</label>
    </div>
  </div>

  <button class="btn primary" type="submit">ذخیره پروژه</button>
</form>
<?php admin_foot(); ?>
