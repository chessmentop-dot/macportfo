<?php
/**
 * Admin — site settings: default appearance, email delivery, password.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';
require_once dirname(__DIR__) . '/app/Mailer.php';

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

    if ($act === 'mail') {
        setting_set('mail_enabled', ($_POST['mail_enabled'] ?? '0') === '1' ? '1' : '0');
        $from = trim((string)$_POST['mail_from']);
        setting_set('mail_from', filter_var($from, FILTER_VALIDATE_EMAIL) ? $from : '');
        setting_set('mail_from_name', trim((string)$_POST['mail_from_name']));
        $to = trim((string)$_POST['mail_to']);
        setting_set('mail_to', filter_var($to, FILTER_VALIDATE_EMAIL) ? $to : '');
        setting_set('smtp_host', trim((string)$_POST['smtp_host']));
        setting_set('smtp_port', (string)max(1, min(65535, (int)$_POST['smtp_port'] ?: 587)));
        setting_set('smtp_secure', in_array($_POST['smtp_secure'] ?? '', ['tls', 'ssl', 'none'], true) ? $_POST['smtp_secure'] : 'tls');
        setting_set('smtp_user', trim((string)$_POST['smtp_user']));
        if ((string)$_POST['smtp_pass'] !== '') { // keep old password when field left empty
            setting_set('smtp_pass', (string)$_POST['smtp_pass']);
        }
        admin_flash('تنظیمات ایمیل ذخیره شد.');
        redirect('settings');
    }

    if ($act === 'test_mail') {
        $to = trim((string)$_POST['test_to']);
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            admin_flash('آدرس ایمیل آزمایشی معتبر نیست.', 'err');
        } else {
            $r = Mailer::sendTest($to);
            if ($r['ok']) {
                admin_flash('ایمیل آزمایشی با موفقیت از طریق ' . ($r['via'] === 'smtp' ? 'SMTP' : 'mail() سرور') . ' ارسال شد — صندوق ورودی (و پوشهٔ اسپم) را چک کنید.');
            } else {
                admin_flash('ارسال آزمایشی ناموفق بود: ' . $r['error'], 'err');
            }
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
$suggestFrom = 'no-reply@' . (parse_url(url(), PHP_URL_HOST) ?: 'example.com');
$smtpSet = settings('smtp_host') !== '';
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
  <input type="hidden" name="act" value="mail">
  <h2>ارسال ایمیل (پیام‌های فرم تماس)</h2>
  <p class="muted" style="margin:-6px 0 14px">
    هر پیامی که بازدیدکننده می‌فرستد همیشه در بخش «پیام‌ها» ذخیره می‌شود؛ با این تنظیمات علاوه بر آن، یک ایمیل هم به صندوق ورودی شما می‌رود.
    اگر «میزبان SMTP» خالی بماند از تابع <span class="kbd">mail()</span> خود هاست استفاده می‌شود.
  </p>
  <div class="grid3">
    <div class="field"><label>ارسال ایمیل</label>
      <select name="mail_enabled">
        <option value="1" <?= settings('mail_enabled', '1') === '1' ? 'selected' : '' ?>>فعال</option>
        <option value="0" <?= settings('mail_enabled', '1') === '0' ? 'selected' : '' ?>>غیرفعال (فقط ذخیره در پنل)</option>
      </select>
    </div>
    <div class="field"><label>آدرس فرستنده (From) — باید به دامنهٔ خودتان باشد</label>
      <input type="email" name="mail_from" dir="ltr" value="<?= e(settings('mail_from', '')) ?>" placeholder="<?= e($suggestFrom) ?>">
    </div>
    <div class="field"><label>نام فرستنده</label>
      <input type="text" name="mail_from_name" value="<?= e(settings('mail_from_name', 'Portfolio')) ?>">
    </div>
    <div class="field"><label>گیرندهٔ پیام‌ها (To) — خالی = ایمیل پروفایل</label>
      <input type="email" name="mail_to" dir="ltr" value="<?= e(settings('mail_to', '')) ?>" placeholder="<?= e(settings('profile_email', '')) ?>">
    </div>
    <div class="field"><label>میزبان SMTP (اختیاری — پیشنهادی)</label>
      <input type="text" name="smtp_host" dir="ltr" value="<?= e(settings('smtp_host', '')) ?>" placeholder="mail.<?= e(parse_url(url(), PHP_URL_HOST) ?: 'example.com') ?>">
    </div>
    <div class="field"><label>پورت SMTP</label>
      <input type="number" name="smtp_port" dir="ltr" min="1" max="65535" value="<?= e(settings('smtp_port', '587')) ?>">
    </div>
    <div class="field"><label>رمزگذاری</label>
      <select name="smtp_secure">
        <?php foreach (['tls' => 'STARTTLS (پورت 587)', 'ssl' => 'SSL/TLS (پورت 465)', 'none' => 'بدون رمزگذاری'] as $k => $lbl): ?>
        <option value="<?= $k ?>" <?= settings('smtp_secure', 'tls') === $k ? 'selected' : '' ?>><?= $lbl ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field"><label>نام کاربری SMTP</label>
      <input type="text" name="smtp_user" dir="ltr" value="<?= e(settings('smtp_user', '')) ?>" autocomplete="off">
    </div>
    <div class="field"><label>رمز عبور SMTP <?= $smtpSet ? '(ذخیره شده — برای تغییر پر کنید)' : '' ?></label>
      <input type="password" name="smtp_pass" dir="ltr" value="" placeholder="<?= $smtpSet ? '••••••••' : '' ?>" autocomplete="new-password">
    </div>
  </div>
  <button class="btn primary" type="submit">ذخیره تنظیمات ایمیل</button>
</form>

<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="act" value="test_mail">
  <h2>تست ارسال ایمیل</h2>
  <p class="muted" style="margin:-6px 0 14px">با تنظیمات فعلی یک ایمیل آزمایشی می‌فرستد تا مطمئن شوید پیام‌های فرم تماس به دست‌تان می‌رسند.</p>
  <div class="grid3">
    <div class="field"><label>گیرندهٔ ایمیل آزمایشی</label>
      <input type="email" name="test_to" dir="ltr" value="<?= e(settings('mail_to', '') ?: settings('profile_email', '')) ?>" required>
    </div>
  </div>
  <button class="btn primary" type="submit">ارسال ایمیل آزمایشی</button>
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
    <li>آدرس From همیشه باید صندوقی روی دامنهٔ خودتان باشد (مثلاً <span class="kbd"><?= e($suggestFrom) ?></span>)؛ وگرنه میل‌سرورها پیام را جعل می‌دانند. در SPF دامنه هم باید ارسال از سرور هاست مجاز شده باشد.</li>
    <li>از بخش «ایمپورت / اکسپورت» می‌توانید هر زمان از محتوا خروجی JSON بگیرید (بکاپ).</li>
  </ul>
</div>
<?php admin_foot(); ?>
