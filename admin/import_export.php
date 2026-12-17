<?php
/**
 * Admin — import / export all content as one JSON file.
 * Format documented in IMPORT_FORMAT.md (repo root) and on this page.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/admin_common.php';

function build_export(): array
{
    $profileKeys = [
        'profile_name_fa', 'profile_name_en', 'profile_initials', 'profile_role_fa', 'profile_role_en',
        'profile_headline_fa', 'profile_headline_en', 'profile_location_fa', 'profile_location_en',
        'profile_email', 'profile_phone', 'profile_website',
        'profile_availability_fa', 'profile_availability_en',
        'profile_education_fa', 'profile_education_en', 'profile_university_fa', 'profile_university_en',
        'profile_summary_fa', 'profile_summary_en', 'profile_focus_fa', 'profile_focus_en',
        'profile_motto_fa', 'profile_motto_en', 'profile_avatar', 'profile_resume_pdf',
        'fun_facts_fa', 'fun_facts_en',
    ];
    $profile = [];
    foreach ($profileKeys as $k) {
        $profile[substr($k, strlen('profile_'))] = settings($k, '');
    }
    $profile['fun_facts_fa'] = settings('fun_facts_fa', '');
    $profile['fun_facts_en'] = settings('fun_facts_en', '');
    $profile['socials'] = Content::socials();

    $projects = [];
    foreach (Database::all("SELECT * FROM projects ORDER BY sort_order ASC, id ASC") as $r) {
        $projects[] = [
            'slug' => $r['slug'],
            'title_fa' => $r['title_fa'], 'title_en' => $r['title_en'],
            'summary_fa' => $r['summary_fa'], 'summary_en' => $r['summary_en'],
            'description_fa' => $r['description_fa'], 'description_en' => $r['description_en'],
            'tags' => json_decode((string)$r['tags_json'], true) ?: [],
            'cover' => $r['cover'],
            'images' => json_decode((string)$r['images_json'], true) ?: [],
            'live_url' => $r['live_url'], 'repo_url' => $r['repo_url'],
            'year' => $r['year'],
            'featured' => (int)$r['featured'],
            'status' => (int)$r['status'],
        ];
    }
    $skills = [];
    foreach (Database::all("SELECT * FROM skills ORDER BY sort_order ASC") as $r) {
        $skills[] = [
            'category_fa' => $r['category_fa'], 'category_en' => $r['category_en'],
            'items' => json_decode((string)$r['items_json'], true) ?: [],
        ];
    }
    $experience = [];
    foreach (Database::all("SELECT * FROM experience ORDER BY sort_order ASC") as $r) {
        $experience[] = [
            'kind' => $r['kind'],
            'title_fa' => $r['title_fa'], 'title_en' => $r['title_en'],
            'org_fa' => $r['org_fa'], 'org_en' => $r['org_en'],
            'period_fa' => $r['period_fa'], 'period_en' => $r['period_en'],
            'description_fa' => $r['description_fa'], 'description_en' => $r['description_en'],
        ];
    }
    $posts = [];
    foreach (Database::all("SELECT * FROM posts ORDER BY published_at DESC") as $r) {
        $posts[] = [
            'slug' => $r['slug'],
            'title_fa' => $r['title_fa'], 'title_en' => $r['title_en'],
            'excerpt_fa' => $r['excerpt_fa'], 'excerpt_en' => $r['excerpt_en'],
            'body_fa' => $r['body_fa'], 'body_en' => $r['body_en'],
            'cover' => $r['cover'],
            'status' => (int)$r['status'],
            'published_at' => $r['published_at'],
        ];
    }
    $photos = [];
    foreach (Database::all("SELECT * FROM photos ORDER BY sort_order ASC") as $r) {
        $photos[] = ['title_fa' => $r['title_fa'], 'title_en' => $r['title_en'], 'image' => $r['image']];
    }
    $tracks = [];
    foreach (Database::all("SELECT * FROM tracks ORDER BY sort_order ASC") as $r) {
        $tracks[] = ['title_fa' => $r['title_fa'], 'title_en' => $r['title_en'], 'artist' => $r['artist'], 'cover' => $r['cover'], 'url' => $r['url']];
    }

    // Desktop widgets, layouts and admin files/folders
    $desktop = [];
    foreach (
        ['hero_title_fa', 'hero_title_en', 'hero_text_fa', 'hero_text_en',
         'hero_name_fa', 'hero_name_en', 'hero_welcome_fa', 'hero_welcome_en',
         'hero_skills_fa', 'hero_skills_en'] as $k
    ) {
        $desktop[$k] = (string)settings($k, '');
    }
    $layout = function (string $key, array $fallback) {
        $arr = json_decode((string)settings($key, '[]'), true);
        return is_array($arr) && $arr ? array_values($arr) : $fallback;
    };
    $desktop['layout_dock'] = $layout('layout_dock', \Schema::DEFAULT_DOCK);
    $desktop['layout_mobile_home'] = $layout('layout_mobile_home', \Schema::DEFAULT_MOBILE_HOME);
    $desktop['layout_mobile_home2'] = $layout('layout_mobile_home2', \Schema::DEFAULT_MOBILE_HOME2);
    $desktop['layout_mobile_dock'] = $layout('layout_mobile_dock', \Schema::DEFAULT_MOBILE_DOCK);
    $desktop['layout_desktop_icons'] = $layout('layout_desktop_icons', \Schema::DEFAULT_DESKTOP_ICONS);
    $desktop['layout_widgets'] = $layout('layout_widgets', \Schema::DEFAULT_WIDGETS);

    $files = [];
    try {
        foreach (Database::all("SELECT * FROM desk_files ORDER BY sort_order ASC, id ASC") as $r) {
            $files[] = [
                'id'        => (int)$r['id'],
                'parent_id' => $r['parent_id'] !== null ? (int)$r['parent_id'] : null,
                'kind'      => $r['kind'] === 'folder' ? 'folder' : 'note',
                'title_fa'  => $r['title_fa'],
                'title_en'  => $r['title_en'],
                'body_fa'   => (string)($r['body_fa'] ?? ''),
                'body_en'   => (string)($r['body_en'] ?? ''),
            ];
        }
    } catch (Throwable $e) {
        $files = [];
    }

    return [
        '_format' => 'macportfo.export',
        '_version' => 2,
        '_exported_at' => date('c'),
        'profile' => $profile,
        'projects' => $projects,
        'skills' => $skills,
        'experience' => $experience,
        'posts' => $posts,
        'photos' => $photos,
        'tracks' => $tracks,
        'desktop' => $desktop,
        'files' => $files,
    ];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $act = (string)($_POST['act'] ?? '');

    if ($act === 'export') {
        $json = json_encode(build_export(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="macportfo-content-' . date('Ymd-His') . '.json"');
        header('Content-Length: ' . strlen($json));
        echo $json;
        exit;
    }

    if ($act === 'import') {
        $mode = ($_POST['mode'] ?? 'merge') === 'replace' ? 'replace' : 'merge';
        $raw = '';
        if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $raw = (string)file_get_contents($_FILES['file']['tmp_name']);
        } elseif (trim((string)($_POST['json_text'] ?? '')) !== '') {
            $raw = (string)$_POST['json_text'];
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['_format'] ?? '') !== 'macportfo.export') {
            admin_flash('فایل معتبر نیست. کلید "_format" باید برابر "macportfo.export" باشد — فرمت را از همین صفحه ببینید.', 'err');
            redirect('import_export');
        }

        $pdo = Database::pdo();
        $report = [];
        try {
            $pdo->beginTransaction();

            // profile keys
            $pk = $data['profile'] ?? [];
            if (is_array($pk)) {
                $map = [
                    'name_fa' => 'profile_name_fa', 'name_en' => 'profile_name_en',
                    'initials' => 'profile_initials', 'role_fa' => 'profile_role_fa', 'role_en' => 'profile_role_en',
                    'headline_fa' => 'profile_headline_fa', 'headline_en' => 'profile_headline_en',
                    'location_fa' => 'profile_location_fa', 'location_en' => 'profile_location_en',
                    'email' => 'profile_email', 'phone' => 'profile_phone', 'website' => 'profile_website',
                    'availability_fa' => 'profile_availability_fa', 'availability_en' => 'profile_availability_en',
                    'education_fa' => 'profile_education_fa', 'education_en' => 'profile_education_en',
                    'university_fa' => 'profile_university_fa', 'university_en' => 'profile_university_en',
                    'summary_fa' => 'profile_summary_fa', 'summary_en' => 'profile_summary_en',
                    'focus_fa' => 'profile_focus_fa', 'focus_en' => 'profile_focus_en',
                    'motto_fa' => 'profile_motto_fa', 'motto_en' => 'profile_motto_en',
                    'avatar' => 'profile_avatar', 'resume_pdf' => 'profile_resume_pdf',
                    'fun_facts_fa' => 'fun_facts_fa', 'fun_facts_en' => 'fun_facts_en',
                ];
                $applied = 0;
                foreach ($map as $jsonKey => $dbKey) {
                    if (array_key_exists($jsonKey, $pk)) {
                        setting_set($dbKey, (string)$pk[$jsonKey]);
                        $applied++;
                    }
                }
                if (!empty($pk['socials']) && is_array($pk['socials'])) {
                    $socials = [];
                    foreach ($pk['socials'] as $s) {
                        if (!is_array($s)) {
                            continue;
                        }
                        $socials[] = [
                            'id' => (string)($s['id'] ?? uniqid('s')),
                            'label' => (string)($s['label'] ?? ''),
                            'handle' => (string)($s['handle'] ?? ''),
                            'href' => (string)($s['href'] ?? ''),
                        ];
                    }
                    setting_set('socials_json', json_encode($socials, JSON_UNESCAPED_UNICODE));
                    $report[] = 'شبکه‌های اجتماعی: ' . count($socials);
                }
                $report[] = "فیلدهای پروفایل: $applied";
            }

            // projects
            $projects = is_array($data['projects'] ?? null) ? $data['projects'] : [];
            if ($mode === 'replace') {
                Database::run("DELETE FROM projects");
            }
            $pi = 0;
            foreach ($projects as $p) {
                if (!is_array($p) || (($p['title_fa'] ?? '') === '' && ($p['title_en'] ?? '') === '')) {
                    continue;
                }
                $slug = (string)($p['slug'] ?? '') ?: slugify((string)($p['title_en'] ?? $p['title_fa']));
                $exists = Database::one("SELECT id FROM projects WHERE slug = ?", [$slug]);
                if ($mode === 'merge' && $exists) {
                    continue;
                }
                $vals = [
                    $slug,
                    (string)($p['title_fa'] ?? ''), (string)($p['title_en'] ?? ''),
                    (string)($p['summary_fa'] ?? ''), (string)($p['summary_en'] ?? ''),
                    (string)($p['description_fa'] ?? ''), (string)($p['description_en'] ?? ''),
                    json_encode(is_array($p['tags'] ?? null) ? $p['tags'] : [], JSON_UNESCAPED_UNICODE),
                    (string)($p['cover'] ?? ''),
                    json_encode(is_array($p['images'] ?? null) ? $p['images'] : [], JSON_UNESCAPED_UNICODE),
                    (string)($p['live_url'] ?? ''), (string)($p['repo_url'] ?? ''),
                    (string)($p['year'] ?? ''),
                    !empty($p['featured']) ? 1 : 0,
                    !isset($p['status']) || $p['status'] ? 1 : 0,
                    date('Y-m-d H:i:s'),
                ];
                if ($exists) {
                    Database::run(
                        "UPDATE projects SET slug=?, title_fa=?, title_en=?, summary_fa=?, summary_en=?, description_fa=?, description_en=?,
                         tags_json=?, cover=?, images_json=?, live_url=?, repo_url=?, year=?, featured=?, status=? WHERE id=?",
                        [...$vals, (int)$exists['id']]
                    );
                } else {
                    $max = (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM projects") + 1;
                    Database::run(
                        "INSERT INTO projects (slug, title_fa, title_en, summary_fa, summary_en, description_fa, description_en,
                         tags_json, cover, images_json, live_url, repo_url, year, featured, status, created_at, sort_order)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)",
                        [...$vals, $max]
                    );
                    $pi++;
                }
            }
            if ($pi || $mode === 'replace') {
                $report[] = "پروژه‌ها: " . ($mode === 'replace' ? count($projects) . ' (جایگزینی)' : "$pi جدید");
            }

            // skills (always replace whole list — it is a small ordered set)
            if (is_array($data['skills'] ?? null)) {
                Database::run("DELETE FROM skills");
                $i = 0;
                foreach ($data['skills'] as $s) {
                    if (!is_array($s)) {
                        continue;
                    }
                    Database::run(
                        "INSERT INTO skills (category_fa, category_en, items_json, sort_order) VALUES (?,?,?,?)",
                        [
                            (string)($s['category_fa'] ?? ''), (string)($s['category_en'] ?? ''),
                            json_encode(is_array($s['items'] ?? null) ? $s['items'] : [], JSON_UNESCAPED_UNICODE), $i++,
                        ]
                    );
                }
                $report[] = "مهارت‌ها: $i دسته";
            }

            // experience
            if (is_array($data['experience'] ?? null)) {
                if ($mode === 'replace') {
                    Database::run("DELETE FROM experience");
                }
                $i = 0;
                foreach ($data['experience'] as $ex) {
                    if (!is_array($ex)) {
                        continue;
                    }
                    $max = (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM experience") + 1;
                    Database::run(
                        "INSERT INTO experience (kind, title_fa, title_en, org_fa, org_en, period_fa, period_en, description_fa, description_en, sort_order)
                         VALUES (?,?,?,?,?,?,?,?,?,?)",
                        [
                            ($ex['kind'] ?? 'work') === 'education' ? 'education' : 'work',
                            (string)($ex['title_fa'] ?? ''), (string)($ex['title_en'] ?? ''),
                            (string)($ex['org_fa'] ?? ''), (string)($ex['org_en'] ?? ''),
                            (string)($ex['period_fa'] ?? ''), (string)($ex['period_en'] ?? ''),
                            (string)($ex['description_fa'] ?? ''), (string)($ex['description_en'] ?? ''),
                            $max,
                        ]
                    );
                    $i++;
                }
                $report[] = "سوابق: $i مورد";
            }

            // posts
            $posts = is_array($data['posts'] ?? null) ? $data['posts'] : [];
            if ($mode === 'replace') {
                Database::run("DELETE FROM posts");
            }
            $ni = 0;
            foreach ($posts as $p) {
                if (!is_array($p) || (($p['title_fa'] ?? '') === '' && ($p['title_en'] ?? '') === '')) {
                    continue;
                }
                $slug = (string)($p['slug'] ?? '') ?: slugify((string)($p['title_en'] ?? $p['title_fa']));
                $exists = Database::one("SELECT id FROM posts WHERE slug = ?", [$slug]);
                if ($mode === 'merge' && $exists) {
                    continue;
                }
                $published = (string)($p['published_at'] ?? date('Y-m-d H:i:s'));
                if ($exists) {
                    Database::run(
                        "UPDATE posts SET slug=?, title_fa=?, title_en=?, excerpt_fa=?, excerpt_en=?, body_fa=?, body_en=?, cover=?, status=?, published_at=? WHERE id=?",
                        [
                            $slug, (string)($p['title_fa'] ?? ''), (string)($p['title_en'] ?? ''),
                            (string)($p['excerpt_fa'] ?? ''), (string)($p['excerpt_en'] ?? ''),
                            (string)($p['body_fa'] ?? ''), (string)($p['body_en'] ?? ''),
                            (string)($p['cover'] ?? ''),
                            !isset($p['status']) || $p['status'] ? 1 : 0,
                            $published !== '' ? $published : date('Y-m-d H:i:s'),
                            (int)$exists['id'],
                        ]
                    );
                } else {
                    Database::run(
                        "INSERT INTO posts (slug, title_fa, title_en, excerpt_fa, excerpt_en, body_fa, body_en, cover, status, published_at, created_at)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?)",
                        [
                            $slug, (string)($p['title_fa'] ?? ''), (string)($p['title_en'] ?? ''),
                            (string)($p['excerpt_fa'] ?? ''), (string)($p['excerpt_en'] ?? ''),
                            (string)($p['body_fa'] ?? ''), (string)($p['body_en'] ?? ''),
                            (string)($p['cover'] ?? ''),
                            !isset($p['status']) || $p['status'] ? 1 : 0,
                            $published !== '' ? $published : date('Y-m-d H:i:s'),
                            date('Y-m-d H:i:s'),
                        ]
                    );
                    $ni++;
                }
            }
            if ($ni || $mode === 'replace') {
                $report[] = "نوشته‌ها: " . ($mode === 'replace' ? count($posts) . ' (جایگزینی)' : "$ni جدید");
            }

            // photos
            if (is_array($data['photos'] ?? null)) {
                if ($mode === 'replace') {
                    Database::run("DELETE FROM photos");
                }
                $i = 0;
                foreach ($data['photos'] as $ph) {
                    if (!is_array($ph) || empty($ph['image'])) {
                        continue;
                    }
                    Database::run(
                        "INSERT INTO photos (title_fa, title_en, image, sort_order, created_at) VALUES (?,?,?,?,?)",
                        [
                            (string)($ph['title_fa'] ?? ''), (string)($ph['title_en'] ?? ''),
                            (string)$ph['image'],
                            (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM photos") + 1,
                            date('Y-m-d H:i:s'),
                        ]
                    );
                    $i++;
                }
                $report[] = "عکس‌ها: $i";
            }

            // tracks
            if (is_array($data['tracks'] ?? null)) {
                if ($mode === 'replace') {
                    Database::run("DELETE FROM tracks");
                }
                $i = 0;
                foreach ($data['tracks'] as $tr) {
                    if (!is_array($tr) || empty($tr['url'])) {
                        continue;
                    }
                    Database::run(
                        "INSERT INTO tracks (title_fa, title_en, artist, cover, url, sort_order) VALUES (?,?,?,?,?,?)",
                        [
                            (string)($tr['title_fa'] ?? ''), (string)($tr['title_en'] ?? ''),
                            (string)($tr['artist'] ?? ''), (string)($tr['cover'] ?? ''),
                            (string)$tr['url'],
                            (int)Database::value("SELECT COALESCE(MAX(sort_order), -1) FROM tracks") + 1,
                        ]
                    );
                    $i++;
                }
                $report[] = "آهنگ‌ها: $i";
            }

            $pdo->commit();
            admin_flash('ایمپورت موفق بود — ' . implode('، ', $report));
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('import failed: ' . $e->getMessage());
            admin_flash('ایمپورت ناموفق بود: ' . $e->getMessage(), 'err');
        }
        redirect('import_export');
    }

    if ($act === 'import_desktop') {
        // desktop widgets + layouts + files (imported from the same JSON file)
        $raw = '';
        if (!empty($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $raw = (string)file_get_contents($_FILES['file']['tmp_name']);
        } elseif (trim((string)($_POST['json_text'] ?? '')) !== '') {
            $raw = (string)$_POST['json_text'];
        }
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['_format'] ?? '') !== 'macportfo.export') {
            admin_flash('فایل معتبر نیست. کلید "_format" باید برابر "macportfo.export" باشد.', 'err');
            redirect('import_export');
        }
        try {
            $d = is_array($data['desktop'] ?? null) ? $data['desktop'] : [];
            foreach (
                ['hero_title_fa', 'hero_title_en', 'hero_text_fa', 'hero_text_en',
                 'hero_name_fa', 'hero_name_en', 'hero_welcome_fa', 'hero_welcome_en',
                 'hero_skills_fa', 'hero_skills_en'] as $k
            ) {
                if (array_key_exists($k, $d)) {
                    setting_set($k, (string)$d[$k]);
                }
            }
            $sets = [
                'layout_dock' => \Schema::DEFAULT_DOCK,
                'layout_mobile_home' => \Schema::DEFAULT_MOBILE_HOME,
                'layout_mobile_home2' => \Schema::DEFAULT_MOBILE_HOME2,
                'layout_mobile_dock' => \Schema::DEFAULT_MOBILE_DOCK,
                'layout_desktop_icons' => \Schema::DEFAULT_DESKTOP_ICONS,
                'layout_widgets' => \Schema::DEFAULT_WIDGETS,
            ];
            foreach ($sets as $k => $fallback) {
                if (isset($d[$k]) && is_array($d[$k]) && $d[$k]) {
                    setting_set($k, json_encode(array_values($d[$k]), JSON_UNESCAPED_UNICODE));
                }
            }
            $report = ['متن‌ها و چیدمان دسکتاپ'];
            $files = is_array($data['files'] ?? null) ? $data['files'] : [];
            if ($files) {
                Database::run("DELETE FROM desk_files");
                $i = 0;
                foreach ($files as $f) {
                    if (!is_array($f)) {
                        continue;
                    }
                    Database::run(
                        "INSERT INTO desk_files (id, parent_id, kind, title_fa, title_en, body_fa, body_en, sort_order, created_at)
                         VALUES (?,?,?,?,?,?,?,?,?)",
                        [
                            (int)($f['id'] ?? 0) ?: $i + 1,
                            isset($f['parent_id']) && $f['parent_id'] !== null ? (int)$f['parent_id'] : null,
                            ($f['kind'] ?? 'note') === 'folder' ? 'folder' : 'note',
                            (string)($f['title_fa'] ?? ''), (string)($f['title_en'] ?? ''),
                            (string)($f['body_fa'] ?? ''), (string)($f['body_en'] ?? ''),
                            $i++, date('Y-m-d H:i:s'),
                        ]
                    );
                }
                $report[] = "فایل‌ها: $i";
            }
            admin_flash('ایمپورت بخش دسکتاپ موفق بود — ' . implode('، ', $report));
        } catch (Throwable $e) {
            error_log('desktop import failed: ' . $e->getMessage());
            admin_flash('ایمپورت ناموفق بود: ' . $e->getMessage(), 'err');
        }
        redirect('import_export');
    }
}

// export download (GET ?act=export)
if (($_GET['act'] ?? '') === 'export') {
    $json = json_encode(build_export(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="macportfo-content-' . date('Ymd-His') . '.json"');
    header('Content-Length: ' . strlen($json));
    echo $json;
    exit;
}

// example template for download
if (($_GET['template'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="macportfo-import-template.json"');
    echo json_encode([
        '_format' => 'macportfo.export',
        '_version' => 1,
        '_exported_at' => date('c'),
        'profile' => [
            'name_fa' => 'نام شما', 'name_en' => 'Your Name', 'initials' => 'YN',
            'role_fa' => 'توسعه‌دهنده', 'role_en' => 'Developer',
            'headline_fa' => '', 'headline_en' => '',
            'location_fa' => '', 'location_en' => '',
            'email' => 'you@example.com', 'phone' => '', 'website' => '',
            'availability_fa' => '', 'availability_en' => '',
            'education_fa' => '', 'education_en' => '', 'university_fa' => '', 'university_en' => '',
            'summary_fa' => "پاراگراف اول\n\nپاراگراف دوم", 'summary_en' => "",
            'focus_fa' => "مورد اول\nمورد دوم", 'focus_en' => "",
            'motto_fa' => '', 'motto_en' => '',
            'avatar' => '', 'resume_pdf' => '',
            'fun_facts_fa' => "نکته اول\nنکته دوم", 'fun_facts_en' => "",
            'socials' => [
                ['id' => 'github', 'label' => 'GitHub', 'handle' => '@username', 'href' => 'https://github.com/username'],
            ],
        ],
        'projects' => [[
            'slug' => 'my-project',
            'title_fa' => 'پروژه من', 'title_en' => 'My Project',
            'summary_fa' => 'خلاصه کوتاه', 'summary_en' => 'Short summary',
            'description_fa' => "## تیتر\n\nمتن توضیحات…", 'description_en' => "",
            'tags' => ['PHP', 'MySQL'],
            'cover' => 'assets/img/media/cover-1.svg',
            'images' => ['assets/img/media/shot-1.svg'],
            'live_url' => '', 'repo_url' => '',
            'year' => '1403', 'featured' => 1, 'status' => 1,
        ]],
        'skills' => [['category_fa' => 'بک‌اند', 'category_en' => 'Backend', 'items' => ['PHP', 'Laravel']]],
        'experience' => [[
            'kind' => 'work', 'title_fa' => 'توسعه‌دهنده وب', 'title_en' => 'Web Developer',
            'org_fa' => 'شرکت نمونه', 'org_en' => 'Sample Co.',
            'period_fa' => '۱۴۰۲ تاکنون', 'period_en' => '2023 - Present',
            'description_fa' => '', 'description_en' => '',
        ]],
        'posts' => [[
            'slug' => 'hello-world',
            'title_fa' => 'اولین نوشته', 'title_en' => 'Hello World',
            'excerpt_fa' => '', 'excerpt_en' => '',
            'body_fa' => "## سلام\n\nمتن نوشته…", 'body_en' => "",
            'cover' => 'assets/img/media/post-1.svg', 'status' => 1,
            'published_at' => date('Y-m-d H:i:s'),
        ]],
        'photos' => [['title_fa' => '', 'title_en' => '', 'image' => 'assets/img/media/shot-2.svg']],
        'tracks' => [['title_fa' => '', 'title_en' => '', 'artist' => '', 'cover' => '', 'url' => 'https://example.com/song.mp3']],
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

$exportPreview = json_encode(build_export(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
admin_head('ایمپورت / اکسپورت', 'io');
?>
<div class="main-head"><h1>ایمپورت / اکسپورت محتوا</h1></div>

<div class="card">
  <h2>اکسپورت (بکاپ)</h2>
  <p class="muted" style="margin-bottom:12px">کل محتوای سایت — پروفایل، پروژه‌ها، مهارت‌ها، سوابق، نوشته‌ها، عکس‌ها و آهنگ‌ها — به‌صورت یک فایل JSON.</p>
  <a class="btn primary" href="import_export?act=export" data-no-nav>دانلود خروجی JSON</a>
</div>

<div class="card">
  <h2>ایمپورت</h2>
  <div class="alert warn">
    توجه: «جایگزینی» همه محتوای فعلی آن بخش‌ها را پاک می‌کند و با فایل شما عوض می‌کند.
    «ادغام» فقط موارد جدید را اضافه می‌کند و موارد موجود را دست نمی‌زند (بر اساس slug برای پروژه/نوشته).
    دسته‌های مهارت همیشه کامل جایگزین می‌شوند. قبل از ایمپورت بزرگ، یک خروجی بکاپ بگیرید.
  </div>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="import">
    <div class="field"><label>فایل JSON</label><input type="file" name="file" accept=".json,application/json"></div>
    <div class="field"><label>یا متن JSON را اینجا بچسبانید</label><textarea name="json_text" rows="6" dir="ltr" style="font-family:ui-monospace,monospace; font-size:12px"></textarea></div>
    <div class="toolbar-row" style="margin-bottom:12px">
      <label class="toolbar-row" style="gap:6px"><input type="radio" name="mode" value="merge" checked> ادغام (پیشنهادی)</label>
      <label class="toolbar-row" style="gap:6px"><input type="radio" name="mode" value="replace"> جایگزینی کامل</label>
    </div>
    <button class="btn primary" type="submit">شروع ایمپورت</button>
    <a class="btn" href="import_export?template=1" data-no-nav style="margin-inline-start:8px">دانلود قالب نمونه JSON</a>
  </form>
</div>

<div class="card">
  <h2>ایمپورت بخش دسکتاپ (ویجت‌ها، چیدمان داک و فایل‌ها)</h2>
  <p class="muted" style="margin:-6px 0 12px">
    همین فایل خروجی JSON شامل متن‌های دسکتاپ، چیدمان Dock/موبایل و پوشه‌ها/یادداشت‌ها هم هست.
    اگر می‌خواهید فقط این بخش را بازیابی کنید (بدون دست‌زدن به پروژه‌ها و نوشته‌ها)، فایل را اینجا ایمپورت کنید.
  </p>
  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    <input type="hidden" name="act" value="import_desktop">
    <div class="field"><label>فایل JSON خروجی</label><input type="file" name="file" accept=".json,application/json"></div>
    <button class="btn primary" type="submit">ایمپورت بخش دسکتاپ</button>
  </form>
</div>

<div class="card">
  <h2>فرمت فایل (خلاصه)</h2>
  <p class="muted" style="margin-bottom:10px">
    مستند کامل در فایل <span class="kbd">IMPORT_FORMAT.md</span> ریپازیتوری.
    فایل باید یک JSON با این ساختار باشد؛ کلید <span class="kbd">_format</span> الزامی است:
  </p>
  <div class="code-box">{
  "_format": "macportfo.export",
  "_version": 1,
  "profile": {
    "name_fa": "...", "name_en": "...",
    "summary_fa": "پاراگراف ۱\n\nپاراگراف ۲",
    "focus_fa": "هر خط یک مورد",
    "socials": [{ "id":"github", "label":"GitHub", "handle":"@u", "href":"https://..." }]
  },
  "projects": [{
    "slug": "unique-slug",
    "title_fa": "...", "title_en": "...",
    "summary_fa": "...", "summary_en": "...",
    "description_fa": "markdown ...", "description_en": "...",
    "tags": ["PHP", "MySQL"],
    "cover": "assets/img/media/cover-1.svg | uploads/projects/xxx.jpg | https://...",
    "images": ["..."],
    "live_url": "", "repo_url": "", "year": "1403",
    "featured": 1, "status": 1
  }],
  "skills":     [{ "category_fa": "...", "category_en": "...", "items": ["PHP", "Laravel"] }],
  "experience": [{ "kind": "work|education", "title_fa": "...", "org_fa": "...", "period_fa": "..." }],
  "posts":      [{ "slug": "...", "title_fa": "...", "body_fa": "markdown", "cover": "...", "status": 1, "published_at": "2025-01-01 10:00:00" }],
  "photos":     [{ "title_fa": "...", "image": "..." }],
  "tracks":     [{ "title_fa": "...", "artist": "...", "cover": "...", "url": "..." }]
}</div>
  <p class="muted" style="margin-top:10px">
    تصاویر به‌صورت فایل منتقل نمی‌شوند؛ در JSON مسیر آن‌ها ذخیره می‌شود. برای مسیرها سه حالت مجاز است:
    مسیر داخل سایت مثل <span class="kbd">assets/img/...</span> یا <span class="kbd">uploads/...</span>، یا آدرس کامل <span class="kbd">https://</span>.
    اگر از هاست دیگری می‌آیید، فایل‌های تصویر را جدا آپلود کنید و مسیرها را در فایل ویرایش کنید.
  </p>
</div>

<div class="card">
  <h2>پیش‌نمایش خروجی فعلی</h2>
  <div class="code-box"><?= e($exportPreview) ?></div>
</div>
<?php admin_foot(); ?>
