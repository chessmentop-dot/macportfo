<?php
/**
 * macportfo — dynamic robots.txt (mapped from .htaccess: /robots.txt).
 */
declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once __DIR__ . '/app/router.php';

header('Content-Type: text/plain; charset=utf-8');

$base  = base_url();
$origin = site_origin() . base_url();

echo "User-agent: *\n";
echo "Disallow: {$base}/admin\n";
echo "Disallow: {$base}/api/\n";
echo "Disallow: {$base}/install.php\n";
echo "Disallow: {$base}/config/\n";
echo "Disallow: {$base}/app/\n";
echo "Disallow: {$base}/data/\n";
echo "Allow: /\n";
echo "\n";
echo "Sitemap: {$origin}/sitemap.xml\n";
