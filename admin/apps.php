<?php
/**
 * Admin — Apps & Dock: the layout editor.
 *
 * Every launcher area of the front-end lives here as one batch-editable list:
 *   dock      → the macOS dock on the desktop
 *   dicons    → icons shown directly on the desktop wallpaper
 *   mhome     → mobile home screen, page 1 (profile widget + apps)
 *   mhome2    → mobile home screen, page 2 (reached by swiping)
 *   mdock     → the dock of the mobile home screen
 *   widgets   → order of the desktop widget column (hello/profile/clock)
 *
 * The admin edits everything in the browser (reorder, drag between sections,
 * add, remove) and saves ALL sections with one click; the page keeps its
 * scroll position after saving. Each section is stored as JSON in the
 * settings table and consumed by the front-end through Content::siteData().
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

const APP_LABELS = [
    'finder'   => 'Finder (فایل‌ها)',
    'safari'   => 'Safari / پروژه‌ها',
    'notes'    => 'یادداشت‌ها',
    'blog'     => 'بلاگ',
    'music'    => 'موسیقی',
    'photos'   => 'گالری عکس',
    'terminal' => 'ترمینال',
    'vscode'   => 'VS Code',
    'contact'  => 'مخاطبین',
    'resume'   => 'رزومه',
    'settings' => 'تنظیمات',
    'mail'     => 'ایمیل (فرم تماس)',
    'github'   => 'GitHub (لینک)',
    'telegram' => 'تلگرام (لینک)',
    'trash'    => 'سطل زباله',
];
const SPECIAL_LABELS = [
    'projects' => 'پوشه پروژه‌ها',
    'readme'   => 'فایل راهنما (Readme)',
];
const WIDGET_LABELS = [
    'hello'   => 'ویجت خوش‌آمدگویی',
    'profile' => 'ویجت پروفایل',
    'clock'   => 'ویجت ساعت و تاریخ',
];

const SECTIONS = [
    'dock'    => [
        'key' => 'layout_dock', 'title' => 'نوار Dock (دسکتاپ)', 'icon' => '🖥️',
        'default' => \Schema::DEFAULT_DOCK,
        'hint' => 'برنامه‌های پایین صفحهٔ دسکتاپ. برای سبک ماندن داک، برنامه‌های کم‌استفاده را به «آیکن‌های روی دسکتاپ» منتقل کنید. «جداکننده» فقط اینجا معنا دارد.',
        'items' => ['apps' => APP_LABELS, 'seps' => ['|' => '── جداکننده ──']],
    ],
    'dicons'  => [
        'key' => 'layout_desktop_icons', 'title' => 'آیکن‌های روی دسکتاپ', 'icon' => '🗂️',
        'default' => \Schema::DEFAULT_DESKTOP_ICONS,
        'hint' => 'آیکن‌های روی پس‌زمینهٔ دسکتاپ. علاوه بر پوشه/فایل‌ها می‌توانید برنامه‌ها را هم اینجا بگذارید؛ آیکن‌ها ستون‌به‌ستون چیده می‌شوند و از کادر خارج نمی‌شوند.',
        'items' => ['apps' => SPECIAL_LABELS + APP_LABELS],
    ],
    'mhome'   => [
        'key' => 'layout_mobile_home', 'title' => 'خانهٔ موبایل — صفحهٔ ۱', 'icon' => '📱',
        'default' => \Schema::DEFAULT_MOBILE_HOME,
        'hint' => 'صفحهٔ اول گوشی: بالای آن ویجت پروفایل و زیر آن این برنامه‌ها نمایش داده می‌شود (۴ ستون).',
        'items' => ['apps' => APP_LABELS],
    ],
    'mhome2'  => [
        'key' => 'layout_mobile_home2', 'title' => 'خانهٔ موبایل — صفحهٔ ۲', 'icon' => '➡️',
        'default' => \Schema::DEFAULT_MOBILE_HOME2,
        'hint' => 'صفحهٔ دوم گوشی؛ کاربر با کشیدن صفحه به چپ/راست به آن می‌رود. اگر این بخش خالی باشد صفحهٔ دوم ساخته نمی‌شود.',
        'items' => ['apps' => APP_LABELS],
    ],
    'mdock'   => [
        'key' => 'layout_mobile_dock', 'title' => 'داک موبایل', 'icon' => '⚓',
        'default' => \Schema::DEFAULT_MOBILE_DOCK,
        'hint' => 'نوار شیشه‌ای پایین صفحهٔ گوشی؛ در هر دو صفحه ثابت است.',
        'items' => ['apps' => APP_LABELS],
    ],
    'widgets' => [
        'key' => 'layout_widgets', 'title' => 'ترتیب ویجت‌های دسکتاپ', 'icon' => '🧩',
        'default' => \Schema::DEFAULT_WIDGETS,
        'hint' => 'ترتیب نمایش ویجت‌ها در ستون کنار دسکتاپ؛ با جابه‌جایی ردیف‌ها جای ویجت‌ها را عوض کنید. ویجت پروفایل در حالت موبایل همیشه بالای صفحهٔ اول نمایش داده می‌شود.',
        'items' => ['apps' => WIDGET_LABELS],
    ],
];

function apps_catalog(string $section): array
{
    $cfg = SECTIONS[$section] ?? null;
    if (!$cfg) {
        return [];
    }
    return ($cfg['items']['seps'] ?? []) + $cfg['items']['apps'];
}

function apps_section_items(string $section): array
{
    $cfg = SECTIONS[$section] ?? null;
    if (!$cfg) {
        return [];
    }
    $arr = json_decode((string)settings($cfg['key'], '[]'), true);
    if (!is_array($arr) || !$arr) {
        // Fresh installs may not have the row yet — the front-end falls back
        // to the schema defaults, so the editor must show the same thing.
        $arr = $cfg['default'];
    }
    return array_values(array_map('strval', $arr));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? 'save_all');

    if ($act === 'save_all') {
        $saved = 0;
        foreach (SECTIONS as $sid => $cfg) {
            $arr = json_decode((string)($_POST[$cfg['key']] ?? ''), true);
            if (!is_array($arr)) {
                continue;
            }
            $catalog = apps_catalog($sid);
            $out = [];
            $seen = [];
            foreach ($arr as $it) {
                $it = trim((string)$it);
                if ($it === '' || !array_key_exists($it, $catalog)) {
                    continue;
                }
                if ($it !== '|') {
                    if (isset($seen[$it])) {
                        continue; // no duplicates inside one section
                    }
                    $seen[$it] = true;
                }
                $out[] = $it;
            }
            setting_set($cfg['key'], json_encode(array_values($out), JSON_UNESCAPED_UNICODE));
            $saved++;
        }
        admin_flash($saved ? "چیدمان ذخیره شد ($saved بخش)." : 'چیزی برای ذخیره نبود.');
    } elseif ($act === 'reset_all') {
        $defaults = [
            'dock'    => \Schema::DEFAULT_DOCK,
            'dicons'  => \Schema::DEFAULT_DESKTOP_ICONS,
            'mhome'   => \Schema::DEFAULT_MOBILE_HOME,
            'mhome2'  => \Schema::DEFAULT_MOBILE_HOME2,
            'mdock'   => \Schema::DEFAULT_MOBILE_DOCK,
            'widgets' => \Schema::DEFAULT_WIDGETS,
        ];
        foreach (SECTIONS as $sid => $cfg) {
            setting_set($cfg['key'], json_encode($defaults[$sid], JSON_UNESCAPED_UNICODE));
        }
        admin_flash('همهٔ بخش‌ها به چیدمان پیش‌فرض برگشتند.');
    }
    redirect('apps');
}

admin_head('برنامه‌ها و داک', 'apps');

// Data consumed by layout-editor.js
$sids = array_keys(SECTIONS);
$editorData = [
    'sections' => array_combine($sids, array_map('apps_section_items', $sids)),
    'catalogs' => array_combine($sids, array_map('apps_catalog', $sids)),
];
?>
<div class="main-head">
  <h1>برنامه‌ها و داک</h1>
  <form method="post" id="layoutForm" action="<?= e(url('admin/apps')) ?>" style="display:contents">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="save_all">
    <?php foreach (SECTIONS as $sid => $cfg): ?>
    <input type="hidden" name="<?= e($cfg['key']) ?>" id="json_<?= e($sid) ?>" value="">
    <?php endforeach; ?>

    <div class="card save-bar" id="saveBar">
      <button class="btn primary" id="saveAllBtn" type="submit" disabled>ذخیره همهٔ تغییرات</button>
      <button class="btn" type="submit" name="act" value="reset_all" onclick="return confirm('همهٔ بخش‌ها به چیدمان پیش‌فرض برگردند؟')">بازنشانی به پیش‌فرض</button>
      <span class="save-hint" id="saveHint">تغییری اعمال نشده است.</span>
    </div>
  </form>
</div>

<div class="card">
  <div class="alert warn" style="margin:0">
    همهٔ بخش‌ها یک‌جا ویرایش می‌شوند: ردیف‌ها را با ↑ ↓ جابه‌جا کنید یا آن‌ها را <b>بکشید و رها کنید</b> (حتی بین بخش‌ها — مثلاً از داک به دسکتاپ). در پایان فقط یک بار «ذخیرهٔ همهٔ تغییرات» را بزنید.
  </div>
</div>

<?php foreach (SECTIONS as $sid => $cfg): ?>
<section class="card layout-sec" data-sec="<?= e($sid) ?>">
  <h2><?= $cfg['icon'] ?> <?= e($cfg['title']) ?> <span class="muted sec-count" data-count="<?= e($sid) ?>"></span></h2>
  <p class="muted sec-hint"><?= e($cfg['hint']) ?></p>
  <div class="sec-list" data-list="<?= e($sid) ?>"></div>
  <div class="toolbar-row" style="margin-top:12px; gap:8px">
    <select data-add="<?= e($sid) ?>" style="max-width:280px">
      <?php foreach ($cfg['items']['apps'] as $id => $label): ?>
      <option value="<?= e($id) ?>"><?= e($label) ?></option>
      <?php endforeach; ?>
      <?php foreach ($cfg['items']['seps'] ?? [] as $id => $label): ?>
      <option value="<?= e($id) ?>"><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn small primary" type="button" data-addbtn="<?= e($sid) ?>">افزودن به این بخش</button>
  </div>
</section>
<?php endforeach; ?>

<div class="card">
  <h2>راهنما</h2>
  <ul style="line-height:2.2; color:var(--text-2)">
    <li>برنامه‌های «لینک» (GitHub و تلگرام) در تب جدید باز می‌شوند؛ بقیه به‌صورت پنجره داخل دسکتاپ باز می‌شوند.</li>
    <li>یک برنامه می‌تواند هم‌زمان در داک، روی دسکتاپ و در خانهٔ موبایل باشد؛ ولی داخل یک بخش تکراری نمی‌شود.</li>
    <li>ترتیب ویجت‌های دسکتاپ از بخش «ترتیب ویجت‌های دسکتاپ» تنظیم می‌شود؛ حذف یک ویجت یعنی در ستون کنار دسکتاپ نمایش داده نشود.</li>
    <li>چیدمان موبایل مستقل از دسکتاپ است؛ اگر صفحهٔ ۱ یا داک موبایل را خالی بگذارید، چیدمان پیش‌فرض نمایش داده می‌شود.</li>
  </ul>
</div>

<script id="layout-data" type="application/json"><?= jembed($editorData) ?></script>
<script src="assets/layout-editor.js"></script>
<?php admin_foot(); ?>
