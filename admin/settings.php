<?php
/**
 * Admin — site settings: default appearance + change password.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');

    if ($act === 'site') {
        setting_set('default_theme', in_array($_POST['default_theme'] ?? '', ['dark', 'light', 'auto'], true) ? $_POST['default_theme'] : 'dark');
        setting_set('default_wallpaper', trim((string)$_POST['default_wallpaper']) ?: 'sonoma');
        setting_set('default_lang', ($_POST['default_lang'] ?? 'fa') === 'en' ? 'en' : 'fa');
        admin_flash('تنظیمات ذخیره شد.');
        redirect('settings.php');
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
        redirect('settings.php');
    }
}

$wallpapers = Content::wallpapers();
admin_head('تنظیمات سایت', 'settings');
?>
<div class="main-head"><h1>تنظیمات سایت</h1></div>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="site">
  <h2>ظاهر پیش‌فرض (برای بازدیدکننده‌های جدید)</h2>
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
        <option value="fa" <?= settings('default_lang', 'fa') === 'fa' ? 'selected' : '' ?>>فارسی</option>
        <option value="en" <?= settings('default_lang', 'fa') === 'en' ? 'selected' : '' ?>>English</option>
      </select>
    </div>
  </div>
  <button class="btn primary" type="submit">ذخیره تنظیمات</button>
</form>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="password">
  <h2>تغییر رمز عبور ادمین</h2>
  <div class="grid3">
    <div class="field"><label>رمز فعلی</label><input type="password" name="current" required autocomplete="current-password"></div>
    <div class="field"><label>رمز جدید (حداقل ۸ کاراکتر)</label><input type="password" name="new" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label>تکرار رمز جدید</label><input type="password" name="repeat" required autocomplete="new-password"></div>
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
