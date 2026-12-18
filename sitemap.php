<?php
/**
 * macportfo — dynamic sitemap.xml (mapped from .htaccess: /sitemap.xml).
 * Lists every section URL plus all published blog articles.
 */
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/router.php';

header('Content-Type: application/xml; charset=utf-8');

$lang  = 'fa'; // URLs are language-independent (?lang= switches at runtime)
$site  = Content::siteData($lang);
$origin = site_origin() . base_url();

$urls = [
    ['loc' => '/',          'priority' => '1.0', 'changefreq' => 'weekly'],
    ['loc' => '/about',     'priority' => '0.9', 'changefreq' => 'monthly'],
    ['loc' => '/skills',    'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => '/resume',    'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => '/projects',  'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => '/blog',      'priority' => '0.9', 'changefreq' => 'daily'],
    ['loc' => '/photos',    'priority' => '0.6', 'changefreq' => 'monthly'],
    ['loc' => '/music',     'priority' => '0.5', 'changefreq' => 'monthly'],
    ['loc' => '/contact',   'priority' => '0.7', 'changefreq' => 'monthly'],
];

$lastmod = date('Y-m-d');
foreach ($site['posts'] as $p) {
    $ts = (string)$p['date'] !== '' ? strtotime((string)$p['date']) : false;
    $urls[] = [
        'loc'        => '/blog/' . (string)$p['slug'],
        'priority'   => '0.8',
        'changefreq' => 'monthly',
        'lastmod'    => $ts ? date('Y-m-d', $ts) : $lastmod,
    ];
}

echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $u) {
    $enc = implode('/', array_map('rawurlencode', explode('/', $u['loc'])));
    echo "  <url>\n";
    echo '    <loc>' . e($origin . $enc) . "</loc>\n";
    if (!empty($u['lastmod'])) {
        echo '    <lastmod>' . $u['lastmod'] . "</lastmod>\n";
    }
    echo '    <changefreq>' . $u['changefreq'] . "</changefreq>\n";
    echo '    <priority>' . $u['priority'] . "</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";
