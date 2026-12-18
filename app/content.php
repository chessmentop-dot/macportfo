<?php
/**
 * Content assembly: reads DB rows and shapes them for the frontend.
 */
declare(strict_types=1);

final class Content
{
    private const WALLPAPERS = [
        ['id' => 'sonoma',  'name_fa' => 'سونوما',  'name_en' => 'Sonoma',  'light' => 'assets/img/wallpapers/sonoma-light.svg',  'dark' => 'assets/img/wallpapers/sonoma-dark.svg'],
        ['id' => 'sequoia', 'name_fa' => 'سکویا',   'name_en' => 'Sequoia', 'light' => 'assets/img/wallpapers/sequoia-light.svg', 'dark' => 'assets/img/wallpapers/sequoia-dark.svg'],
        ['id' => 'ventura', 'name_fa' => 'ونتورا',   'name_en' => 'Ventura', 'light' => 'assets/img/wallpapers/ventura-light.svg', 'dark' => 'assets/img/wallpapers/ventura-dark.svg'],
        ['id' => 'monterey','name_fa' => 'مونتری',   'name_en' => 'Monterey','light' => 'assets/img/wallpapers/monterey-light.svg','dark' => 'assets/img/wallpapers/monterey-dark.svg'],
        ['id' => 'aurora',  'name_fa' => 'شفق',      'name_en' => 'Aurora',  'light' => 'assets/img/wallpapers/aurora-light.svg',  'dark' => 'assets/img/wallpapers/aurora-dark.svg'],
        ['id' => 'sunset',  'name_fa' => 'غروب',     'name_en' => 'Sunset',  'light' => 'assets/img/wallpapers/sunset-light.svg',  'dark' => 'assets/img/wallpapers/sunset-dark.svg'],
        ['id' => 'graphite','name_fa' => 'گرافیت',   'name_en' => 'Graphite','light' => 'assets/img/wallpapers/graphite-light.svg','dark' => 'assets/img/wallpapers/graphite-dark.svg'],
    ];

    public static function wallpapers(): array
    {
        return self::WALLPAPERS;
    }

    public static function settings(): array
    {
        return [
            'theme'    => settings('default_theme', 'dark') ?: 'dark',
            'wallpaper' => settings('default_wallpaper', 'sonoma') ?: 'sonoma',
        ];
    }

    public static function profile(string $lang): array
    {
        $g = fn(string $k, ?string $d = '') => settings('profile_' . $k, $d);
        $summary = lang_pair((string)settings('profile_summary_fa'), (string)settings('profile_summary_en'), $lang);
        $focus   = lang_pair((string)settings('profile_focus_fa'), (string)settings('profile_focus_en'), $lang);
        return [
            'name'         => lang_pair((string)settings('profile_name_fa'), (string)settings('profile_name_en'), $lang),
            'firstName'    => mb_substr(lang_pair((string)settings('profile_name_fa'), (string)settings('profile_name_en'), $lang), 0, 30),
            'initials'     => (string)$g('initials', 'ME'),
            'photo'        => (string)$g('avatar'),
            'role'         => lang_pair((string)settings('profile_role_fa'), (string)settings('profile_role_en'), $lang),
            'headline'     => lang_pair((string)settings('profile_headline_fa'), (string)settings('profile_headline_en'), $lang),
            'location'     => lang_pair((string)settings('profile_location_fa'), (string)settings('profile_location_en'), $lang),
            'email'        => (string)$g('email'),
            'phone'        => (string)$g('phone'),
            'website'      => (string)$g('website'),
            'availability' => lang_pair((string)settings('profile_availability_fa'), (string)settings('profile_availability_en'), $lang),
            'education'    => lang_pair((string)settings('profile_education_fa'), (string)settings('profile_education_en'), $lang),
            'university'   => lang_pair((string)settings('profile_university_fa'), (string)settings('profile_university_en'), $lang),
            'summary'      => array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $summary) ?: []), fn($x) => $x !== '')),
            'focus'        => lines_to_array($focus),
            'funFacts'     => lines_to_array(lang_pair((string)settings('fun_facts_fa'), (string)settings('fun_facts_en'), $lang)),
            'motto'        => lang_pair((string)settings('profile_motto_fa'), (string)settings('profile_motto_en'), $lang),
            'resumeUrl'    => (string)$g('resume_pdf'),
        ];
    }

    public static function socials(): array
    {
        $json = settings('socials_json', '[]');
        $arr = json_decode((string)$json, true);
        return is_array($arr) ? array_values($arr) : [];
    }

    public static function skills(string $lang): array
    {
        $rows = Database::all("SELECT * FROM skills ORDER BY sort_order ASC, id ASC");
        $out = [];
        foreach ($rows as $r) {
            $items = json_decode((string)$r['items_json'], true);
            $out[] = [
                'category' => lang_pair((string)$r['category_fa'], (string)$r['category_en'], $lang),
                'items'    => is_array($items) ? $items : [],
            ];
        }
        return $out;
    }

    public static function experience(string $lang): array
    {
        $rows = Database::all("SELECT * FROM experience ORDER BY sort_order ASC, id ASC");
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'kind'    => (string)$r['kind'],
                'title'   => lang_pair((string)$r['title_fa'], (string)$r['title_en'], $lang),
                'org'     => lang_pair((string)$r['org_fa'], (string)$r['org_en'], $lang),
                'period'  => lang_pair((string)$r['period_fa'], (string)$r['period_en'], $lang),
                'description' => lang_pair((string)$r['description_fa'], (string)$r['description_en'], $lang),
            ];
        }
        return $out;
    }

    public static function projects(string $lang, bool $publishedOnly = true): array
    {
        $sql = "SELECT * FROM projects" . ($publishedOnly ? " WHERE status = 1" : "") . " ORDER BY sort_order ASC, id ASC";
        $rows = Database::all($sql);
        $out = [];
        foreach ($rows as $r) {
            $tags   = json_decode((string)$r['tags_json'], true);
            $images = json_decode((string)$r['images_json'], true);
            $out[] = [
                'id'          => (int)$r['id'],
                'slug'        => (string)$r['slug'],
                'title'       => lang_pair((string)$r['title_fa'], (string)$r['title_en'], $lang),
                'summary'     => lang_pair((string)$r['summary_fa'], (string)$r['summary_en'], $lang),
                'description' => lang_pair((string)$r['description_fa'], (string)$r['description_en'], $lang),
                'tags'        => is_array($tags) ? $tags : [],
                'cover'       => (string)$r['cover'],
                'images'      => is_array($images) ? $images : [],
                'liveUrl'     => (string)$r['live_url'],
                'repoUrl'     => (string)$r['repo_url'],
                'year'        => (string)$r['year'],
                'featured'    => (int)$r['featured'] === 1,
            ];
        }
        return $out;
    }

    public static function posts(string $lang, bool $publishedOnly = true): array
    {
        $sql = "SELECT * FROM posts" . ($publishedOnly ? " WHERE status = 1" : "") . " ORDER BY published_at DESC, id DESC";
        $rows = Database::all($sql);
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'      => (int)$r['id'],
                'slug'    => (string)$r['slug'],
                'title'   => lang_pair((string)$r['title_fa'], (string)$r['title_en'], $lang),
                'excerpt' => lang_pair((string)$r['excerpt_fa'], (string)$r['excerpt_en'], $lang),
                'body'    => lang_pair((string)$r['body_fa'], (string)$r['body_en'], $lang),
                'cover'   => (string)$r['cover'],
                'date'    => (string)($r['published_at'] ?? ''),
            ];
        }
        return $out;
    }

    public static function photos(string $lang): array
    {
        $rows = Database::all("SELECT * FROM photos ORDER BY sort_order ASC, id ASC");
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'    => (int)$r['id'],
                'title' => lang_pair((string)$r['title_fa'], (string)$r['title_en'], $lang),
                'image' => (string)$r['image'],
            ];
        }
        return $out;
    }

    public static function tracks(string $lang): array
    {
        $rows = Database::all("SELECT * FROM tracks ORDER BY sort_order ASC, id ASC");
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'     => (int)$r['id'],
                'title'  => lang_pair((string)$r['title_fa'], (string)$r['title_en'], $lang),
                'artist' => (string)$r['artist'],
                'cover'  => (string)$r['cover'],
                'url'    => (string)$r['url'],
            ];
        }
        return $out;
    }

    /** Admin-managed folders & notes shown in Finder → Documents. */
    public static function deskFiles(string $lang): array
    {
        try {
            $rows = Database::all("SELECT * FROM desk_files ORDER BY sort_order ASC, id ASC");
        } catch (Throwable $e) {
            return [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'id'       => (int)$r['id'],
                'parent'   => $r['parent_id'] !== null ? (int)$r['parent_id'] : null,
                'kind'     => $r['kind'] === 'folder' ? 'folder' : 'note',
                'title'    => lang_pair((string)$r['title_fa'], (string)$r['title_en'], $lang),
                'body'     => lang_pair((string)($r['body_fa'] ?? ''), (string)($r['body_en'] ?? ''), $lang),
            ];
        }
        return $out;
    }

    /** Desktop widget texts (fully editable from the admin panel). */
    public static function hero(string $lang): array
    {
        $lines = fn(string $k, string $d) => lines_to_array(lang_pair((string)settings($k . '_fa', ''), (string)settings($k . '_en', ''), $lang) ?: $d);
        $pair = fn(string $k, string $d) => lang_pair((string)settings($k . '_fa', ''), (string)settings($k . '_en', ''), $lang) ?: $d;
        return [
            'title'   => $pair('hero_title', ''),
            'text'    => $pair('hero_text', ''),
            'name'    => $pair('hero_name', ''),
            'welcome' => $pair('hero_welcome', ''),
            'skills'  => $lines('hero_skills', ''),
        ];
    }

    /** JSON-decoded layout settings with safe fallbacks. */
    public static function layout(string $key, array $fallback): array
    {
        $raw = settings($key, '');
        if ($raw === null || $raw === '') {
            return $fallback;
        }
        $arr = json_decode((string)$raw, true);
        return is_array($arr) ? array_values(array_map('strval', $arr)) : $fallback;
    }

    /** Everything the desktop front-end needs, embedded once in index.php. */
    public static function siteData(string $lang): array
    {
        return [
            'lang'           => $lang,
            'dir'            => lang_dir($lang),
            'settings'       => self::settings(),
            'profile'        => self::profile($lang),
            'socials'        => self::socials(),
            'skills'         => self::skills($lang),
            'experience'     => self::experience($lang),
            'projects'       => self::projects($lang),
            'posts'          => self::posts($lang),
            'photos'         => self::photos($lang),
            'tracks'         => self::tracks($lang),
            'wallpapers'     => self::wallpapers(),
            'hero'           => self::hero($lang),
            'files'          => self::deskFiles($lang),
            'dockLayout'     => self::layout('layout_dock', Schema::DEFAULT_DOCK),
            'mobileHome'     => self::layout('layout_mobile_home', Schema::DEFAULT_MOBILE_HOME),
            'mobileHome2'    => self::layout('layout_mobile_home2', Schema::DEFAULT_MOBILE_HOME2),
            'mobileDock'     => self::layout('layout_mobile_dock', Schema::DEFAULT_MOBILE_DOCK),
            'desktopIcons'   => self::layout('layout_desktop_icons', Schema::DEFAULT_DESKTOP_ICONS),
            'widgets'        => Schema::normalizeWidgets(settings('layout_widgets', null)),
            'widgetsPos'     => Schema::widgetsPos(),
            'customIcons'    => Icons::siteMap(),
            'defaultIcons'   => Icons::defaultMap(),
        ];
    }
}
