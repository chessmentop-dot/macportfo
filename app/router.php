<?php
/**
 * macportfo — front-controller routing + SEO helpers.
 *
 * Every unknown pretty URL is rewritten by .htaccess to index.php; here we
 * decide what it means:
 *   • a known section path ("/about", "/skills", "/blog", "/blog/<slug>", …)
 *     → resolved to a desktop "window" the SPA opens right after boot;
 *   • anything else (or a non-canonical spelling of a known one)
 *     → 301 redirect to the canonical URL ("/" for unknown paths).
 *
 * The site itself stays a single-page app: sections keep opening as macOS
 * windows, they simply also own real, shareable, crawlable addresses.
 */
declare(strict_types=1);

/* ── Origin & absolute URLs ──────────────────────────────────────────── */

/** Absolute site origin ("https://example.com"). settings('site_url') wins. */
function site_origin(): string
{
    $o = trim((string)settings('site_url', ''));
    if ($o !== '') {
        return rtrim(preg_replace('#^https?://#i', '', $o) === $o && !str_contains($o, '://') ? 'https://' . $o : $o, '/');
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['SERVER_PORT'] ?? null) == 443
        || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    return ($https ? 'https' : 'http') . '://' . $host;
}

/** Absolute URL for a site-relative path (profile photo, post cover…). */
function abs_url(string $rel): string
{
    if ($rel === '') {
        return '';
    }
    if (preg_match('#^https?://#i', $rel)) {
        return $rel;
    }
    return site_origin() . url($rel);
}

/* ── Route table ─────────────────────────────────────────────────────── */

/**
 * Static section routes: path → window key + data + localized SEO label.
 * (Posts are handled dynamically as "blog/<slug>".)
 */
function route_sections(string $lang): array
{
    $fa = $lang === 'fa';
    return [
        'about'    => ['app' => 'notes',    'data' => ['note' => 'about'],  'label' => $fa ? 'درباره من' : 'About Me'],
        'skills'   => ['app' => 'notes',    'data' => ['note' => 'skills'], 'label' => $fa ? 'مهارت‌ها' : 'Skills'],
        'resume'   => ['app' => 'resume',   'data' => [],                   'label' => $fa ? 'رزومه' : 'Résumé'],
        'projects' => ['app' => 'safari',   'data' => [],                   'label' => $fa ? 'پروژه‌ها' : 'Projects'],
        'blog'     => ['app' => 'blog',     'data' => [],                   'label' => $fa ? 'بلاگ' : 'Blog'],
        'photos'   => ['app' => 'photos',   'data' => [],                   'label' => $fa ? 'گالری' : 'Photos'],
        'music'    => ['app' => 'music',    'data' => [],                   'label' => $fa ? 'موسیقی' : 'Music'],
        'contact'  => ['app' => 'contact',  'data' => [],                   'label' => $fa ? 'تماس با من' : 'Contact'],
        'mail'     => ['app' => 'mail',     'data' => [],                   'label' => $fa ? 'ایمیل' : 'Mail'],
        'files'    => ['app' => 'finder',   'data' => [],                   'label' => $fa ? 'فایل‌ها' : 'Files'],
        'terminal' => ['app' => 'terminal', 'data' => [],                   'label' => 'Terminal'],
        'vscode'   => ['app' => 'vscode',   'data' => [],                   'label' => 'VS Code'],
        'settings' => ['app' => 'settings', 'data' => [],                   'label' => $fa ? 'تنظیمات' : 'Settings'],
    ];
}

/** Aliases that 301 to their canonical section (keeps one crawlable URL). */
function route_aliases(): array
{
    return ['posts' => 'blog', 'resume-pdf' => 'resume'];
}

/* ── Redirect plumbing ───────────────────────────────────────────────── */

/** "?lang=xx" of the current request (the only query param we carry over). */
function route_preserved_query(): string
{
    $q = $_GET['lang'] ?? null;
    return (is_string($q) && in_array($q, ['fa', 'en'], true)) ? '?lang=' . $q : '';
}

/** 301 to an absolute canonical path (slashes are percent-encoded). */
function route_redirect(string $path, int $code = 301): never
{
    $enc = implode('/', array_map('rawurlencode', explode('/', $path)));
    header('Location: ' . site_origin() . base_url() . $enc . route_preserved_query(), true, $code);
    exit;
}

/* ── The front-controller entry point ───────────────────────────────── */

/**
 * Resolve the request path. Returns
 *   ['app' => 'blog', 'data' => ['post' => …], 'path' => '/blog/x', 'kind' => 'post'|'section']
 * or null for the home page. Exits with a 301 for unknown / non-canonical paths.
 */
function route_handle(array $posts, string $lang): ?array
{
    $raw = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = rawurldecode($raw);
    $base = base_url();
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = substr($path, strlen($base));
    }
    $path    = preg_replace('#/+#', '/', $path) ?? $path;
    $noslash = ltrim($path, '/');           // keeps trailing slashes for the canonical check
    $trimmed = trim($path, '/');

    // "/index.php" reaching PHP directly (e.g. dev server) → canonical home.
    if ($trimmed === 'index.php') {
        $trimmed = '';
        $noslash = '';
    }

    // Home page — nothing to resolve.
    if ($trimmed === '') {
        return null;
    }

    $sections = route_sections($lang);
    $aliases  = route_aliases();
    $low      = mb_strtolower($trimmed);
    $canonical = null; // canonical decoded path ("about", "blog/My-Post", …)

    if (isset($sections[$low])) {
        $canonical = $low;
    } elseif (isset($aliases[$low])) {
        $canonical = $aliases[$low]; // alias ("/posts") → 301 to canonical
    }

    // Blog article: /blog/<slug> (slug matched against real posts).
    if ($canonical === null && preg_match('#^blog/(.+)$#u', $trimmed, $m) && !str_contains($m[1], '/')) {
        $slug   = $m[1];
        $found  = null;
        foreach ($posts as $p) {
            if ((string)$p['slug'] === $slug) {
                $found = (string)$p['slug'];
                break;
            }
        }
        if ($found !== null) {
            $canonical = 'blog/' . $found;
        } else {
            foreach ($posts as $p) { // case-insensitive fallback → 301 to exact slug
                if (mb_strtolower((string)$p['slug']) === mb_strtolower($slug)) {
                    route_redirect('/blog/' . (string)$p['slug']);
                }
            }
            route_redirect('/'); // unknown article → domain root
        }
    }

    // Canonical spelling check: trailing slash, doubled slashes, uppercase
    // or an alias → 301 to the one true URL (SEO: no duplicate content).
    if ($canonical !== null && $canonical !== $noslash) {
        route_redirect('/' . $canonical);
    }

    // Known static section → hand to the SPA.
    if ($canonical !== null && isset($sections[$canonical])) {
        $s = $sections[$canonical];
        return ['app' => $s['app'], 'data' => $s['data'], 'path' => '/' . $canonical, 'kind' => 'section'];
    }

    // Blog article → hand to the SPA with the post slug.
    if ($canonical !== null && str_starts_with($canonical, 'blog/')) {
        return ['app' => 'blog', 'data' => ['post' => substr($canonical, 5)], 'path' => '/' . $canonical, 'kind' => 'post'];
    }

    // Admin panel typo ("/admin/<missing>") → back to the panel, not the site.
    if (str_starts_with($trimmed, 'admin')) {
        route_redirect('/admin');
    }

    // Anything else does not exist → the domain root.
    route_redirect('/');
}

/* ── SEO: title / description / canonical / JSON-LD ──────────────────── */

/**
 * Build per-route SEO payload for <head>. $route may be null (home page).
 */
function route_seo(array $site, ?array $route, string $lang): array
{
    $fa       = $lang === 'fa';
    $profile  = $site['profile'];
    $siteName = trim((string)$profile['name']);
    $origin   = site_origin();

    $title       = $siteName . ' — ' . $profile['role'];
    $description = (string)$profile['headline'];
    $ogType      = 'website';
    $ogImage     = '';
    $published   = '';
    $jsonld      = [];

    if ($route && $route['kind'] === 'post') {
        $posts = array_values(array_filter($site['posts'], fn($p) => (string)$p['slug'] === (string)$route['data']['post']));
        $post  = $posts[0] ?? null;
        if ($post) {
            $title     = $post['title'] . ' — ' . ($fa ? 'بلاگ ' : 'Blog · ') . $siteName;
            $description = trim((string)$post['excerpt']) !== '' ? (string)$post['excerpt'] : mb_substr(strip_tags((string)$post['body']), 0, 160);
            $ogType    = 'article';
            $ogImage   = abs_url((string)$post['cover']);
            $published = (string)$post['date'];
        }
    } elseif ($route && $route['kind'] === 'section') {
        $sections   = route_sections($lang);
        $label      = $sections[$route['path'] !== '/' ? ltrim($route['path'], '/') : '']['label'] ?? '';
        $title      = $label . ' — ' . $siteName;
        $description = $fa
            ? $label . ' ' . $siteName . ' — ' . $profile['role'] . '. ' . $profile['headline']
            : $label . ' of ' . $siteName . ' — ' . $profile['role'] . '. ' . $profile['headline'];
    }

    if ($ogImage === '') {
        $ogImage = abs_url((string)$profile['photo']);
    }

    $canonical = $origin . base_url() . (($route['path'] ?? '') ?: '/');

    // ── JSON-LD ──
    $person = [
        '@type' => 'Person',
        'name'  => $siteName,
        'url'   => $origin . base_url() . '/',
        'jobTitle' => $profile['role'],
        'inLanguage' => $lang,
    ];
    if ($ogImage !== '') {
        $person['image'] = $ogImage;
    }
    $sameAs = array_values(array_filter(array_map(
        fn($s) => (string)($s['href'] ?? ''),
        $site['socials'] ?? []
    ), fn($h) => preg_match('#^https?://#i', $h)));
    if ($sameAs) {
        $person['sameAs'] = $sameAs;
    }
    $jsonld[] = [
        '@context' => 'https://schema.org',
        '@type'    => 'WebSite',
        'name'     => $siteName,
        'url'      => $origin . base_url() . '/',
        'inLanguage' => $lang,
    ];
    $jsonld[] = ['@context' => 'https://schema.org'] + $person;

    if ($route && $route['kind'] === 'post') {
        $posts = array_values(array_filter($site['posts'], fn($p) => (string)$p['slug'] === (string)$route['data']['post']));
        $post  = $posts[0] ?? null;
        if ($post) {
            $iso = (string)$post['date'] ? str_replace(' ', 'T', (string)$post['date']) : '';
            $jsonld[] = [
                '@context'            => 'https://schema.org',
                '@type'               => 'BlogPosting',
                'headline'            => (string)$post['title'],
                'description'         => $description,
                'inLanguage'          => $lang,
                'mainEntityOfPage'    => $canonical,
                'author'              => ['@type' => 'Person', 'name' => $siteName],
                'datePublished'       => $iso,
                'url'                 => $canonical,
            ] + ($ogImage !== '' ? ['image' => $ogImage] : []);
            $jsonld[] = [
                '@context'    => 'https://schema.org',
                '@type'       => 'BreadcrumbList',
                'itemListElement' => [
                    ['@type' => 'ListItem', 'position' => 1, 'name' => $fa ? 'خانه' : 'Home',   'item' => $origin . base_url() . '/'],
                    ['@type' => 'ListItem', 'position' => 2, 'name' => $fa ? 'بلاگ' : 'Blog',   'item' => $origin . base_url() . '/blog'],
                    ['@type' => 'ListItem', 'position' => 3, 'name' => (string)$post['title'],  'item' => $canonical],
                ],
            ];
        }
    } elseif ($route && $route['kind'] === 'section' && $route['path'] === '/blog') {
        $items = [];
        $pos = 1;
        foreach ($site['posts'] as $p) {
            $items[] = [
                '@type'    => 'ListItem',
                'position' => $pos++,
                'name'     => (string)$p['title'],
                'url'      => $origin . base_url() . '/blog/' . (string)$p['slug'],
            ];
        }
        $jsonld[] = [
            '@context' => 'https://schema.org',
            '@type'    => 'Blog',
            'name'     => ($fa ? 'بلاگ ' : 'Blog · ') . $siteName,
            'url'      => $origin . base_url() . '/blog',
            'inLanguage' => $lang,
        ] + ($items ? ['blogPost' => $items] : []);
    }

    return [
        'title'       => $title,
        'description' => $description,
        'canonical'   => $canonical,
        'ogType'      => $ogType,
        'ogImage'     => $ogImage,
        'published'   => $published,
        'jsonld'      => $jsonld,
    ];
}
