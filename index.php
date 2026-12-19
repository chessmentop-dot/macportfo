<?php
/**
 * macportfo — macOS-style portfolio, PHP + MySQL edition.
 * Front page: renders the desktop (or mobile home) and embeds all content as JSON.
 */
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/router.php';

$lang   = current_lang();
$dir    = lang_dir($lang);
$set    = Content::settings();
$site   = Content::siteData($lang);
$theme  = $set['theme'] === 'light' ? '' : 'dark'; // dark default
$isDev  = Database::driver() === 'sqlite';

// Front-controller routing: resolve the pretty URL (may 301-redirect unknown
// or non-canonical paths) and hand the result to the SPA for deep linking.
$route = route_handle($site['posts'], $lang);
if ($route) {
    $site['route'] = ['app' => $route['app'], 'data' => $route['data']];
}
// Real base path for JS (deep links must not guess it from the URL).
$site['base'] = base_url();

$profile = $site['profile'];
$seo = route_seo($site, $route, $lang);
// Cache-busting for static assets: version = each file's modification time,
// so every deploy of a css/js file changes its URL automatically — no manual
// bumping, and partial uploads / browser caches can never serve stale assets.
// Falls back to $AV when the file is unreadable.
$AV = '5.2';
function av(string $path): string {
    $mtime = @filemtime(__DIR__ . '/' . $path);
    return $mtime ? (string)$mtime : $GLOBALS['AV'];
}
?>
<!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= e($dir) ?>" class="<?= e($theme) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($seo['title']) ?></title>
<base href="<?= e(url('')) ?>">
<meta name="description" content="<?= e($seo['description']) ?>">
<meta name="robots" content="index, follow, max-image-preview:large">
<meta name="theme-color" content="#16171b">
<?php if ($route): ?><link rel="canonical" href="<?= e($seo['canonical']) ?>"><?php endif; ?>
<link rel="alternate" hreflang="fa" href="<?= e($seo['canonical']) ?>?lang=fa">
<link rel="alternate" hreflang="en" href="<?= e($seo['canonical']) ?>?lang=en">
<link rel="alternate" hreflang="x-default" href="<?= e($seo['canonical']) ?>">
<?php $ogLocale = $lang === 'fa' ? 'fa_IR' : 'en_US'; ?>
<meta property="og:site_name" content="<?= e($profile['name']) ?>">
<meta property="og:locale" content="<?= $ogLocale ?>">
<meta property="og:locale:alternate" content="<?= $ogLocale === 'fa_IR' ? 'en_US' : 'fa_IR' ?>">
<meta property="og:type" content="<?= e($seo['ogType']) ?>">
<meta property="og:title" content="<?= e($seo['title']) ?>">
<meta property="og:description" content="<?= e($seo['description']) ?>">
<meta property="og:url" content="<?= e($seo['canonical']) ?>">
<?php if ($seo['ogImage'] !== ''): ?><meta property="og:image" content="<?= e($seo['ogImage']) ?>"><?php endif; ?>
<?php if ($seo['published'] !== ''): ?><meta property="article:published_time" content="<?= e(str_replace(' ', 'T', $seo['published'])) ?>"><?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($seo['title']) ?>">
<meta name="twitter:description" content="<?= e($seo['description']) ?>">
<?php if ($seo['ogImage'] !== ''): ?><meta name="twitter:image" content="<?= e($seo['ogImage']) ?>"><?php endif; ?>
<?php foreach ($seo['jsonld'] as $ld): ?>
<script type="application/ld+json"><?= jembed($ld) ?></script>
<?php endforeach; ?>
<?php $favIcon = $site['customIcons']['favicon'] ?? null; ?>
<?php if ($favIcon): ?>
<link rel="icon" type="<?= str_ends_with($favIcon['src'], '.svg') ? 'image/svg+xml' : 'image/png' ?>" href="<?= e(url($favIcon['src'])) ?>?v=<?= (int)$favIcon['v'] ?>">
<link rel="apple-touch-icon" href="<?= e(url($favIcon['apple'] ?? (!str_ends_with($favIcon['src'], '.svg') ? $favIcon['src'] : 'assets/img/apps/finder.png'))) ?>">
<?php else: ?>
<link rel="icon" type="image/png" href="<?= e(url('assets/img/apps/finder.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(url('assets/img/apps/finder.png')) ?>">
<?php endif; ?>
<link rel="preload" href="<?= e(url('assets/fonts/Vazirmatn-Regular.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(url('assets/fonts/Vazirmatn-Bold.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(url('assets/css/desktop.css')) ?>?v=<?= av('assets/css/desktop.css') ?>">
<link rel="stylesheet" href="<?= e(url('assets/css/apps.css')) ?>?v=<?= av('assets/css/apps.css') ?>">
</head>
<body data-theme-default="<?= e($set['theme']) ?>" data-wallpaper-default="<?= e($set['wallpaper']) ?>">

<!-- Boot splash -->
<div class="boot-splash" id="bootSplash" aria-hidden="true">
  <div class="boot-logo"></div>
  <div class="boot-bar"><span></span></div>
</div>

<!-- Desktop wallpaper layer -->
<div class="wallpaper" id="wallpaper"></div>

<!-- Menu bar -->
<header class="menubar" id="menubar">
  <div class="menubar-left">
    <button class="mb-item mb-apple" id="appleMenuBtn" aria-label="Apple">
      <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M17.05 12.54c-.03-2.62 2.14-3.88 2.24-3.94-1.22-1.79-3.12-2.03-3.8-2.06-1.6-.17-3.13.95-3.95.95-.8 0-2.07-.92-3.4-.9-1.75.03-3.36 1.02-4.26 2.59-1.81 3.15-.46 7.82 1.31 10.38.86 1.25 1.9 2.66 3.26 2.61 1.31-.05 1.8-.85 3.39-.85 1.58 0 2.02.85 3.4.82 1.4-.02 2.29-1.27 3.15-2.52.99-1.45 1.39-2.85 1.41-2.92-.03-.01-2.72-1.05-2.75-4.16zM14.44 4.9c.72-.88 1.21-2.1 1.08-3.32-1.04.04-2.3.69-3.05 1.57-.67.78-1.26 2.03-1.1 3.22 1.16.09 2.35-.59 3.07-1.47z"/></svg>
    </button>
    <button class="mb-item mb-appname" id="mbAppName"><strong><?= e($profile['name']) ?></strong></button>
    <nav class="mb-links" id="mbLinks"><!-- links injected by JS --></nav>
  </div>
  <div class="menubar-right">
    <button class="mb-item mb-iconbtn" id="langToggle" title="FA / EN"><span class="lang-label" id="langLabel">EN</span></button>
    <button class="mb-item mb-iconbtn" id="ccBtn" aria-label="Control Center">
      <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor" aria-hidden="true"><path d="M12 3a9 9 0 1 0 9 9 9 9 0 0 0-9-9zm0 16a7 7 0 1 1 7-7 7 7 0 0 1-7 7z"/><circle cx="12" cy="12" r="3.2"/></svg>
    </button>
    <button class="mb-item mb-iconbtn" id="spotlightBtn" aria-label="Spotlight">
      <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg>
    </button>
    <span class="mb-item mb-batt" id="battIcon">
      <svg viewBox="0 0 28 14" width="22" height="12" fill="none" aria-hidden="true"><rect x="1" y="1.5" width="22" height="11" rx="3" stroke="currentColor" opacity=".5"/><rect x="2.6" y="3.1" width="15" height="7.8" rx="1.8" fill="currentColor"/><path d="M25 5v4c1.3-.3 2-1 2-2s-.7-1.7-2-2z" fill="currentColor" opacity=".5"/></svg>
    </span>
    <span class="mb-item mb-clock" id="mbClock">--:--</span>
  </div>
</header>

<!-- Dropdown menus -->
<div class="mb-dropdown" id="appleDropdown" hidden>
  <button data-act="about">درباره این مک</button>
  <hr>
  <button data-act="settings">تنظیمات سیستم…</button>
  <button data-act="terminal">ترمینال</button>
  <hr>
  <button data-act="sleep">خواب</button>
  <button data-act="restart">راه‌اندازی مجدد…</button>
  <button data-act="lock">قفل صفحه</button>
</div>
<div class="mb-dropdown" id="appDropdown" hidden><!-- app menus injected --></div>

<!-- Control center -->
<div class="control-center" id="controlCenter" hidden>
  <div class="cc-grid">
    <div class="cc-card cc-toggle" id="ccTheme">
      <span class="cc-ic"></span>
      <span class="cc-label" data-i18n="ccDarkMode">حالت تیره</span>
    </div>
    <div class="cc-card cc-toggle" id="ccLang">
      <span class="cc-ic cc-lang-ic"></span>
      <span class="cc-label">FA / EN</span>
    </div>
  </div>
  <div class="cc-card cc-wall" id="ccWall">
    <div class="cc-wall-title" data-i18n="ccWallpaper">تصویر پس‌زمینه</div>
    <div class="cc-wall-thumbs" id="ccWallThumbs"></div>
  </div>
</div>

<!-- Desktop icons -->
<div class="desktop-icons" id="desktopIcons"></div>

<!-- Desktop widgets -->
<div class="widgets" id="widgets"></div>

<!-- Windows layer -->
<main class="windows-layer" id="windowsLayer"></main>

<!-- Spotlight -->
<div class="spotlight-overlay" id="spotlight" hidden>
  <div class="spotlight-panel">
    <div class="spotlight-inputrow">
      <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5 21 21"/></svg>
      <input type="text" id="spotlightInput" autocomplete="off" spellcheck="false">
    </div>
    <ul class="spotlight-results" id="spotlightResults"></ul>
  </div>
</div>

<!-- Desktop context menu -->
<div class="context-menu" id="ctxMenu" hidden></div>

<!-- Dock -->
<nav class="dock" id="dock" aria-label="Dock">
  <ul class="dock-container" id="dockContainer"></ul>
</nav>

<!-- Toasts -->
<div class="toast-wrap" id="toasts"></div>

<!-- Screen overlays (sleep / lock) -->
<div class="screen-overlay" id="sleepOverlay" hidden></div>
<div class="screen-overlay lock" id="lockOverlay" hidden>
  <div class="lock-card">
    <div class="lock-avatar" id="lockAvatar"></div>
    <div class="lock-name" id="lockName"></div>
    <input type="password" id="lockPass" placeholder="••••••••" aria-label="password">
    <button id="lockBtn" data-i18n="unlock">ورود</button>
    <div class="lock-hint" data-i18n="lockHint">هر رمزی را وارد کنید (نمایشی)</div>
  </div>
</div>

<!-- All content (single source of truth for JS) -->
<script id="site-data" type="application/json"><?= jembed($site) ?></script>

<script src="<?= e(url('assets/js/i18n.js')) ?>?v=<?= av('assets/js/i18n.js') ?>"></script>
<script src="<?= e(url('assets/js/desktop.js')) ?>?v=<?= av('assets/js/desktop.js') ?>"></script>
<script src="<?= e(url('assets/js/apps.js')) ?>?v=<?= av('assets/js/apps.js') ?>"></script>
<script src="<?= e(url('assets/js/terminal.js')) ?>?v=<?= av('assets/js/terminal.js') ?>"></script>
<script src="<?= e(url('assets/js/boot.js')) ?>?v=<?= av('assets/js/boot.js') ?>"></script>
</body>
</html>
