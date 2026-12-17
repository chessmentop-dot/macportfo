<?php
/**
 * Admin — Apps & Dock: choose and order the apps that appear in the desktop
 * dock, the mobile home screen, the mobile dock and the desktop icons.
 * Everything is stored as JSON in the settings table and consumed by the
 * front-end through Content::siteData().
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
    'resume'   => 'پنجره رزومه',
];
const SECTIONS = [
    'dock'   => ['key' => 'layout_dock',          'title' => 'نوار Dock (دسکتاپ)',        'seps' => true,  'specials' => false],
    'dicons' => ['key' => 'layout_desktop_icons', 'title' => 'آیکن‌های روی دسکتاپ',        'seps' => false, 'specials' => true],
    'mhome'  => ['key' => 'layout_mobile_home',   'title' => 'خانه موبایل (صفحهٔ آیکن‌ها)', 'seps' => false, 'specials' => false],
    'mdock'  => ['key' => 'layout_mobile_dock',   'title' => 'داک موبایل',                 'seps' => false, 'specials' => false],
];

function apps_section_items(string $section): array
{
    $cfg = SECTIONS[$section] ?? null;
    if (!$cfg) {
        return [];
    }
    $arr = json_decode((string)settings($cfg['key'], '[]'), true);
    return is_array($arr) ? array_values(array_map('strval', $arr)) : [];
}

function apps_catalog(string $section): array
{
    $cfg = SECTIONS[$section];
    $items = $cfg['specials'] ? array_merge(SPECIAL_LABELS, APP_LABELS) : APP_LABELS;
    if ($cfg['seps']) {
        $items['|'] = '── جداکننده ──';
    }
    return $items;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act     = (string)($_POST['act'] ?? '');
    $section = (string)($_POST['section'] ?? '');
    if (!isset(SECTIONS[$section])) {
        redirect('apps');
    }
    $cfg = SECTIONS[$section];
    $items = apps_section_items($section);
    $catalog = apps_catalog($section);

    if ($act === 'move') {
        $i = (int)($_POST['idx'] ?? -1);
        $dir = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
        $j = $i + $dir;
        if (isset($items[$i], $items[$j])) {
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
            setting_set($cfg['key'], json_encode(array_values($items), JSON_UNESCAPED_UNICODE));
        }
    } elseif ($act === 'remove') {
        $i = (int)($_POST['idx'] ?? -1);
        if (isset($items[$i])) {
            array_splice($items, $i, 1);
            setting_set($cfg['key'], json_encode(array_values($items), JSON_UNESCAPED_UNICODE));
        }
    } elseif ($act === 'add') {
        $item = (string)($_POST['item'] ?? '');
        if ($item !== '' && array_key_exists($item, $catalog)) {
            if ($item !== '|' && in_array($item, $items, true)) {
                admin_flash('این مورد قبلاً در همین بخش اضافه شده است.', 'err');
            } else {
                $items[] = $item;
                setting_set($cfg['key'], json_encode(array_values($items), JSON_UNESCAPED_UNICODE));
            }
        }
    } elseif ($act === 'reset') {
        $defaults = [
            'dock'   => \Schema::DEFAULT_DOCK,
            'dicons' => \Schema::DEFAULT_DESKTOP_ICONS,
            'mhome'  => \Schema::DEFAULT_MOBILE_HOME,
            'mdock'  => \Schema::DEFAULT_MOBILE_DOCK,
        ];
        setting_set($cfg['key'], json_encode($defaults[$section], JSON_UNESCAPED_UNICODE));
    }
    redirect('apps');
}

admin_head('برنامه‌ها و داک', 'apps');
?>
<div class="main-head"><h1>برنامه‌ها و داک</h1></div>

<div class="card">
  <div class="alert warn">
    ترتیب و ترکیب برنامه‌های هر بخش را از همین صفحه تغییر دهید؛ تغییرات بلافاصله روی سایت اعمال می‌شود.
    «آیکن‌های روی دسکتاپ» همان پوشه/فایل‌هایی است که روی پس‌زمینهٔ دسکتاپ دیده می‌شود.
  </div>
</div>

<?php foreach (SECTIONS as $sid => $cfg):
    $items = apps_section_items($sid);
    $catalog = apps_catalog($sid);
    ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="section" value="<?= e($sid) ?>">
  <h2><?= e($cfg['title']) ?> <span class="muted">(<?= count(array_filter($items, fn($x) => $x !== '|')) ?> مورد)</span></h2>
  <?php if (!$items): ?><p class="muted">این بخش خالی است — از کادر زیر اضافه کنید.</p><?php endif; ?>
  <table class="tbl">
    <?php foreach ($items as $i => $item): ?>
    <tr>
      <td style="width:34px" class="muted"><?= $i + 1 ?></td>
      <td dir="<?= $item === '|' ? 'rtl' : 'auto' ?>">
        <?php if ($item === '|'): ?><span class="muted">── جداکننده ──</span>
        <?php else: ?><b><?= e($catalog[$item] ?? $item) ?></b> <span class="muted" dir="ltr">(<?= e($item) ?>)</span><?php endif; ?>
      </td>
      <td style="width:190px">
        <div class="toolbar-row" style="gap:5px">
          <button class="btn small" name="act" value="move" formaction="" onclick="this.form.idx.value=<?= $i ?>;this.form.dir.value='up'">↑</button>
          <button class="btn small" name="act" value="move" onclick="this.form.idx.value=<?= $i ?>;this.form.dir.value='down'">↓</button>
          <button class="btn small danger" name="act" value="remove" onclick="this.form.idx.value=<?= $i ?>">حذف</button>
        </div>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <input type="hidden" name="idx" value="-1">
  <input type="hidden" name="dir" value="up">
  <div class="toolbar-row" style="margin-top:12px; gap:8px">
    <select name="item" style="max-width:280px">
      <?php foreach ($catalog as $id => $label): ?>
      <option value="<?= e($id) ?>"><?= e($label) ?></option>
      <?php endforeach; ?>
    </select>
    <button class="btn small primary" name="act" value="add">افزودن به این بخش</button>
    <button class="btn small" name="act" value="reset" onclick="return confirm('به چیدمان پیش‌فرض برگردد؟')">بازنشانی به پیش‌فرض</button>
  </div>
</form>
<?php endforeach; ?>

<div class="card">
  <h2>راهنما</h2>
  <ul style="line-height:2.2; color:var(--text-2)">
    <li>برنامه‌های «لینک» (GitHub و تلگرام) در تب جدید باز می‌شوند؛ بقیه به‌صورت پنجره داخل دسکتاپ باز می‌شوند.</li>
    <li>در بخش دسکتاپ می‌توانید علاوه بر برنامه‌ها، «پوشه پروژه‌ها»، «فایل راهنما» و «پنجره رزومه» را هم بگذارید.</li>
    <li>چیدمان موبایل مستقل از دسکتاپ است؛ اگر بخشی را خالی کنید، چیدمان پیش‌فرض استفاده می‌شود.</li>
  </ul>
</div>
<?php admin_foot(); ?>
