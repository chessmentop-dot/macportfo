<?php
/**
 * Admin — visit analytics (site + blog). Admin-only; nothing here is public.
 * Privacy: raw IPs are never stored; visitors are a salted hash, referrers
 * are stored host-only. Charts are dependency-free inline SVG.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

$range = (int)($_GET['range'] ?? 14);
if (!in_array($range, [7, 14, 30, 90], true)) {
    $range = 14;
}
$kind = (string)($_GET['kind'] ?? '');
if (!in_array($kind, ['site', 'blog'], true)) {
    $kind = '';
}
$kindSql = $kind !== '' ? " AND kind = " . Database::pdo()->quote($kind) : '';
$from = date('Y-m-d', strtotime('-' . ($range - 1) . ' days'));
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));

try {
    $q = fn(string $sql, array $params = []) => Database::all($sql, $params);

    $daily = $q(
        "SELECT day, COUNT(*) AS c, COUNT(DISTINCT visitor) AS u
         FROM visits WHERE day >= ?{$kindSql}
         GROUP BY day ORDER BY day ASC",
        [$from]
    );
    $hourly = $q(
        "SELECT hour, COUNT(*) AS c FROM visits WHERE day >= ?{$kindSql}
         GROUP BY hour ORDER BY hour ASC",
        [$from]
    );
    $top = $q(
        "SELECT kind, event, target, COUNT(*) AS c
         FROM visits WHERE day >= ?{$kindSql}
         GROUP BY kind, event, target ORDER BY c DESC LIMIT 12",
        [$from]
    );
    $recent = $q(
        "SELECT * FROM visits WHERE 1=1{$kindSql} ORDER BY id DESC LIMIT 40"
    );
    $kpi = [
        'today'    => (int)Database::value("SELECT COUNT(*) FROM visits WHERE day = ?{$kindSql}", [$today]),
        'todayU'   => (int)Database::value("SELECT COUNT(DISTINCT visitor) FROM visits WHERE day = ?{$kindSql}", [$today]),
        'yday'     => (int)Database::value("SELECT COUNT(*) FROM visits WHERE day = ?{$kindSql}", [$yesterday]),
        'range'    => (int)Database::value("SELECT COUNT(*) FROM visits WHERE day >= ?{$kindSql}", [$from]),
        'rangeU'   => (int)Database::value("SELECT COUNT(DISTINCT visitor) FROM visits WHERE day >= ?{$kindSql}", [$from]),
        'blogAll'  => (int)Database::value("SELECT COUNT(*) FROM visits WHERE kind = 'blog' AND event = 'view_post'"),
    ];
} catch (Throwable $ex) {
    $daily = $hourly = $top = $recent = [];
    $kpi = ['today' => 0, 'todayU' => 0, 'yday' => 0, 'range' => 0, 'rangeU' => 0, 'blogAll' => 0];
    $statsError = $ex->getMessage();
}

/* ── fill daily series with zero days ─────────────────────────────────── */
$dayMap = [];
foreach ($daily as $r) {
    $dayMap[$r['day']] = $r;
}
$series = [];
for ($i = $range - 1; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $series[] = [
        'day' => $d,
        'c'   => (int)($dayMap[$d]['c'] ?? 0),
        'u'   => (int)($dayMap[$d]['u'] ?? 0),
    ];
}
$hourMap = [];
foreach ($hourly as $r) {
    $hourMap[(int)$r['hour']] = (int)$r['c'];
}
$hours = [];
for ($h = 0; $h < 24; $h++) {
    $hours[$h] = $hourMap[$h] ?? 0;
}
$busiestHour = $hours === [] ? 0 : array_search(max($hours), $hours, true);

/* ── label helpers ────────────────────────────────────────────────────── */
$eventLabels = [
    'pageview'     => 'بازدید صفحه',
    'open_app'     => 'باز کردن برنامه',
    'view_post'    => 'خواندن نوشتهٔ بلاگ',
    'view_project' => 'مشاهدهٔ پروژه',
    'search'       => 'جستجو در اسپات‌لایت',
];
$appLabels = [
    'finder' => 'فایندر', 'safari' => 'پروژه‌ها (سافاری)', 'notes' => 'یادداشت‌ها',
    'blog' => 'بلاگ', 'music' => 'موسیقی', 'photos' => 'عکس‌ها', 'terminal' => 'ترمینال',
    'vscode' => 'VS Code', 'contact' => 'مخاطبین', 'resume' => 'رزومه', 'settings' => 'تنظیمات',
    'mail' => 'ایمیل', 'imgfile' => 'پیش‌نمایش عکس', 'txtfile' => 'TextEdit',
];
$targetTitles = [];
try {
    foreach (Database::all("SELECT slug, title_fa, title_en FROM posts") as $p) {
        $targetTitles['post:' . $p['slug']] = $p['title_fa'] ?: $p['title_en'];
    }
    foreach (Database::all("SELECT slug, title_fa, title_en FROM projects") as $p) {
        $targetTitles['proj:' . $p['slug']] = $p['title_fa'] ?: $p['title_en'];
    }
} catch (Throwable $e) {
}

function target_label(?string $event, ?string $target, array $appLabels, array $targetTitles): string
{
    if ($target === null || $target === '') {
        return '—';
    }
    if ($event === 'open_app') {
        return $appLabels[$target] ?? $target;
    }
    if ($event === 'view_post' && isset($targetTitles['post:' . $target])) {
        return $targetTitles['post:' . $target] . ' (' . $target . ')';
    }
    if ($event === 'view_project' && isset($targetTitles['proj:' . $target])) {
        return $targetTitles['proj:' . $target] . ' (' . $target . ')';
    }
    return $target;
}

/* ── SVG builders ─────────────────────────────────────────────────────── */
function daily_chart_svg(array $series, int $w = 760, int $h = 200): string
{
    if (!count($series)) {
        return '';
    }
    $padL = 34; $padB = 26; $padT = 12;
    $cw = $w - $padL - 8;
    $ch = $h - $padB - $padT;
    $max = max(1, max(array_column($series, 'c')));
    $n = count($series);
    $slot = $cw / $n;
    $bw = max(3, min(22, $slot * 0.62));
    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" style="width:100%;height:auto" aria-label="daily visits">';
    // horizontal grid + y labels
    for ($g = 0; $g <= 3; $g++) {
        $gy = $padT + $ch - ($ch * $g / 3);
        $val = round($max * $g / 3);
        $svg .= '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($w - 8) . '" y2="' . $gy . '" stroke="#e3e6ec" stroke-width="1"/>';
        $svg .= '<text x="' . ($padL - 6) . '" y="' . ($gy + 4) . '" font-size="10" fill="#8a8f9c" text-anchor="end" direction="ltr">' . $val . '</text>';
    }
    foreach ($series as $i => $d) {
        $x = $padL + $i * $slot + ($slot - $bw) / 2;
        $bh = $max > 0 ? round($ch * $d['c'] / $max) : 0;
        $y = $padT + $ch - $bh;
        $isToday = $d['day'] === date('Y-m-d');
        $color = $isToday ? '#2f6bff' : '#9db8ff';
        $svg .= '<rect x="' . round($x, 1) . '" y="' . $y . '" width="' . round($bw, 1) . '" height="' . max($bh, $d['c'] ? 2 : 0) . '" rx="3" fill="' . $color . '"><title>' . $d['day'] . ' — ' . $d['c'] . ' بازدید / ' . $d['u'] . ' بازدیدکننده</title></rect>';
        if ($n <= 16 || $i % ceil($n / 10) === 0 || $i === $n - 1) {
            $svg .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($h - 8) . '" font-size="9.5" fill="#8a8f9c" text-anchor="middle" direction="ltr">' . substr($d['day'], 5) . '</text>';
        }
    }
    $svg .= '</svg>';
    return $svg;
}

function hourly_chart_svg(array $hours, int $w = 760, int $h = 170): string
{
    $padL = 34; $padB = 26; $padT = 10;
    $cw = $w - $padL - 8;
    $ch = $h - $padB - $padT;
    $max = max(1, max($hours));
    $slot = $cw / 24;
    $bw = min(26, $slot * 0.6);
    $svg = '<svg viewBox="0 0 ' . $w . ' ' . $h . '" role="img" style="width:100%;height:auto" aria-label="hourly visits">';
    for ($g = 0; $g <= 2; $g++) {
        $gy = $padT + $ch - ($ch * $g / 2);
        $svg .= '<line x1="' . $padL . '" y1="' . $gy . '" x2="' . ($w - 8) . '" y2="' . $gy . '" stroke="#e3e6ec" stroke-width="1"/>';
        $svg .= '<text x="' . ($padL - 6) . '" y="' . ($gy + 4) . '" font-size="10" fill="#8a8f9c" text-anchor="end" direction="ltr">' . round($max * $g / 2) . '</text>';
    }
    $peak = array_search(max($hours), $hours, true);
    foreach ($hours as $h24 => $c) {
        $x = $padL + $h24 * $slot + ($slot - $bw) / 2;
        $bh = round($ch * $c / $max);
        $y = $padT + $ch - $bh;
        $color = ($h24 === $peak && $c > 0) ? '#7b3fe4' : '#c3b4f2';
        $svg .= '<rect x="' . round($x, 1) . '" y="' . $y . '" width="' . round($bw, 1) . '" height="' . max($bh, $c ? 2 : 0) . '" rx="3" fill="' . $color . '"><title>' . sprintf('%02d:00', $h24) . ' — ' . $c . ' رویداد</title></rect>';
        if ($h24 % 3 === 0) {
            $svg .= '<text x="' . round($x + $bw / 2, 1) . '" y="' . ($h - 8) . '" font-size="9.5" fill="#8a8f9c" text-anchor="middle" direction="ltr">' . sprintf('%02d', $h24) . '</text>';
        }
    }
    $svg .= '</svg>';
    return $svg;
}

$qs = fn(array $over = []) => 'stats?' . http_build_query(array_merge(['range' => $range, 'kind' => $kind], $over));

admin_head('آمار بازدید', 'stats');
?>
<div class="main-head">
  <h1>آمار بازدید</h1>
  <div class="actions">
    <?php foreach ([7, 14, 30, 90] as $r): ?>
      <a class="btn small <?= $range === $r ? 'primary' : '' ?>" href="<?= e($qs(['range' => $r])) ?>"><?= $r ?> روز</a>
    <?php endforeach; ?>
    <span style="width:8px"></span>
    <?php foreach (['' => 'همه', 'site' => 'فقط سایت', 'blog' => 'فقط بلاگ'] as $k => $lbl): ?>
      <a class="btn small <?= $kind === $k ? 'primary' : '' ?>" href="<?= e($qs(['kind' => $k])) ?>"><?= $lbl ?></a>
    <?php endforeach; ?>
  </div>
</div>

<?php if (!empty($statsError)): ?>
  <div class="alert err">خواندن آمار ممکن نشد: <?= e($statsError) ?></div>
<?php endif; ?>

<div class="grid4" style="margin-bottom:18px">
  <div class="stat accent"><div class="s-val"><?= $kpi['today'] ?></div><div class="s-label">بازدید امروز (<?= $kpi['todayU'] ?> بازدیدکنندهٔ یکتا)</div></div>
  <div class="stat"><div class="s-val"><?= $kpi['yday'] ?></div><div class="s-label">بازدید دیروز</div></div>
  <div class="stat green"><div class="s-val"><?= $kpi['range'] ?></div><div class="s-label">مجموع <?= $range ?> روز (<?= $kpi['rangeU'] ?> یکتا)</div></div>
  <div class="stat red"><div class="s-val"><?= $kpi['blogAll'] ?></div><div class="s-label">کل خوانش‌های بلاگ (همهٔ زمان‌ها)</div></div>
</div>

<div class="card" style="margin-bottom:18px">
  <h2>بازدید روزانه (<?= $range ?> روز گذشته<?= $kind !== '' ? ' — ' . ($kind === 'blog' ? 'بلاگ' : 'سایت') : '' ?>)</h2>
  <?php if (!array_sum(array_column($series, 'c'))): ?>
    <p class="muted">هنوز آماری ثبت نشده است؛ به‌محض بازدید بازدیدکننده‌ها نمودار پر می‌شود.</p>
  <?php endif; ?>
  <?= daily_chart_svg($series) ?>
</div>

<div class="card" style="margin-bottom:18px">
  <h2>ساعات بازدید — پرتکرارترین ساعت: <?= sprintf('%02d:00', (int)$busiestHour) ?></h2>
  <p class="muted" style="margin:-6px 0 10px">توزیع ۲۴ ساعتهٔ رویدادهای ثبت‌شده در بازهٔ انتخابی (ساعت سرور).</p>
  <?= hourly_chart_svg($hours) ?>
</div>

<div class="grid2" style="margin-bottom:18px">
  <div class="card">
    <h2>پربازدیدترین صفحات و برنامه‌ها</h2>
    <?php if (!$top): ?><p class="muted">داده‌ای نیست.</p><?php else: ?>
    <table class="tbl">
      <tr><th>رویداد</th><th>مقصد</th><th>تعداد</th></tr>
      <?php foreach ($top as $t): ?>
      <tr>
        <td><?= e($eventLabels[$t['event']] ?? $t['event']) ?><?= $t['kind'] === 'blog' ? ' <span class="pill tag">بلاگ</span>' : '' ?></td>
        <td dir="auto"><?= e(target_label($t['event'], $t['target'], $appLabels, $targetTitles)) ?></td>
        <td><b><?= (int)$t['c'] ?></b></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>آخرین بازدیدها</h2>
    <?php if (!$recent): ?><p class="muted">داده‌ای نیست.</p><?php else: ?>
    <table class="tbl">
      <tr><th>زمان</th><th>رویداد</th><th>مقصد</th><th>زبان</th><th>مرجع</th></tr>
      <?php foreach (array_slice($recent, 0, 25) as $v): ?>
      <tr>
        <td class="muted" dir="ltr" style="white-space:nowrap"><?= e($v['created_at']) ?> <span style="color:#b0b4c0">(<?= sprintf('%02d', (int)$v['hour']) ?>)</span></td>
        <td><?= e($eventLabels[$v['event']] ?? $v['event']) ?></td>
        <td dir="auto" style="max-width:200px;overflow:hidden;text-overflow:ellipsis"><?= e(target_label($v['event'], $v['target'], $appLabels, $targetTitles)) ?></td>
        <td class="muted"><?= e(strtoupper((string)$v['lang'])) ?></td>
        <td class="muted" dir="ltr"><?= e($v['referrer'] ?: '—') ?></td>
      </tr>
      <?php endforeach; ?>
    </table>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <h2>حریم خصوصی</h2>
  <ul style="line-height:2.2; color:var(--text-2)">
    <li>هیچ <b>IP خامی</b> ذخیره نمی‌شود؛ هر بازدیدکننده فقط یک شناسهٔ هش‌شدهٔ یک‌طرفه می‌گیرد تا بازدیدکنندهٔ یکتا شمرده شود.</li>
    <li>آدرس مرجع (referrer) فقط به‌صورت نام دامنه ذخیره می‌شود، نه آدرس کامل.</li>
    <li>این آمار فقط در همین صفحه برای ادمین دیده می‌شود؛ هیچ بخش یا فایل عمومی‌ای وجود ندارد و ربات‌ها هم شمرده نمی‌شوند.</li>
  </ul>
</div>
<?php admin_foot(); ?>
