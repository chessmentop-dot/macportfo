<?php
/**
 * Admin — profile & about-me (bilingual) + socials + avatar/resume upload.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

function profile_form_save(): void
{
    csrf_check();
    $set = [
        'profile_name_fa' => trim((string)$_POST['name_fa']),
        'profile_name_en' => trim((string)$_POST['name_en']),
        'profile_initials' => trim((string)$_POST['initials']),
        'profile_role_fa' => trim((string)$_POST['role_fa']),
        'profile_role_en' => trim((string)$_POST['role_en']),
        'profile_headline_fa' => trim((string)$_POST['headline_fa']),
        'profile_headline_en' => trim((string)$_POST['headline_en']),
        'profile_location_fa' => trim((string)$_POST['location_fa']),
        'profile_location_en' => trim((string)$_POST['location_en']),
        'profile_email' => trim((string)$_POST['email']),
        'profile_phone' => trim((string)$_POST['phone']),
        'profile_website' => trim((string)$_POST['website']),
        'profile_availability_fa' => trim((string)$_POST['availability_fa']),
        'profile_availability_en' => trim((string)$_POST['availability_en']),
        'profile_education_fa' => trim((string)$_POST['education_fa']),
        'profile_education_en' => trim((string)$_POST['education_en']),
        'profile_university_fa' => trim((string)$_POST['university_fa']),
        'profile_university_en' => trim((string)$_POST['university_en']),
        'profile_summary_fa' => trim((string)$_POST['summary_fa']),
        'profile_summary_en' => trim((string)$_POST['summary_en']),
        'profile_focus_fa' => trim((string)$_POST['focus_fa']),
        'profile_focus_en' => trim((string)$_POST['focus_en']),
        'profile_motto_fa' => trim((string)$_POST['motto_fa']),
        'profile_motto_en' => trim((string)$_POST['motto_en']),
        'fun_facts_fa' => trim((string)$_POST['facts_fa']),
        'fun_facts_en' => trim((string)$_POST['facts_en']),
    ];
    foreach ($set as $k => $v) {
        setting_set($k, $v);
    }

    // socials: parallel arrays
    $labels = $_POST['soc_label'] ?? [];
    $handles = $_POST['soc_handle'] ?? [];
    $hrefs = $_POST['soc_href'] ?? [];
    $socials = [];
    if (is_array($labels)) {
        $n = count($labels);
        for ($i = 0; $i < $n; $i++) {
            $label = trim((string)($labels[$i] ?? ''));
            $href = trim((string)($hrefs[$i] ?? ''));
            if ($label === '' && $href === '') {
                continue;
            }
            $socials[] = [
                'id' => preg_replace('/[^a-z0-9]+/', '', strtolower((string)($labels[$i] ?? ''))) ?: ('s' . $i),
                'label' => $label,
                'handle' => trim((string)($handles[$i] ?? '')),
                'href' => $href,
            ];
        }
    }
    setting_set('socials_json', json_encode($socials, JSON_UNESCAPED_UNICODE));

    // uploads
    $avatar = store_upload('avatar_file', 'avatar', ['jpg', 'jpeg', 'png', 'webp'], 6);
    if ($avatar) {
        delete_upload(settings('profile_avatar'));
        setting_set('profile_avatar', $avatar);
    }
    $resume = store_upload('resume_file', 'avatar', ['pdf'], 10);
    if ($resume) {
        delete_upload(settings('profile_resume_pdf'));
        setting_set('profile_resume_pdf', $resume);
    }

    admin_flash('پروفایل با موفقیت ذخیره شد.');
    redirect('profile');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    profile_form_save();
}

$g = fn(string $k, string $d = '') => e((string)settings($k, $d));
admin_head('درباره من و پروفایل', 'profile');
?>
<div class="main-head">
  <h1>درباره من و پروفایل</h1>
</div>

<form method="post" enctype="multipart/form-data">
  <?= csrf_field() ?>

  <div class="card">
    <h2>هویت</h2>
    <div class="grid2">
      <div class="field"><label>نام (فارسی)</label><input type="text" name="name_fa" value="<?= $g('profile_name_fa') ?>"></div>
      <div class="field"><label>Name (English)</label><input type="text" name="name_en" value="<?= $g('profile_name_en') ?>" dir="ltr"></div>
      <div class="field"><label>حروف اول (برای آواتار پیش‌فرض)</label><input type="text" name="initials" value="<?= $g('profile_initials') ?>" dir="ltr" maxlength="4"></div>
      <div class="field"><label>عنوان شغلی (فارسی)</label><input type="text" name="role_fa" value="<?= $g('profile_role_fa') ?>"></div>
      <div class="field"><label>Job title (English)</label><input type="text" name="role_en" value="<?= $g('profile_role_en') ?>" dir="ltr"></div>
      <div class="field"><label>هدلاین (فارسی) — زیر عنوان صفحه نمایش داده می‌شود</label><input type="text" name="headline_fa" value="<?= $g('profile_headline_fa') ?>"></div>
      <div class="field"><label>Headline (English)</label><input type="text" name="headline_en" value="<?= $g('profile_headline_en') ?>" dir="ltr"></div>
      <div class="field"><label>موقعیت مکانی (فارسی)</label><input type="text" name="location_fa" value="<?= $g('profile_location_fa') ?>"></div>
      <div class="field"><label>Location (English)</label><input type="text" name="location_en" value="<?= $g('profile_location_en') ?>" dir="ltr"></div>
    </div>
  </div>

  <div class="card">
    <h2>راه‌های ارتباط</h2>
    <div class="grid2">
      <div class="field"><label>ایمیل</label><input type="email" name="email" value="<?= $g('profile_email') ?>" dir="ltr"></div>
      <div class="field"><label>تلفن</label><input type="text" name="phone" value="<?= $g('profile_phone') ?>" dir="ltr"></div>
      <div class="field"><label>وب‌سایت</label><input type="url" name="website" value="<?= $g('profile_website') ?>" dir="ltr"></div>
      <div class="field"><label>وضعیت آماده‌به‌کاری (فارسی)</label><input type="text" name="availability_fa" value="<?= $g('profile_availability_fa') ?>"></div>
      <div class="field"><label>Availability (English)</label><input type="text" name="availability_en" value="<?= $g('profile_availability_en') ?>" dir="ltr"></div>
    </div>
  </div>

  <div class="card">
    <h2>متن «درباره من»</h2>
    <p class="muted" style="margin:-6px 0 12px">هر پاراگراف را با یک خط خالی از هم جدا کنید.</p>
    <div class="grid2">
      <div class="field"><label>خلاصه (فارسی)</label><textarea name="summary_fa" rows="7"><?= $g('profile_summary_fa') ?></textarea></div>
      <div class="field"><label>Summary (English)</label><textarea name="summary_en" rows="7" dir="ltr"><?= $g('profile_summary_en') ?></textarea></div>
    </div>
    <div class="grid2">
      <div class="field"><label>تمرکز فعلی (فارسی) — هر مورد در یک خط</label><textarea name="focus_fa" rows="4"><?= $g('profile_focus_fa') ?></textarea></div>
      <div class="field"><label>Focus (English) — one per line</label><textarea name="focus_en" rows="4" dir="ltr"><?= $g('profile_focus_en') ?></textarea></div>
      <div class="field"><label>شعار (فارسی)</label><input type="text" name="motto_fa" value="<?= $g('profile_motto_fa') ?>"></div>
      <div class="field"><label>Motto (English)</label><input type="text" name="motto_en" value="<?= $g('profile_motto_en') ?>" dir="ltr"></div>
      <div class="field"><label>حقایق جالب (فارسی) — هر مورد در یک خط</label><textarea name="facts_fa" rows="4"><?= $g('fun_facts_fa') ?></textarea></div>
      <div class="field"><label>Fun facts (English) — one per line</label><textarea name="facts_en" rows="4" dir="ltr"><?= $g('fun_facts_en') ?></textarea></div>
    </div>
  </div>

  <div class="card">
    <h2>تحصیلات</h2>
    <div class="grid2">
      <div class="field"><label>مدرک (فارسی)</label><input type="text" name="education_fa" value="<?= $g('profile_education_fa') ?>"></div>
      <div class="field"><label>Degree (English)</label><input type="text" name="education_en" value="<?= $g('profile_education_en') ?>" dir="ltr"></div>
      <div class="field"><label>دانشگاه (فارسی)</label><input type="text" name="university_fa" value="<?= $g('profile_university_fa') ?>"></div>
      <div class="field"><label>University (English)</label><input type="text" name="university_en" value="<?= $g('profile_university_en') ?>" dir="ltr"></div>
    </div>
  </div>

  <div class="card">
    <h2>شبکه‌های اجتماعی</h2>
    <p class="muted" style="margin:-6px 0 12px">مثال: برچسب «GitHub»، آیدی «@username»، لینک «https://github.com/username»</p>
    <div id="soc-rows">
      <?php
      $socials = Content::socials();
      if (!$socials) {
          $socials = [['id' => '', 'label' => '', 'handle' => '', 'href' => '']];
      }
      foreach ($socials as $s): ?>
      <div class="toolbar-row soc-row" style="margin-bottom:10px">
        <input type="text" name="soc_label[]" placeholder="برچسب" value="<?= e($s['label']) ?>" style="max-width:160px">
        <input type="text" name="soc_handle[]" placeholder="آیدی نمایشی" value="<?= e($s['handle']) ?>" style="max-width:220px">
        <input type="text" name="soc_href[]" placeholder="https://…" value="<?= e($s['href']) ?>" dir="ltr">
        <button type="button" class="btn danger small" onclick="this.parentElement.remove()">حذف</button>
      </div>
      <?php endforeach; ?>
    </div>
    <button type="button" class="btn small" id="soc-add">+ افزودن شبکه</button>
  </div>

  <div class="card">
    <h2>تصویر پروفایل و رزومه</h2>
    <div class="grid2">
      <div>
        <?php if (settings('profile_avatar')): ?>
          <img class="img-prev" src="../<?= e(settings('profile_avatar')) ?>" alt="avatar"><br><br>
        <?php endif; ?>
        <div class="field"><label>تصویر پروفایل (JPG / PNG / WebP — حداکثر ۶MB)</label><input type="file" name="avatar_file" accept=".jpg,.jpeg,.png,.webp" data-imgedit></div>
      </div>
      <div>
        <?php if (settings('profile_resume_pdf')): ?>
          <p class="muted">فایل فعلی: <a href="../<?= e(settings('profile_resume_pdf')) ?>" target="_blank"><?= e(basename((string)settings('profile_resume_pdf'))) ?></a></p>
        <?php endif; ?>
        <div class="field"><label>رزومه PDF (حداکثر ۱۰MB)</label><input type="file" name="resume_file" accept=".pdf"></div>
      </div>
    </div>
  </div>

  <button class="btn primary" type="submit">ذخیره تغییرات</button>
</form>

<script>
document.getElementById('soc-add').addEventListener('click', () => {
  const row = document.createElement('div');
  row.className = 'toolbar-row soc-row';
  row.style.marginBottom = '10px';
  row.innerHTML = `
    <input type="text" name="soc_label[]" placeholder="برچسب" style="max-width:160px">
    <input type="text" name="soc_handle[]" placeholder="آیدی نمایشی" style="max-width:220px">
    <input type="text" name="soc_href[]" placeholder="https://…" dir="ltr">
    <button type="button" class="btn danger small" onclick="this.parentElement.remove()">حذف</button>`;
  document.getElementById('soc-rows').appendChild(row);
});
</script>
<?php admin_foot(); ?>
