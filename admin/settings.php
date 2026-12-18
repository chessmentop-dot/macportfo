<?php
/**
 * Admin — site settings: default appearance, password.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');

    if ($act === 'site') {
        setting_set('default_theme', in_array($_POST['default_theme'] ?? '', ['dark', 'light', 'auto'], true) ? $_POST['default_theme'] : 'dark');
        setting_set('default_wallpaper', trim((string)$_POST['default_wallpaper']) ?: 'sonoma');
        setting_set('default_lang', ($_POST['default_lang'] ?? 'en') === 'fa' ? 'fa' : 'en');
        admin_flash('تنظیمات ذخیره شد.');
        redirect('settings');
    }

    if ($act === 'hero') {
        $keys = [
            'hero_title_fa', 'hero_title_en', 'hero_text_fa', 'hero_text_en',
            'hero_name_fa', 'hero_name_en', 'hero_welcome_fa', 'hero_welcome_en',
            'hero_skills_fa', 'hero_skills_en',
        ];
        foreach ($keys as $k) {
            $v = (string)($_POST[$k] ?? '');
            if (mb_strlen($v) > 4000) {
                $v = mb_substr($v, 0, 4000);
            }
            setting_set($k, $v);
        }
        admin_flash('متن‌های دسکتاپ ذخیره شد.');
        redirect('settings');
    }

    if ($act === 'notify') {
        $email = trim((string)($_POST['notify_email'] ?? ''));
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_flash('ایمیل واردشده معتبر نیست؛ ذخیره نشد.', 'err');
        } else {
            setting_set('notify_email', $email);
            admin_flash($email !== '' ? 'ایمیل اعلان ذخیره شد.' : 'اعلان ایمیلی خاموش شد (پیام‌ها فقط در صندوق پنل ذخیره می‌شوند).');
        }
        redirect('settings');
    }

    if ($act === 'password') {
        $cur = (string)$_POST['current'];
        $new = (string)$_POST['new'];
        $rep = (string)$_POST['repeat'];
        $user = Database::one("SELECT * FROM admin_users WHERE id = ?", [(int)$_SESSION['admin_id']]);
        if (!$user || !password_verify($cur, $user['password_hash'])) {
            admin_flash('رمز فعلی اشتباه است.', 'err');
        } elseif (strlen($new) < 8) {
            admin_flash('رمز جدید باید حداقل ۸ کاراکتر باشد.', 'err');
        } elseif ($new !== $rep) {
            admin_flash('تکرار رمز جدید مطابقت ندارد.', 'err');
        } else {
            Database::run("UPDATE admin_users SET password_hash = ? WHERE id = ?", [password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
            admin_flash('رمز عبور عوض شد.');
        }
        redirect('settings');
    }
}

$wallpapers = Content::wallpapers();
admin_head('تنظیمات سایت', 'settings');
?>
<div class="main-head"><h1>تنظیمات سایت</h1></div>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="site">
  <h2>ظاهر و زبان پیش‌فرض (برای بازدیدکننده‌های جدید)</h2>
  <p class="muted" style="margin:-6px 0 14px">بازدیدکننده می‌تواند بعداً از پنجره Settings داخل دسکتاپ خودش عوض کند؛ این مقادیر فقط حالت اولیه را تعیین می‌کنند.</p>
  <div class="grid3">
    <div class="field"><label>حالت نمایش</label>
      <select name="default_theme">
        <?php foreach (['dark' => 'تیره', 'light' => 'روشن', 'auto' => 'خودکار (سیستم کاربر)'] as $k => $lbl): ?>
        <option value="<?= $k ?>" <?= settings('default_theme', 'dark') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label>والپایپ پیش‌فرض</label>
      <select name="default_wallpaper">
        <?php foreach ($wallpapers as $w): ?>
        <option value="<?= e($w['id']) ?>" <?= settings('default_wallpaper', 'sonoma') === $w['id'] ? 'selected' : '' ?>><?= e($w['name_fa']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label>زبان پیش‌فرض</label>
      <select name="default_lang">
        <option value="en" <?= settings('default_lang', 'en') === 'en' ? 'selected' : '' ?>>English</option>
        <option value="fa" <?= settings('default_lang', 'en') === 'fa' ? 'selected' : '' ?>>فارسی</option>
      </select>
    </div>
  </div>
  <button class="btn primary" type="submit">ذخیره تنظیمات</button>
</form>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="hero">
  <h2>ویجت‌های دسکتاپ (متن‌های صفحهٔ اول)</h2>
  <p class="muted" style="margin:-6px 0 14px">
    دو کادری که روی دسکتاپ (و صفحهٔ اول موبایل) نمایش داده می‌شوند: کادر خوش‌آمد و کادر معرفی شما.
    در کادر معرفی، هر خطِ بخش «توانایی‌ها» یک آیتم تیک‌دار می‌شود.
  </p>
  <div class="grid2">
    <div class="field"><label>کادر خوش‌آمد — عنوان (فارسی)</label><input type="text" name="hero_title_fa" value="<?= e(settings('hero_title_fa', '')) ?>"></div>
    <div class="field"><label>Welcome box — title (EN)</label><input type="text" name="hero_title_en" dir="ltr" value="<?= e(settings('hero_title_en', '')) ?>"></div>
    <div class="field"><label>کادر خوش‌آمد — متن (فارسی)</label><textarea name="hero_text_fa" rows="3"><?= e(settings('hero_text_fa', '')) ?></textarea></div>
    <div class="field"><label>Welcome box — text (EN)</label><textarea name="hero_text_en" rows="3" dir="ltr"><?= e(settings('hero_text_en', '')) ?></textarea></div>
  </div>
  <div class="grid2" style="margin-top:8px">
    <div class="field"><label>کادر معرفی — نام شما (فارسی)</label><input type="text" name="hero_name_fa" value="<?= e(settings('hero_name_fa', '')) ?>"></div>
    <div class="field"><label>Profile card — name (EN)</label><input type="text" name="hero_name_en" dir="ltr" value="<?= e(settings('hero_name_en', '')) ?>"></div>
    <div class="field"><label>کادر معرفی — متن خوش‌آمد (فارسی)</label><textarea name="hero_welcome_fa" rows="3"><?= e(settings('hero_welcome_fa', '')) ?></textarea></div>
    <div class="field"><label>Profile card — welcome text (EN)</label><textarea name="hero_welcome_en" rows="3" dir="ltr"><?= e(settings('hero_welcome_en', '')) ?></textarea></div>
    <div class="field"><label>توانایی‌ها — هر خط یک مورد (فارسی)</label><textarea name="hero_skills_fa" rows="4"><?= e(settings('hero_skills_fa', '')) ?></textarea></div>
    <div class="field"><label>Abilities — one per line (EN)</label><textarea name="hero_skills_en" rows="4" dir="ltr"><?= e(settings('hero_skills_en', '')) ?></textarea></div>
  </div>
  <button class="btn primary" type="submit">ذخیره متن‌های دسکتاپ</button>
</form>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="notify">
  <h2>دریافت پیام‌های فرم تماس</h2>
  <p class="muted" style="margin:-6px 0 14px">
    هر پیامی که بازدیدکننده‌ها می‌فرستند <b>همیشه و بدون نیاز به هیچ تنظیمی</b> در بخش
    <a href="messages"><strong>«پیام‌ها»</strong></a> پنل ذخیره می‌شود — حتی اگر سرور اصلاً توانایی ارسال ایمیل نداشته باشد.
    اگر دوست دارید در کنار آن یک <b>ایمیل اطلاع‌رسانی</b> هم دریافت کنید، آدرس ایمیلتان را بگذارید؛ اگر ارسال ایمیل روی هاست به هر دلیلی نشد،
    پیام همچنان در صندوق پنل هست و چیزی گم نمی‌شود.
  </p>
  <div class="grid2">
    <div class="field"><label>ایمیل اطلاع‌رسانی پیام جدید (اختیاری)</label>
      <input type="email" name="notify_email" dir="ltr" value="<?= e(settings('notify_email', '')) ?>" placeholder="you@example.com">
    </div>
  </div>
  <button class="btn primary" type="submit">ذخیره</button>
</form>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="password">
  <h2>تغییر رمز عبور ادمین</h2>
  <div class="grid3">
    <div class="field"><label>رمز فعلی</label><input type="password" name="current" required autocomplete="current-password"></div>
    <div class="field"><label>رمز جدید (حداقل ۸ کاراکتر)</label><input type="password" name="new" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label>تکرار رمز جدید</label><input type="password" name="repeat" required minlength="8" autocomplete="new-password"></div>
  </div>
  <button class="btn primary" type="submit">تغییر رمز</button>
</form>

<div class="card">
  <h2>نکات امنیتی</h2>
  <ul style="line-height:2.2; color:var(--text-2)">
    <li>اگر فایل <span class="kbd">install.php</span> هنوز در ریشه سایت هست، آن را حذف کنید.</li>
    <li>برای دامنه، SSL رایگان cPanel (AutoSSL) را فعال کنید.</li>
    <li>از بخش «ایمپورت / اکسپورت» می‌توانید هر زمان از محتوا خروجی JSON بگیرید (بکاپ).</li>
  </ul>
</div>
<?php admin_foot(); ?>
