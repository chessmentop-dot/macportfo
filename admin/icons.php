<?php
/**
 * Admin — Custom icons: upload a replacement icon for any app / desktop item
 * / favicon. Every raster upload (PNG included) is automatically converted by
 * the server to a 512×512 transparent PNG, so the admin does not need to
 * prepare exact sizes — the required dimensions and formats are stated here.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

const ICON_GROUPS = [
    'dock'    => ['title' => 'برنامه‌های Dock و خانهٔ موبایل', 'slots' => ['finder', 'safari', 'notes', 'blog', 'music', 'photos', 'terminal', 'vscode', 'contact', 'resume', 'settings', 'mail', 'github', 'telegram', 'trash']],
    'special' => ['title' => 'آیکن‌های دسکتاپ و فایل‌ها',        'slots' => ['folder', 'txt']],
    'site'    => ['title' => 'فاوآیکون مرورگر (Favicon)',       'slots' => ['favicon']],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act  = (string)($_POST['act'] ?? '');
    $slot = (string)($_POST['slot'] ?? '');
    if (!Icons::exists($slot)) {
        redirect('icons');
    }
    if ($act === 'upload') {
        [$ok, $msg] = Icons::processUpload($slot, $_FILES['file'] ?? []);
        admin_flash($msg, $ok ? 'ok' : 'err');
    } elseif ($act === 'reset') {
        Icons::resetSlot($slot);
        admin_flash('آیکن «' . (Icons::META[$slot]['label'] ?? $slot) . '» به آیکن پیش‌فرض برگشت.', 'ok');
    }
    redirect('icons');
}

$gdOk = function_exists('imagecreatetruecolor');
admin_head('آیکن برنامه‌ها', 'icons');
?>
<div class="main-head"><h1>آیکن برنامه‌ها</h1></div>

<div class="card">
  <div class="alert <?= $gdOk ? 'ok' : 'warn' ?>">
    <b>ابعاد و فرمت مورد نیاز:</b> ابعاد استاندارد هر آیکن <b>۵۱۲×۵۱۲ پیکسل</b> (مربع) با پس‌زمینهٔ شفاف است.
    فرمت‌های قابل آپلود: <b>PNG، JPG، WebP، GIF و SVG</b> — حداکثر حجم <?= Icons::MAX_MB ?> مگابایت.
    لازم نیست عکس را دقیقاً به این ابعاد آماده کنید: <b>هر فایلی آپلود شود (حتی PNG با ابعاد دیگر)، خودِ سایت آن را به ۵۱۲×۵۱۲ تبدیل و در وسط زمینهٔ شفاف قرار می‌دهد.</b>
    اگر فایل با کیفیت SVG آپلود شود، بدون تبدیل و به‌صورت وکتور ذخیره می‌شود.
  </div>
  <ul style="line-height:2.1; color:var(--text-2); margin-top:10px">
    <li>آیکن پیشنهادی: PNG مربع با پس‌زمینهٔ شفاف و لبه‌های گرد به سبک macOS (سافاریکِ squircle).</li>
    <li>برای «فاوآیکون مرورگر» علاوه بر نسخهٔ ۵۱۲×۵۱۲، یک نسخهٔ <?= Icons::APPLE_SIZE ?>×<?= Icons::APPLE_SIZE ?> هم خودکار ساخته می‌شود (آیکن سایت روی iPhone/iPad).</li>
    <li>پس از آپلود، تغییر بلافاصله روی سایت اعمال می‌شود؛ اگر آیکن قدیمی را دیدید، صفحه را با <span class="kbd">Ctrl+F5</span> رفرش کنید.</li>
    <?php if (!$gdOk): ?><li style="color:var(--red)">کتابخانهٔ GD روی این سرور فعال نیست — تبدیل خودکار تصاویر کار نمی‌کند؛ تا فعال‌سازی GD فقط فایل SVG آپلود کنید.</li><?php endif; ?>
  </ul>
</div>

<?php foreach (ICON_GROUPS as $gid => $grp): ?>
<div class="card">
  <h2><?= e($grp['title']) ?></h2>
  <div class="icon-grid">
    <?php foreach ($grp['slots'] as $slot): $meta = Icons::META[$slot]; $custom = Icons::hasCustom($slot); ?>
    <div class="icon-card <?= $custom ? 'is-custom' : '' ?>">
      <img class="icon-prev" src="<?= e(Icons::previewUrl($slot)) ?>" alt="<?= e($meta['label']) ?>">
      <div class="icon-card-body">
        <h3><?= e($meta['label']) ?> <span class="slot-id">(<?= e($slot) ?>)</span></h3>
        <div class="hint"><?= e($meta['where']) ?></div>
        <span class="icon-chip <?= $custom ? 'custom' : 'default' ?>"><?= $custom ? 'آیکن سفارشی' : 'پیش‌فرض' ?></span>
        <form method="post" enctype="multipart/form-data">
          <?= csrf_field() ?>
          <input type="hidden" name="slot" value="<?= e($slot) ?>">
          <input type="file" name="file" accept=".png,.jpg,.jpeg,.webp,.gif,.svg,image/*" required data-imgedit data-imgedit-preset="icon">
          <div class="hint">۵۱۲×۵۱۲ · PNG/JPG/WebP/GIF/SVG — تبدیل خودکار</div>
          <div class="toolbar-row" style="gap:6px">
            <button class="btn small primary" name="act" value="upload">آپلود</button>
            <?php if ($custom): ?>
            <button class="btn small danger" name="act" value="reset" onclick="return confirm('به آیکن پیش‌فرض برگردد؟')">حذف (پیش‌فرض)</button>
            <?php endif; ?>
          </div>
        </form>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endforeach; ?>

<div class="card">
  <h2>راهنما</h2>
  <ul style="line-height:2.2; color:var(--text-2)">
    <li>آیکن‌های «برنامه‌های Dock» در داک دسکتاپ، صفحهٔ خانگی موبایل و داک موبایل (طبق چیدمان بخش «برنامه‌ها و داک») نمایش داده می‌شوند.</li>
    <li>«فاوآیکون مرورگر» همان علامتی است که در تب مرورگر و بوکمارک‌ها دیده می‌شود؛ اگر آپلود نشود، آیکن Finder به‌عنوان فاوآیکون استفاده می‌شود.</li>
    <li>آپلود هر آیکن جدید، جایگزین آیکن قبلی می‌شود؛ فایل قبلی از سرور حذف می‌شود و فضا اضافه اشغال نمی‌کند.</li>
    <li>فایل‌های آیکن در مسیر <span class="kbd">uploads/icons/</span> هاست ذخیره می‌شوند؛ برای بکاپ کامل، این پوشه را هم همراه محتوا بگیرید (بخش «ایمپورت / اکسپورت» فایل‌ها را شامل نمی‌شود).</li>
  </ul>
</div>

<script>
// live preview of the chosen file inside each card (optional nicety)
document.querySelectorAll(".icon-card input[type=file]").forEach(function (inp) {
  inp.addEventListener("change", function () {
    var card = inp.closest(".icon-card");
    var img = card && card.querySelector(".icon-prev");
    if (!img || !inp.files || !inp.files[0]) return;
    try { img.src = URL.createObjectURL(inp.files[0]); } catch (e) { /* ignore */ }
  });
});
</script>
<?php admin_foot(); ?>
