<?php
/**
 * Schema builder + seed data (filled from the owner's résumé).
 * Creates the same logical schema on MySQL (production) and SQLite (local dev).
 */
declare(strict_types=1);

final class Schema
{
    private const TABLES_MYSQL = [
        'settings' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `skey`   VARCHAR(190) NOT NULL PRIMARY KEY,
            `svalue` MEDIUMTEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'admin_users' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(64) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `created_at` DATETIME NOT NULL,
            `last_login_at` DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'projects' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `slug` VARCHAR(190) NOT NULL UNIQUE,
            `title_fa` VARCHAR(190) NOT NULL,
            `title_en` VARCHAR(190) NOT NULL,
            `summary_fa` VARCHAR(500) NULL,
            `summary_en` VARCHAR(500) NULL,
            `description_fa` MEDIUMTEXT NULL,
            `description_en` MEDIUMTEXT NULL,
            `tags_json` VARCHAR(500) NOT NULL DEFAULT '[]',
            `cover` VARCHAR(255) NULL,
            `images_json` MEDIUMTEXT NULL,
            `live_url` VARCHAR(255) NULL,
            `repo_url` VARCHAR(255) NULL,
            `year` VARCHAR(10) NULL,
            `featured` TINYINT(1) NOT NULL DEFAULT 0,
            `sort_order` INT NOT NULL DEFAULT 0,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'skills' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `category_fa` VARCHAR(120) NOT NULL,
            `category_en` VARCHAR(120) NOT NULL,
            `items_json` MEDIUMTEXT NULL,
            `sort_order` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'experience' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `kind` VARCHAR(20) NOT NULL DEFAULT 'work',
            `title_fa` VARCHAR(190) NOT NULL,
            `title_en` VARCHAR(190) NOT NULL,
            `org_fa` VARCHAR(190) NULL,
            `org_en` VARCHAR(190) NULL,
            `period_fa` VARCHAR(120) NULL,
            `period_en` VARCHAR(120) NULL,
            `description_fa` TEXT NULL,
            `description_en` TEXT NULL,
            `sort_order` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'posts' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `slug` VARCHAR(190) NOT NULL UNIQUE,
            `title_fa` VARCHAR(190) NOT NULL,
            `title_en` VARCHAR(190) NOT NULL,
            `excerpt_fa` VARCHAR(500) NULL,
            `excerpt_en` VARCHAR(500) NULL,
            `body_fa` LONGTEXT NULL,
            `body_en` LONGTEXT NULL,
            `cover` VARCHAR(255) NULL,
            `status` TINYINT(1) NOT NULL DEFAULT 1,
            `published_at` DATETIME NULL,
            `created_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'photos' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `title_fa` VARCHAR(190) NULL,
            `title_en` VARCHAR(190) NULL,
            `image` VARCHAR(255) NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'tracks' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `title_fa` VARCHAR(190) NOT NULL,
            `title_en` VARCHAR(190) NOT NULL,
            `artist` VARCHAR(190) NULL,
            `cover` VARCHAR(255) NULL,
            `url` VARCHAR(500) NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'messages' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(120) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `subject` VARCHAR(190) NULL,
            `body` TEXT NOT NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `ip` VARCHAR(45) NULL,
            `created_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'visits' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `day` DATE NOT NULL,
            `hour` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            `kind` VARCHAR(16) NOT NULL DEFAULT 'site',
            `event` VARCHAR(40) NOT NULL,
            `target` VARCHAR(190) NULL,
            `lang` VARCHAR(8) NULL,
            `visitor` CHAR(32) NOT NULL DEFAULT '',
            `referrer` VARCHAR(190) NULL,
            `ua` VARCHAR(190) NULL,
            `created_at` DATETIME NOT NULL,
            INDEX `idx_day` (`day`),
            INDEX `idx_kind_event` (`kind`, `event`),
            INDEX `idx_visitor` (`visitor`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        'desk_files' => "CREATE TABLE IF NOT EXISTS `{table}` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `parent_id` INT UNSIGNED NULL,
            `kind` VARCHAR(10) NOT NULL DEFAULT 'note',
            `title_fa` VARCHAR(190) NOT NULL,
            `title_en` VARCHAR(190) NOT NULL,
            `body_fa` MEDIUMTEXT NULL,
            `body_en` MEDIUMTEXT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL,
            INDEX `idx_parent` (`parent_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    private const TABLES_SQLITE = [
        'settings' => "CREATE TABLE IF NOT EXISTS {table} (
            skey TEXT PRIMARY KEY, svalue TEXT
        )",
        'admin_users' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL,
            last_login_at TEXT
        )",
        'projects' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            title_fa TEXT NOT NULL, title_en TEXT NOT NULL,
            summary_fa TEXT, summary_en TEXT,
            description_fa TEXT, description_en TEXT,
            tags_json TEXT NOT NULL DEFAULT '[]',
            cover TEXT,
            images_json TEXT,
            live_url TEXT, repo_url TEXT,
            year TEXT,
            featured INTEGER NOT NULL DEFAULT 0,
            sort_order INTEGER NOT NULL DEFAULT 0,
            status INTEGER NOT NULL DEFAULT 1,
            created_at TEXT NOT NULL
        )",
        'skills' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            category_fa TEXT NOT NULL, category_en TEXT NOT NULL,
            items_json TEXT NOT NULL DEFAULT '[]',
            sort_order INTEGER NOT NULL DEFAULT 0
        )",
        'experience' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            kind TEXT NOT NULL DEFAULT 'work',
            title_fa TEXT NOT NULL, title_en TEXT NOT NULL,
            org_fa TEXT, org_en TEXT,
            period_fa TEXT, period_en TEXT,
            description_fa TEXT, description_en TEXT,
            sort_order INTEGER NOT NULL DEFAULT 0
        )",
        'posts' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug TEXT NOT NULL UNIQUE,
            title_fa TEXT NOT NULL, title_en TEXT NOT NULL,
            excerpt_fa TEXT, excerpt_en TEXT,
            body_fa TEXT, body_en TEXT,
            cover TEXT,
            status INTEGER NOT NULL DEFAULT 1,
            published_at TEXT,
            created_at TEXT NOT NULL
        )",
        'photos' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_fa TEXT, title_en TEXT,
            image TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )",
        'tracks' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title_fa TEXT NOT NULL, title_en TEXT NOT NULL,
            artist TEXT, cover TEXT, url TEXT NOT NULL,
            sort_order INTEGER NOT NULL DEFAULT 0
        )",
        'messages' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            subject TEXT,
            body TEXT NOT NULL,
            is_read INTEGER NOT NULL DEFAULT 0,
            ip TEXT,
            created_at TEXT NOT NULL
        )",
        'visits' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            day TEXT NOT NULL,
            hour INTEGER NOT NULL DEFAULT 0,
            kind TEXT NOT NULL DEFAULT 'site',
            event TEXT NOT NULL,
            target TEXT,
            lang TEXT,
            visitor TEXT NOT NULL DEFAULT '',
            referrer TEXT,
            ua TEXT,
            created_at TEXT NOT NULL
        )",
        'desk_files' => "CREATE TABLE IF NOT EXISTS {table} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            parent_id INTEGER,
            kind TEXT NOT NULL DEFAULT 'note',
            title_fa TEXT NOT NULL,
            title_en TEXT NOT NULL,
            body_fa TEXT,
            body_en TEXT,
            sort_order INTEGER NOT NULL DEFAULT 0,
            created_at TEXT NOT NULL
        )",
    ];

    /** Current schema version (used by Schema::upgrade for existing installs). */
    public const VERSION = 5;

    /** Default desktop/dock layouts (referenced app ids; "|" = separator). */
    public const DEFAULT_DOCK = ["finder", "safari", "notes", "blog", "music", "photos", "|", "mail", "contact", "settings", "trash"];
    public const DEFAULT_MOBILE_HOME = ["finder", "safari", "notes", "blog", "music", "photos", "terminal", "vscode"];
    public const DEFAULT_MOBILE_HOME2 = ["contact", "resume", "settings", "mail", "github", "telegram"];
    public const DEFAULT_MOBILE_DOCK = ["safari", "notes", "contact", "mail"];
    public const DEFAULT_DESKTOP_ICONS = ["projects", "readme", "resume", "terminal", "vscode", "github", "telegram"];

    /** Widget catalogue: every widget type the front-end can render. */
    public const WIDGET_CATALOG = [
        'hello'    => ['fa' => 'ویجت خوش‌آمدگویی',  'en' => 'Welcome widget'],
        'profile'  => ['fa' => 'ویجت پروفایل',       'en' => 'Profile widget'],
        'clock'    => ['fa' => 'ویجت ساعت و تاریخ',  'en' => 'Clock widget'],
        'projects' => ['fa' => 'ویجت پروژه‌های منتخب', 'en' => 'Featured projects widget'],
        'posts'    => ['fa' => 'ویجت آخرین نوشته‌ها', 'en' => 'Latest posts widget'],
        'skills'   => ['fa' => 'ویجت مهارت‌ها',       'en' => 'Skills widget'],
        'contact'  => ['fa' => 'ویجت ارتباط با من',   'en' => 'Contact widget'],
    ];

    /** Default desktop widget set: ordered cards with adjustable size (sm|md|lg). */
    public const DEFAULT_WIDGETS = [
        ['type' => 'hello',   'size' => 'md'],
        ['type' => 'profile', 'size' => 'md'],
        ['type' => 'clock',   'size' => 'sm'],
    ];
    /** Where the widget zone sits on the desktop. */
    public const DEFAULT_WIDGETS_POS = ['side' => 'end', 'valign' => 'top'];

    /**
     * Normalise a stored layout_widgets value into the structured card form.
     * Accepts the legacy ordered id list (["hello",…]) and the new object list.
     */
    public static function normalizeWidgets($raw): array
    {
        $arr = is_array($raw) ? $raw : json_decode((string)$raw, true);
        if (!is_array($arr)) {
            $arr = self::DEFAULT_WIDGETS;
        }
        $out = [];
        $seen = [];
        foreach ($arr as $k => $v) {
            if (is_string($v)) {
                $v = ['type' => $v, 'size' => 'md'];
            }
            if (!is_array($v)) {
                continue;
            }
            $type = (string)($v['type'] ?? $k);
            if (!isset(self::WIDGET_CATALOG[$type]) || isset($seen[$type])) {
                continue;
            }
            $size = in_array($v['size'] ?? 'md', ['sm', 'md', 'lg'], true) ? $v['size'] : 'md';
            $seen[$type] = true;
            $out[] = ['type' => $type, 'size' => $size];
        }
        return $out;
    }

    /** Normalised widgets position (side: start|end, valign: top|middle|bottom). */
    public static function widgetsPos(): array
    {
        $pos = ['side' => 'end', 'valign' => 'top'];
        $raw = json_decode((string)settings('layout_widgets_pos', ''), true);
        if (is_array($raw)) {
            if (in_array($raw['side'] ?? '', ['start', 'end'], true)) {
                $pos['side'] = $raw['side'];
            }
            if (in_array($raw['valign'] ?? '', ['top', 'middle', 'bottom'], true)) {
                $pos['valign'] = $raw['valign'];
            }
        }
        return $pos;
    }

    public static function migrate(): void
    {
        $tables = Database::isMySQL() ? self::TABLES_MYSQL : self::TABLES_SQLITE;
        foreach ($tables as $name => $ddl) {
            Database::run(str_replace('{table}', $name, $ddl));
        }
        if (!Database::isMySQL()) {
            Database::run("CREATE INDEX IF NOT EXISTS idx_visits_day ON visits(day)");
            Database::run("CREATE INDEX IF NOT EXISTS idx_visits_kind ON visits(kind, event)");
        }
    }

    /**
     * Versioned, idempotent upgrades for sites installed by an older release.
     * Runs once per version bump (guarded by the schema_ver setting); after the
     * first run it is a single primary-key lookup on every request.
     */
    public static function upgrade(): void
    {
        $ver = (int)(settings('schema_ver', '0') ?: '0');
        if ($ver >= self::VERSION) {
            return;
        }
        // v1 → v2: analytics table + English default language (owner request).
        if ($ver < 2) {
            self::migrate();
            self::setSetting('default_lang', 'en');
        }
        // v2 → v3: desk files (folders/notes), hero widgets, editable layouts.
        if ($ver < 3) {
            self::migrate();
            self::seedDesktopSettings();
        }
        // v3 → v4: split the app launchers across dock + desktop grid, and
        // give the mobile home a second page + configurable widget order.
        // Only layouts the owner never customized (still equal to the old
        // defaults) are rewritten; personal edits are left untouched.
        if ($ver < 4) {
            $old = [
                'layout_dock'          => '["finder","safari","notes","blog","music","photos","terminal","vscode","contact","resume","settings","|","mail","github","telegram","|","trash"]',
                'layout_desktop_icons' => '["projects","readme","resume"]',
                'layout_mobile_home'   => '["safari","blog","notes","music","photos","finder","terminal","vscode","resume","settings","github","telegram","mail","contact","trash"]',
            ];
            $new = [
                'layout_dock'          => json_encode(self::DEFAULT_DOCK),
                'layout_desktop_icons' => json_encode(self::DEFAULT_DESKTOP_ICONS),
                'layout_mobile_home'   => json_encode(self::DEFAULT_MOBILE_HOME),
            ];
            foreach ($old as $key => $json) {
                if (settings($key) === null || settings($key) === $json) {
                    self::setSetting($key, $new[$key]);
                }
            }
            foreach (['layout_mobile_home2' => self::DEFAULT_MOBILE_HOME2, 'layout_widgets' => self::DEFAULT_WIDGETS] as $key => $def) {
                if (settings($key) === null) {
                    self::setSetting($key, json_encode($def));
                }
            }
            // Heals installs whose seed never completed (older install.php
            // builds could not load helpers.php → hero/layout rows missing).
            self::seedDesktopSettings();
        }
        // v4 → v5: structured widget cards (add/remove/size/position in the
        // admin panel). The legacy ordered id list is converted in place;
        // personal orders are preserved.
        if ($ver < 5) {
            $legacy = settings('layout_widgets');
            $arr = is_array($legacy) ? $legacy : json_decode((string)$legacy, true);
            $isOldList = is_array($arr) && array_values($arr) === $arr
                && array_reduce($arr, fn($c, $x) => $c && is_string($x), true);
            if ($isOldList || $legacy === null || $arr === null) {
                self::setSetting('layout_widgets', json_encode(self::DEFAULT_WIDGETS, JSON_UNESCAPED_UNICODE));
            }
            if (settings('layout_widgets_pos') === null) {
                self::setSetting('layout_widgets_pos', json_encode(self::DEFAULT_WIDGETS_POS, JSON_UNESCAPED_UNICODE));
            }
        }
        self::setSetting('schema_ver', (string)self::VERSION);
    }

    /** Insert the v3 defaults for any key that does not exist yet. */
    public static function seedDesktopSettings(): void
    {
        $defaults = [
            'hero_title_fa' => 'سلام 👋',
            'hero_title_en' => 'Hi there 👋',
            'hero_text_fa' => 'به دسکتاپ من خوش آمدید! از داک یکی از برنامه‌ها را باز کنید یا دکمه ⌘K/جستجو را امتحان کنید.',
            'hero_text_en' => 'Welcome to my desktop! Open an app from the dock or try search (Ctrl+K).',
            'hero_name_fa' => 'رضا باهنر | Reza Bahonar',
            'hero_name_en' => 'Reza Bahonar | رضا باهنر',
            'hero_welcome_fa' => 'به پورتفولیو من خوش آمدید! اینجا دسکتاپ من است؛ پروژه‌ها، نوشته‌ها و راه‌های ارتباط با من همه همین‌جاست.',
            'hero_welcome_en' => 'Welcome to my portfolio! This is my desktop — projects, blog posts and every way to reach me live here.',
            'hero_skills_fa' => "توسعه وب با Python و Django\nاپلیکیشن موبایل با Flutter\nیادگیری ماشین و بینایی کامپیوتر\nاز ایده تا استقرار روی هاست",
            'hero_skills_en' => "Web development with Python & Django\nMobile apps with Flutter\nMachine learning & computer vision\nFrom idea to deployed product",
            'layout_dock' => json_encode(self::DEFAULT_DOCK),
            'layout_mobile_home' => json_encode(self::DEFAULT_MOBILE_HOME),
            'layout_mobile_home2' => json_encode(self::DEFAULT_MOBILE_HOME2),
            'layout_mobile_dock' => json_encode(self::DEFAULT_MOBILE_DOCK),
            'layout_desktop_icons' => json_encode(self::DEFAULT_DESKTOP_ICONS),
            'layout_widgets' => json_encode(self::DEFAULT_WIDGETS, JSON_UNESCAPED_UNICODE),
            'layout_widgets_pos' => json_encode(self::DEFAULT_WIDGETS_POS, JSON_UNESCAPED_UNICODE),
        ];
        foreach ($defaults as $k => $v) {
            if (settings($k) === null) {
                self::setSetting($k, (string)$v);
            }
        }
    }

    public static function isInstalled(): bool
    {
        try {
            $v = Database::value("SELECT svalue FROM settings WHERE skey = 'installed'");
            return $v === '1';
        } catch (Throwable $e) {
            return false;
        }
    }

    public static function markInstalled(): void
    {
        self::setSetting('installed', '1');
    }

    public static function setSetting(string $key, string $value): void
    {
        if (Database::isMySQL()) {
            Database::run(
                "INSERT INTO settings (skey, svalue) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)",
                [$key, $value]
            );
        } else {
            Database::run(
                "INSERT INTO settings (skey, svalue) VALUES (?, ?)
                 ON CONFLICT(skey) DO UPDATE SET svalue = excluded.svalue",
                [$key, $value]
            );
        }
    }

    /** Fill tables with résumé-based bilingual content (only when empty). */
    public static function seed(): void
    {
        $now = date('Y-m-d H:i:s');
        $m = static fn(string $fa, string $en) => ['fa' => $fa, 'en' => $en];

        if ((int)(Database::value("SELECT COUNT(*) FROM settings") ?? 0) === 0) {
            $settings = [
                'profile_name_fa'      => 'رضا باهنر',
                'profile_name_en'      => 'Reza Bahonar',
                'profile_initials'     => 'RB',
                'profile_role_fa'      => 'توسعه‌دهنده فول‌استک و موبایل',
                'profile_role_en'      => 'Full-stack & Mobile Developer',
                'profile_headline_fa'  => 'توسعه‌دهنده Python، Flutter و Django — از وب و موبایل تا یادگیری ماشین',
                'profile_headline_en'  => 'Python, Flutter & Django developer — from web and mobile to machine learning',
                'profile_location_fa'  => 'ایران',
                'profile_location_en'  => 'Iran',
                'profile_email'        => 'hello@example.com',
                'profile_phone'        => '+98 912 000 0000',
                'profile_website'      => 'https://example.com',
                'profile_avatar'       => 'assets/img/media/avatar.svg',
                'profile_resume_pdf'   => '',
                'profile_availability_fa' => 'آماده همکاری در پروژه‌های فریلنس و همکاری تمام‌وقت',
                'profile_availability_en' => 'Open to freelance projects and full-time roles',
                'profile_education_fa' => 'مهندسی کامپیوتر',
                'profile_education_en' => 'Computer Engineering',
                'profile_university_fa'=> 'دانشگاه جهرم',
                'profile_university_en'=> 'Jahrom University',
                'profile_summary_fa'   => "توسعه‌دهنده‌ای با تمرکز بر Python و Dart؛ بیشترِ کارهایم را با Django، Flask و Flutter انجام می‌دهم و برای سمت فرانت‌اند از React استفاده می‌کنم.\n\nدر کنار وب و موبایل، با PyTorch و OpenCV پروژه‌های یادگیری ماشین و بینایی کامپیوتر ساخته‌ام — از موتورهای جست‌وجوی آفلاین تصاویر و صوت‌ها تا تشخیص و موقعیت‌یابی تومور مغزی از عکس‌های پزشکی. به سوالات سطح پایین هم علاقه‌مندم؛ شبیه‌ساز ماشین، ساخت کامپایلر و کامپایل هسته شخصی‌سازی‌شده لینوکس بخشی از پروژه‌های علمی من هستند.\n\nبرای دانشگاه جهرم سامانه ثبت‌نام و فروش ژتون و اپلیکیشن آنالیز و نظرسنجی سلف را طراحی و پیاده‌سازی کرده‌ام و تجربه تبدیل یک ایده واقعی به محصولِ در دست کاربر واقعی را دارم.",
                'profile_summary_en'   => "A developer focused on Python and Dart; I mostly build with Django, Flask and Flutter on the backend side and use React for the frontend.\n\nBesides web and mobile, I have built machine-learning and computer-vision projects with PyTorch and OpenCV — from offline search engines for images and audio to brain tumor detection and localization on medical images. I also enjoy low-level questions: my scientific projects include a machine simulator, building a compiler and compiling a customized Linux kernel.\n\nFor Jahrom University I designed and implemented a meal-ticket registration & sales system and a self-evaluation & survey Android app, so I know what it takes to turn a real idea into a product used by real users.",
                'profile_focus_fa'     => "توسعه وب با Django، Flask و React\nاپلیکیشن‌های موبایل با Flutter\nیادگیری ماشین و بینایی کامپیوتر با PyTorch و OpenCV\nبرنامه‌نویسی سیستمی با C و C++",
                'profile_focus_en'     => "Web development with Django, Flask and React\nMobile apps with Flutter\nMachine learning and computer vision with PyTorch and OpenCV\nSystems programming with C and C++",
                'profile_motto_fa'     => 'از ایده تا اجرا؛ ساختن ابزارهایی که واقعاً کار می‌کنند.',
                'profile_motto_en'     => 'From idea to execution; building tools that actually work.',
                'socials_json'         => json_encode([
                    ['id' => 'github',   'label' => 'GitHub',   'handle' => '@chessmentop-dot', 'href' => 'https://github.com/chessmentop-dot'],
                    ['id' => 'telegram', 'label' => 'Telegram', 'handle' => '@username',        'href' => 'https://t.me/username'],
                    ['id' => 'email',    'label' => 'Email',    'handle' => 'hello@example.com','href' => 'mailto:hello@example.com'],
                ], JSON_UNESCAPED_UNICODE),
                'fun_facts_fa'         => "سه موتور جست‌وجوی آفلاین ساخته‌ام؛ بدون اینترنت هم می‌شود عکس، صوت و متن را جست‌وجو کرد.\nاسمبلی، آپکد و RAM برای من فقط مفاهیم کتابی نیستند؛ شبیه‌ساز ماشینی نوشتم که همه را واقعاً اجرا می‌کند.\nVS Code، Android Studio و ترمینال جای ثابتی در ستاپ روزانه‌ام دارند.\nساعت‌ها را صرف پیدا کردن آخرین باگ بینایی ماشین می‌کنم — و معمولاً می‌برم.",
                'fun_facts_en'         => "I have built three offline search engines; you can search images, audio and text without internet.\nAssembly, opcodes and RAM are not just book concepts to me — I wrote a machine simulator that actually runs them.\nVS Code, Android Studio and the terminal have a permanent place in my daily setup.\nI can spend hours hunting the last computer-vision bug — and I usually win.",
                'default_theme'        => 'dark',
                'default_wallpaper'    => 'sonoma',
                'default_lang'         => 'en',
                'schema_ver'           => (string)Schema::VERSION,
            ];
            foreach ($settings as $k => $v) {
                self::setSetting($k, (string)$v);
            }
            self::seedDesktopSettings();
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM projects") ?? 0) === 0) {
            $projects = [
                [
                    'slug' => 'brain-tumor-detection',
                    'title' => $m('تشخیص و موقعیت‌یابی تومور مغزی از عکس‌های پزشکی', 'Brain Tumor Detection & Localization'),
                    'summary' => $m(
                        'مدل تشخیص و تعیین محل تومور مغزی روی تصاویر پزشکی با PyTorch و YOLO',
                        'Brain tumor detection and localization model on medical images with PyTorch and YOLO'
                    ),
                    'description' => $m(
                        "این پروژه با هدف تشخیص خودکار تومور مغزی و تعیین موقعیت آن روی تصاویر پزشکی (MRI) ساخته شده است.\n\nمدل با PyTorch آموزش دیده و برای مکان‌یابی ناحیه تومور از YOLO استفاده می‌کند؛ پیش‌پردازش تصاویر و نمایش خروجی‌ها با NumPy و OpenCV انجام می‌شود. مدل ناحیه مشکوک را روی تصویر مشخص می‌کند و برای ارزیابی از متریک‌های دقت و بازیابی استفاده شده است.\n\nمهم‌ترین بخش کار، مدیریت عدم‌توازن داده‌ها و افزایش داده (Data Augmentation) بود تا مدل روی نمونه‌های کم‌تعداد هم عملکرد قابل اعتمادی داشته باشد.",
                        "This project aims to automatically detect brain tumors and localize them on medical (MRI) images.\n\nThe model is trained with PyTorch and uses YOLO for tumor localization, while preprocessing and visualization are done with NumPy and OpenCV. The model highlights the suspicious region on the image, and evaluation is based on precision and recall metrics.\n\nThe most challenging part was handling data imbalance and data augmentation so the model stays reliable even on rare samples."
                    ),
                    'tags' => ['PyTorch', 'YOLO', 'NumPy', 'OpenCV'],
                    'cover' => 'assets/img/media/brain-tumor-detection.svg',
                    'images' => ['assets/img/media/brain-tumor-detection.svg', 'assets/img/media/shot-1.svg', 'assets/img/media/shot-4.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 1,
                ],
                [
                    'slug' => 'jahrom-meal-ticket-system',
                    'title' => $m('سامانه ثبت‌نام و فروش ژتون دانشگاه جهرم', 'Jahrom University Meal Ticket System'),
                    'summary' => $m(
                        'سامانه ثبت‌نام و خرید آنلاین ژتون غذا با پنل مدیریت، ساخته‌شده با React و Next.js',
                        'Online meal-ticket registration and sales system with an admin panel, built with React and Next.js'
                    ),
                    'description' => $m(
                        "سامانه ثبت‌نام و فروش ژتون دانشگاه جهرم یک وب‌اپلیکیشن کامل برای ثبت‌نام، خرید و مدیریت ژتون غذاست که با React و Next.js ساخته‌ام.\n\nدانشجو می‌تواند حساب بسازد، وعده‌های غذایی را ببیند، ژتون خریداری کند و تاریخچه سفارش‌هایش را پیگیری کند. در سمت مدیریت، امکان مدیریت وعده‌ها و موجودی و گزارش فروش فراهم است.\n\nتمرکز اصلی روی تجربه کاربری ساده و سرعت بود؛ صفحات با رندر سمت سرور (SSR) سریع بارگذاری می‌شوند و رابط کاربری با React واکنش‌گرا طراحی شده است.",
                        "The Jahrom University meal-ticket system is a complete web app for registering, buying and managing meal tickets, built with React and Next.js.\n\nStudents can create an account, browse meal plans, buy tickets and track their order history. The admin side covers meal and inventory management plus sales reporting.\n\nThe main focus was a simple UX and speed: pages load fast with server-side rendering and the UI is fully responsive thanks to React."
                    ),
                    'tags' => ['React', 'Next.js'],
                    'cover' => 'assets/img/media/jahrom-meal-ticket-system.svg',
                    'images' => ['assets/img/media/jahrom-meal-ticket-system.svg', 'assets/img/media/shot-2.svg', 'assets/img/media/shot-6.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 1,
                ],
                [
                    'slug' => 'jahrom-self-survey-app',
                    'title' => $m('اپلیکیشن آنالیز و نظرسنجی سلف دانشگاه جهرم', 'Jahrom University Self-Survey App'),
                    'summary' => $m(
                        'اپلیکیشن اندروید آنالیز و نظرسنجی سلف با Flutter و بک‌اند Django برای دانشگاه جهرم',
                        'Android self-evaluation & survey app built with Flutter and a Django backend for Jahrom University'
                    ),
                    'description' => $m(
                        "اپلیکیشن اندروید آنالیز و نظرسنجی سلف برای دانشگاه جهرم؛ سمت موبایل با Flutter توسعه داده شده و بک‌اند آن با Django پیاده‌سازی شده است.\n\nدانشجوها در اپ نظرسنجی پر می‌کنند و نتایج به‌صورت تحلیل‌شده و آماری نمایش داده می‌شود. APIهای Django داده‌ها را مدیریت می‌کنند و پنل گزارش‌گیری برای مسئولان دانشگاه پیش‌بینی شده است.\n\nچالش جالب پروژه، طراحی پرسش‌های چندبخشی و نمایش نتایج به شکلی قابل فهم بود که با دسته‌بندی پاسخ‌ها و نمودارهای ساده حل شد.",
                        "A self-evaluation and survey Android app for Jahrom University; the mobile side is developed with Flutter and the backend is implemented with Django.\n\nStudents fill the surveys in the app and the results are presented in a processed, statistical form. Django APIs manage the data and a reporting panel is provided for university staff.\n\nAn interesting challenge was designing multi-section questions and presenting results in an understandable way, solved with answer grouping and simple charts."
                    ),
                    'tags' => ['Flutter', 'Django'],
                    'cover' => 'assets/img/media/jahrom-self-survey-app.svg',
                    'images' => ['assets/img/media/jahrom-self-survey-app.svg', 'assets/img/media/shot-3.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 1,
                ],
                [
                    'slug' => 'offline-image-search',
                    'title' => $m('موتور جست‌وجوی آفلاین تصاویر بر اساس محتوا', 'Offline Content-Based Image Search Engine'),
                    'summary' => $m(
                        'جست‌وجوی تصاویر بر اساس محتوای بصری با PyTorch — کاملاً آفلاین',
                        'Search images by their visual content with PyTorch — fully offline'
                    ),
                    'description' => $m(
                        "موتور جست‌وجوی آفلاین تصاویر بر اساس محتوای بصری؛ با PyTorch ساخته شده و کاملاً بدون نیاز به اینترنت کار می‌کند.\n\nتصاویر به بردارهای ویژگی (Embedding) تبدیل می‌شوند و جست‌وجو با مقایسه بردار تصویر کوئری و بردارهای بانک تصاویر انجام می‌شود؛ نتایج بر اساس شباهت مرتب می‌شوند.\n\nایده اصلی پروژه، حریم خصوصی و استفاده بدون اینترنت بود؛ همه پردازش‌ها روی سیستم محلی انجام می‌شود.",
                        "An offline search engine that finds images by their visual content; built with PyTorch and fully usable without internet.\n\nImages are converted into feature embeddings, and search works by comparing the query image vector against the vectors of the image bank; results are ranked by similarity.\n\nThe core idea was privacy and offline usage — everything runs locally on the machine."
                    ),
                    'tags' => ['PyTorch'],
                    'cover' => 'assets/img/media/offline-image-search.svg',
                    'images' => ['assets/img/media/offline-image-search.svg', 'assets/img/media/shot-1.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 1,
                ],
                [
                    'slug' => 'offline-audio-search',
                    'title' => $m('موتور جست‌وجوی آفلاین فایل‌های صوتی بر اساس متن وویس', 'Offline Audio Search by Voice Text'),
                    'summary' => $m(
                        'جست‌وجوی بین فایل‌های صوتی بر اساس متن درون وویس‌ها با PyTorch',
                        'Search audio files by the text inside voice recordings with PyTorch'
                    ),
                    'description' => $m(
                        "موتور جست‌وجوی آفلاین فایل‌های صوتی بر اساس متن داخل وویس‌ها؛ با PyTorch پیاده‌سازی شده است.\n\nفایل‌های صوتی به متن تبدیل می‌شوند و متن‌ها ایندکس می‌شوند تا جست‌وجوی متنی بین وویس‌ها ممکن شود؛ سپس بازه مربوطه در همان فایل صوتی مشخص می‌شود.\n\nاین ابزار برای پیدا کردن بخش‌های موردنظر بین ساعت‌ها ضبط‌صوت طراحی شده و کاملاً آفلاین کار می‌کند.",
                        "An offline search engine for audio files based on the text inside voice recordings, implemented with PyTorch.\n\nAudio files are transcribed to text and the transcripts are indexed so textual search across recordings becomes possible; the matching time range inside the audio file is then highlighted.\n\nThe tool is designed to find the right moment among hours of recordings and works completely offline."
                    ),
                    'tags' => ['PyTorch'],
                    'cover' => 'assets/img/media/offline-audio-search.svg',
                    'images' => ['assets/img/media/offline-audio-search.svg', 'assets/img/media/shot-5.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'media-classifier',
                    'title' => $m('دسته‌بند عکس و فیلم بر اساس دسته‌های ورودی', 'Image & Video Classifier'),
                    'summary' => $m(
                        'دسته‌بندی خودکار عکس و فیلم بر اساس دسته‌بندی‌های دلخواه با PyTorch',
                        'Automatically classify images and videos into custom categories with PyTorch'
                    ),
                    'description' => $m(
                        "دسته‌بند عکس و فیلم بر اساس دسته‌بندی‌های ورودی کاربر با PyTorch؛ تصاویر و ویدیوها به‌صورت خودکار در دسته‌های تعریف‌شده مرتب می‌شوند.\n\nبرای تصاویر از مدل طبقه‌بندی و برای ویدیوها از فریم‌های کلیدی استفاده می‌شود تا سرعت پردازش بالا بماند.\n\nخروجی، ساختار پوشه‌بندی مرتب یا گزارش CSV است که برای مدیریت آرشیوهای بزرگ رسانه‌ای کاربرد دارد.",
                        "An image and video classifier built with PyTorch that sorts media into user-defined categories automatically.\n\nImages go through a classification model while videos are sampled on key frames to keep processing fast.\n\nThe output is a tidy folder structure or a CSV report, handy for organizing large media archives."
                    ),
                    'tags' => ['PyTorch'],
                    'cover' => 'assets/img/media/media-classifier.svg',
                    'images' => ['assets/img/media/media-classifier.svg', 'assets/img/media/shot-2.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'gps-free-drone-localization',
                    'title' => $m('تشخیص موقعیت پهپاد از تصویر هوایی بدون GPS', 'GPS-Free Drone Localization from Aerial Images'),
                    'summary' => $m(
                        'تعیین موقعیت پهپاد از روی تصویر هوایی بدون استفاده از GPS با OpenCV',
                        'Localize a drone from aerial imagery without GPS using OpenCV'
                    ),
                    'description' => $m(
                        "تشخیص موقعیت پهپاد از طریق تصویر هوایی بدون استفاده از GPS؛ با OpenCV پیاده‌سازی شده است.\n\nبا تطبیق الگو (Template Matching) و استخراج ویژگی‌های تصویر، موقعیت پهپاد نسبت به نقاط شناخته‌شده زمین محاسبه می‌شود.\n\nاین روش برای محیط‌هایی که GPS در آن‌ها قابل اتکا نیست طراحی شده و به‌صورت آزمایشی روی تصاویر هوایی واقعی تست شده است.",
                        "Drone position detection from aerial imagery without using GPS, implemented with OpenCV.\n\nTemplate matching and image feature extraction are used to compute the drone position relative to known ground landmarks.\n\nThe method is designed for environments where GPS is unreliable and was tested experimentally on real aerial images."
                    ),
                    'tags' => ['OpenCV'],
                    'cover' => 'assets/img/media/gps-free-drone-localization.svg',
                    'images' => ['assets/img/media/gps-free-drone-localization.svg', 'assets/img/media/shot-3.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'machine-simulator',
                    'title' => $m('شبیه‌ساز ماشین: از کد اسمبلی تا اجرا روی CPU', 'Machine Simulator: Assembly to CPU Execution'),
                    'summary' => $m(
                        'شبیه‌سازی کامل چرخه اجرای کد: از اسمبلی تا کد ماشین، RAM و اجرا روی CPU با C++',
                        'A full execution-cycle simulator: assembly to machine code, RAM and CPU execution in C++'
                    ),
                    'description' => $m(
                        "شبیه‌ساز ماشین: از لحظه اجرای کد اسمبلی تا پاسخ؛ با C++ نوشته شده است.\n\nکد به اسمبلی تبدیل می‌شود، از روی اسمبلی با آپکدها کد ماشین تولید می‌شود، کد ماشین در RAM نوشته می‌شود و سپس توسط CPU شبیه‌سازی‌شده اجرا می‌شود.\n\nاین پروژه با پروژه ساخت کامپایلر مکمل است و برای درک عمیق‌تر چرخه اجرای برنامه ساخته شد.",
                        "A machine simulator covering the whole path of executing assembly code up to the response; written in C++.\n\nCode is translated to assembly, machine code is generated from opcodes, written into simulated RAM and then executed by a simulated CPU.\n\nThe project complements my compiler project and was built to understand the program execution cycle deeply."
                    ),
                    'tags' => ['C++'],
                    'cover' => 'assets/img/media/machine-simulator.svg',
                    'images' => ['assets/img/media/machine-simulator.svg', 'assets/img/media/shot-4.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'compiler-construction',
                    'title' => $m('ساخت کامپایلر: Lexer، Parser و ماشین مجازی', 'Compiler Construction: Lexer, Parser & VM'),
                    'summary' => $m(
                        'کامپایلر کامل با Lexer، Parser و ماشین مجازی اجراکننده با C++ و Dart',
                        'A full compiler with lexer, parser and an executing virtual machine in C++ and Dart'
                    ),
                    'description' => $m(
                        "ساخت کامپایلر از مرحله تبدیل کد به زبان اسمبلی؛ شامل Lexer، Parser و حتی ماشین مجازی اجراکننده.\n\nتحلیل‌گر لغوی، تحلیل‌گر نحوی و تولید کد در این پروژه پیاده‌سازی شده و خروجی نهایی در ماشین مجازی پروژه اجرا می‌شود.\n\nاین پروژه مکمل شبیه‌ساز ماشین است و کنار هم تصویر کاملی از چرخه کد تا اجرا می‌سازند.",
                        "A compiler built up to the assembly-generation stage, including a lexer, a parser and even a virtual machine that executes the result.\n\nLexical analysis, syntax analysis and code generation are implemented in this project, and the final output runs on the project's own virtual machine.\n\nIt complements my machine simulator; together they paint a complete picture of the journey from code to execution."
                    ),
                    'tags' => ['C++', 'Dart'],
                    'cover' => 'assets/img/media/compiler-construction.svg',
                    'images' => ['assets/img/media/compiler-construction.svg', 'assets/img/media/shot-5.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'custom-linux-kernel',
                    'title' => $m('کامپایل هسته لینوکس شخصی‌سازی‌شده', 'Compiling a Customized Linux Kernel'),
                    'summary' => $m(
                        'پیکربندی و کامپایل هسته شخصی‌سازی‌شده لینوکس با C',
                        'Configuring and compiling a customized Linux kernel with C'
                    ),
                    'description' => $m(
                        "کامپایل کردن هسته لینوکس شخصی‌سازی‌شده؛ انتخاب ماژول‌ها، تنظیمات و ساخت هسته با C.\n\nهسته بر اساس سخت‌افزار هدف و نیازهای پروژه پیکربندی شده و ماژول‌های غیرضروری حذف شده‌اند تا حجم و زمان بوت کاهش یابد.\n\nتجربه این پروژه، درک بهتری از لایه‌های پایین سیستم‌عامل، درایورها و فرایند بوت به من داد.",
                        "Compiling a customized Linux kernel: selecting modules, tuning configuration and building the kernel with C.\n\nThe kernel is configured for the target hardware and project needs; unnecessary modules are removed to reduce size and boot time.\n\nThis project gave me a much better understanding of low-level OS layers, drivers and the boot process."
                    ),
                    'tags' => ['C', 'Linux'],
                    'cover' => 'assets/img/media/custom-linux-kernel.svg',
                    'images' => ['assets/img/media/custom-linux-kernel.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'vajour-puzzle-solver',
                    'title' => $m('حل‌کننده پازل واجور', 'Vajour Puzzle Solver'),
                    'summary' => $m(
                        'اپلیکیشن حل‌کننده پازل واجور با Flutter',
                        'A Vajour puzzle solver app built with Flutter'
                    ),
                    'description' => $m(
                        "حل‌کننده پازل واجور با Flutter؛ اپلیکیشن موبایلی که پازل را حل می‌کند و مراحل رسیدن به جواب را نشان می‌دهد.\n\nالگوریتم جست‌وجو با مرتب‌سازی هوشمند فضای حالت‌ها، سریع به جواب می‌رسد و رابط کاربری با Flutter ساخته شده است.",
                        "A Vajour puzzle solver built with Flutter; a mobile app that solves the puzzle and shows the steps toward the answer.\n\nThe search algorithm reaches the solution quickly by smartly pruning the state space, and the UI is built with Flutter."
                    ),
                    'tags' => ['Flutter'],
                    'cover' => 'assets/img/media/vajour-puzzle-solver.svg',
                    'images' => ['assets/img/media/vajour-puzzle-solver.svg', 'assets/img/media/shot-6.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'nonogram-solver',
                    'title' => $m('حل‌کننده پازل نونوگرام (لوموسیتی)', 'Nonogram (Lumosity) Puzzle Solver'),
                    'summary' => $m(
                        'حل‌کننده پازل نونوگرام با Python — ورودی اعداد جدول، خروجی جدول کامل',
                        'A Python nonogram solver — clues in, solved grid out'
                    ),
                    'description' => $m(
                        "حل‌کننده پازل نونوگرام (لوموسیتی) با Python؛ ورودی، اعداد کنار جدول است و خروجی، جدول کامل حل‌شده.\n\nالگوریتم با ترکیب استنتاج خطی و جست‌وجوی محدودشده، حتی پازل‌های سخت را حل می‌کند و در حالت‌های چندجوابی همه راه‌حل‌ها را پیدا می‌کند.",
                        "A nonogram (Lumosity) puzzle solver in Python; the clues beside the grid go in and the fully solved grid comes out.\n\nThe algorithm combines line-wise deduction with bounded search, solves even hard puzzles, and in multi-solution cases finds every solution."
                    ),
                    'tags' => ['Python'],
                    'cover' => 'assets/img/media/nonogram-solver.svg',
                    'images' => ['assets/img/media/nonogram-solver.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'digikala-negative-review-finder',
                    'title' => $m('یابنده نظرات منفی محصولات دیجیکالا', 'Digikala Negative Review Finder'),
                    'summary' => $m(
                        'ابزاری با Flask برای استخراج و تفکیک نظرات منفی یک محصول در دیجیکالا',
                        'A Flask tool that extracts and separates negative reviews of a Digikala product'
                    ),
                    'description' => $m(
                        "ابزاری برای یافتن نظرات منفی یک محصول در دیجیکالا با Flask؛ نظرات صفحه محصول را جمع می‌کند و منفی‌ها را جدا و خلاصه می‌کند.\n\nپردازش متن نظرات برای تفکیک مثبت/منفی انجام می‌شود و خروجی به شکل فهرستی قابل مرور نمایش داده می‌شود تا تصمیم خرید راحت‌تر شود.",
                        "A Flask tool for finding negative reviews of a Digikala product; it collects the product-page reviews, separates the negative ones and summarizes them.\n\nReview text is processed for positive/negative classification and the output is a browsable list that makes buying decisions easier."
                    ),
                    'tags' => ['Flask', 'Python'],
                    'cover' => 'assets/img/media/digikala-negative-review-finder.svg',
                    'images' => ['assets/img/media/digikala-negative-review-finder.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'time-locked-files',
                    'title' => $m('سیستم قفل‌گذاری زمان‌دار فایل‌ها', 'Time-Locked File System'),
                    'summary' => $m(
                        'قفل‌گذاری زمان‌دار فایل‌ها با Python — تا موعد مقرر بازگشایی ممکن نیست',
                        'Time-locked file protection in Python — files stay locked until the set moment'
                    ),
                    'description' => $m(
                        "سیستم قفل‌گذاری زمان‌دار فایل‌ها با Python؛ فایل‌ها تا رسیدن زمان مشخص‌شده باز نمی‌شوند.\n\nرمزنگاری فایل با کلیدی وابسته به زمان انجام می‌شود و تا پیش از موعد مقرر، بازگشایی ممکن نیست. برای زمان‌بندی از ابزارهای سیستمی استفاده شده است.",
                        "A time-locked file protection system in Python; files cannot be opened until the specified time arrives.\n\nFiles are encrypted with a time-dependent key, so unlocking before the deadline is not possible. System scheduling facilities are used for timing."
                    ),
                    'tags' => ['Python'],
                    'cover' => 'assets/img/media/time-locked-files.svg',
                    'images' => ['assets/img/media/time-locked-files.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'bank-management-pyqt',
                    'title' => $m('نرم‌افزار مدیریت بانک با PyQt', 'Bank Management App with PyQt'),
                    'summary' => $m(
                        'پروژه مدیریت بانک با تاکید بر رابط کاربری در PyQt',
                        'A bank management project with a strong focus on UI in PyQt'
                    ),
                    'description' => $m(
                        "پروژه ساده مدیریت بانک با تاکید بر UI در PyQt؛ شامل حساب‌ها، تراکنش‌ها و گزارش‌های ساده.\n\nتمرکز اصلی پروژه روی طراحی رابط کاربری بود: جدول‌های تمیز، فرم‌های اعتبارسنجی‌شده و جریان‌های کاری روان برای انجام تراکنش‌ها.",
                        "A simple bank management project with a strong UI focus in PyQt; it covers accounts, transactions and simple reports.\n\nThe main focus of the project was UI design: clean tables, validated forms and smooth workflows for performing transactions."
                    ),
                    'tags' => ['PyQt', 'Python'],
                    'cover' => 'assets/img/media/bank-management-pyqt.svg',
                    'images' => ['assets/img/media/bank-management-pyqt.svg', 'assets/img/media/shot-6.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'file-tagging-tools',
                    'title' => $m('ابزار تغییر نام و برچسب‌گذاری فایل‌ها', 'File Renaming & Tagging Tools'),
                    'summary' => $m(
                        'ابزارهای تغییر نام و سهل‌الوصول برای برچسب‌زنی به فایل‌ها با PyQt',
                        'Renaming and accessibility tools for tagging files, built with PyQt'
                    ),
                    'description' => $m(
                        "ابزار تغییر نام و ابزارهای سهل‌الوصول برای برچسب‌زنی به فایل‌ها با PyQt؛ تغییر نام گروهی با الگو و افزودن برچسب به فایل‌ها.\n\nرابط کاربری برای دسترسی راحت طراحی شده و پیش‌نمایش تغییرات قبل از اعمال نشان داده می‌شود.",
                        "A PyQt tool for renaming files and making them easier to access through tagging; it does pattern-based bulk renaming and adds labels to files.\n\nThe UI is designed for easy access and shows a preview of changes before applying them."
                    ),
                    'tags' => ['PyQt', 'Python'],
                    'cover' => 'assets/img/media/file-tagging-tools.svg',
                    'images' => ['assets/img/media/file-tagging-tools.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'jalali-timeline-shortcuts',
                    'title' => $m('شورتکات‌های خط زمان تقویم شمسی', 'Jalali Timeline Shortcuts'),
                    'summary' => $m(
                        'ایجاد شورتکات بر اساس تایم‌لاین شمسی برای دسترسی راحت با Python',
                        'Jalali-timeline based shortcuts for easy access, built with Python'
                    ),
                    'description' => $m(
                        "ایجاد شورتکات بر اساس تایم‌لاین شمسی و دسترسی راحت با Python؛ بر اساس تقویم هجری شمسی، میان‌برهایی برای فایل‌ها و رویدادها می‌سازد.\n\nتاریخ‌ها به‌صورت شمسی مدیریت می‌شوند و برای هر بازه زمانی دسترسی سریع فراهم است.",
                        "Creating shortcuts based on the Jalali (Solar Hijri) timeline for easy access, built with Python; it generates shortcuts for files and events according to the Solar Hijri calendar.\n\nDates are managed in the Jalali calendar and every time range gets fast, convenient access."
                    ),
                    'tags' => ['Python'],
                    'cover' => 'assets/img/media/jalali-timeline-shortcuts.svg',
                    'images' => ['assets/img/media/jalali-timeline-shortcuts.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'compression-structure-simulator',
                    'title' => $m('شبیه‌ساز ساختار فایل در فشرده‌سازی‌های سنگین', 'File Structure Simulator under Heavy Compression'),
                    'summary' => $m(
                        'شبیه‌سازی رفتار ساختار فایل‌ها در فشرده‌سازی‌های سنگین و پرتعداد با Python',
                        'Simulating file-structure behavior under heavy, frequent compression with Python'
                    ),
                    'description' => $m(
                        "شبیه‌ساز ساختار فایل در فشرده‌سازی‌های سنگین و پرتعداد با Python؛ رفتار ساختار فایل‌ها را در فشرده‌سازی‌های حجیم شبیه‌سازی و تحلیل می‌کند.\n\nخروجی پروژه، گزارشی از رفتار ساختارها است که برای انتخاب روش مناسب فشرده‌سازی کمک‌کننده است.",
                        "A simulator for file structures under heavy and frequent compression, built with Python; it models and analyzes how file structures behave in large-scale compression runs.\n\nThe output is a behavior report that helps choose the right compression approach."
                    ),
                    'tags' => ['Python'],
                    'cover' => 'assets/img/media/compression-structure-simulator.svg',
                    'images' => ['assets/img/media/compression-structure-simulator.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
                [
                    'slug' => 'upload-monitoring',
                    'title' => $m('مانیتورینگ صفحه آپلود و گزارش خطا', 'Upload Page Monitoring & Error Reporting'),
                    'summary' => $m(
                        'رصد صفحه آپلود و گزارش خطاها با پردازش تصویر (OpenCV)',
                        'Monitoring an upload page and reporting errors with computer vision (OpenCV)'
                    ),
                    'description' => $m(
                        "مانیتورینگ صفحه آپلود و گزارش خطا با OpenCV؛ تغییرات صفحه آپلود به‌صورت لحظه‌ای رصد می‌شوند و خطاها گزارش می‌شوند.\n\nبا پردازش تصویر، وضعیت صفحه تشخیص داده می‌شود و در صورت بروز خطا گزارش مناسب ثبت می‌گردد.",
                        "Upload page monitoring and error reporting with OpenCV; changes on the upload page are watched in real time and errors get reported.\n\nComputer vision detects the page state, and whenever an error appears the appropriate report is recorded."
                    ),
                    'tags' => ['OpenCV', 'Python'],
                    'cover' => 'assets/img/media/upload-monitoring.svg',
                    'images' => ['assets/img/media/upload-monitoring.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '', 'featured' => 0,
                ],
            ];
            $i = 0;
            foreach ($projects as $p) {
                Database::run(
                    "INSERT INTO projects (slug, title_fa, title_en, summary_fa, summary_en, description_fa, description_en,
                        tags_json, cover, images_json, live_url, repo_url, year, featured, sort_order, status, created_at)
                     VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,1,?)",
                    [
                        $p['slug'], $p['title']['fa'], $p['title']['en'], $p['summary']['fa'], $p['summary']['en'],
                        $p['description']['fa'], $p['description']['en'],
                        json_encode($p['tags'], JSON_UNESCAPED_UNICODE), $p['cover'],
                        json_encode($p['images'], JSON_UNESCAPED_UNICODE),
                        $p['live'], $p['repo'], $p['year'], $p['featured'], $i++, $now,
                    ]
                );
            }
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM skills") ?? 0) === 0) {
            $skills = [
                ['زبان‌های برنامه‌نویسی', 'Programming Languages',
                    ['Python 9/10', 'Dart 8/10', 'C# 6/10', 'JavaScript 6/10', 'C++ 5/10', 'C 4/10', 'Java 3/10', 'VHDL 3/10', 'Kotlin 2/10', 'Pascal 1/10']],
                ['فریم‌ورک‌ها و کتابخانه‌ها', 'Frameworks & Libraries',
                    ['Flutter 7/10', 'Django 6/10', 'React 3/10', 'ASP.NET Core 3/10', 'Flask 2/10']],
                ['یادگیری ماشین و بینایی ماشین', 'Machine Learning & Vision',
                    ['PyTorch', 'YOLO', 'OpenCV', 'NumPy']],
                ['ابزارها', 'Tools',
                    ['VS Code 8/10', 'Android Studio 6/10', 'Git 6/10', 'Microsoft ISA Server 4/10', 'Proteus 3/10', 'CodeVisionAVR 3/10']],
            ];
            $i = 0;
            foreach ($skills as $s) {
                Database::run(
                    "INSERT INTO skills (category_fa, category_en, items_json, sort_order) VALUES (?,?,?,?)",
                    [$s[0], $s[1], json_encode($s[2], JSON_UNESCAPED_UNICODE), $i++]
                );
            }
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM experience") ?? 0) === 0) {
            $exp = [
                ['education', 'مهندسی کامپیوتر', 'Computer Engineering', 'دانشگاه جهرم', 'Jahrom University', '', '',
                 'ساخت سامانه ثبت‌نام و فروش ژتون و اپلیکیشن آنالیز و نظرسنجی سلف برای دانشگاه جهرم؛ به‌همراه پروژه‌های علمی در حوزه یادگیری ماشین و سیستم‌ها.',
                 'Built the university meal-ticket system and the self-survey app for Jahrom University, along with scientific projects in machine learning and systems.'],
            ];
            $i = 0;
            foreach ($exp as $e) {
                Database::run(
                    "INSERT INTO experience (kind, title_fa, title_en, org_fa, org_en, period_fa, period_en, description_fa, description_en, sort_order)
                     VALUES (?,?,?,?,?,?,?,?,?,?)",
                    [$e[0], $e[1], $e[2], $e[3], $e[4], $e[5], $e[6], $e[7], $e[8], $i++]
                );
            }
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM posts") ?? 0) === 0) {
            $posts = [
                [
                    'slug' => 'machine-simulator-compiler',
                    'title' => $m('شبیه‌ساز ماشین و کامپایلر: سفر یک کد از اسمبلی تا CPU', 'Machine Simulator & Compiler: a code’s journey from assembly to the CPU'),
                    'excerpt' => $m(
                        'از تبدیل کد به اسمبلی، تولید کد ماشین از آپکدها، نوشتن در RAM و اجرا روی CPU؛ تجربه‌ام از ساخت شبیه‌ساز ماشین و کامپایلر مکمل آن.',
                        'From translating code to assembly, generating machine code from opcodes, writing it to RAM and executing it on the CPU; my experience building a machine simulator and its companion compiler.'
                    ),
                    'body_fa' => "## چرا شبیه‌ساز ماشین؟\n\nهمیشه دوست داشتم بدانم وقتی دکمه اجرا را می‌زنیم دقیقاً چه اتفاقی می‌افتد؛ اسمبلی چطور به کد ماشین تبدیل می‌شود، آن کد کجا می‌رود و CPU چطور آن را اجرا می‌کند. بهترین راه فهمیدنش، ساختن بود: یک شبیه‌ساز ماشین با C++.\n\n## چرخه اجرا در شبیه‌ساز\n\nکد ورودی ابتدا به **اسمبلی** تبدیل می‌شود. سپس از روی اسمبلی با **آپکدها** کد ماشین تولید می‌شود؛ هر دستور یک آپکد مشخص دارد. کد ماشین تولیدشده در **RAM** شبیه‌سازی‌شده نوشته می‌شود و در نهایت **CPU** شبیه‌سازی‌شده دستوربه‌دستور اجرا می‌کند تا پاسخ نهایی آماده شود.\n\n## کامپایلر مکمل شبیه‌ساز\n\nدر پروژه موازی، یک **کامپایلر** هم ساختم که خودش مراحل Lexer و Parser را انجام می‌دهد و تا تولید خروجی قابل اجرا جلو می‌رود؛ حتی یک **ماشین مجازی اجراکننده** هم برایش نوشتم. این دو پروژه مکمل هم‌اند: یکی از پایین‌ترین سطح (کد ماشین و CPU) نگاه می‌کند و دیگری از سطح زبان.\n\n## چه چیزی یاد گرفتم؟\n\n- اعداد، حافظه و آدرس‌ها دیگر مفاهیم انتزاعی نیستند؛ در شبیه‌ساز همه را دستی مدیریت می‌کنید\n- دیباگ کردن در سطح آپکد، صبر می‌خواهد ولی درک عمیقی می‌دهد\n- طراحی یک ماشین مجازی ساده، درک خوبی از معماری کامپیوتر می‌دهد\n\n## جمع‌بندی\n\nاگر می‌خواهید واقعاً بفهمید برنامه‌ها چطور اجرا می‌شوند، بهترین راه ساختن یک شبیه‌ساز یا کامپایلر کوچک است؛ حتی نسخه خیلی ساده‌اش درک شما را از همه ابزارهایی که هر روز استفاده می‌کنید عوض می‌کند.",
                    'body_en' => "## Why a machine simulator?\n\nI always wanted to know what really happens when you press run: how assembly becomes machine code, where that code goes and how the CPU executes it. The best way to understand it was to build it — a machine simulator in C++.\n\n## The execution cycle in the simulator\n\nThe input code is first translated to **assembly**. Machine code is then generated from the assembly using **opcodes**; each instruction maps to a specific opcode. The generated machine code is written into a simulated **RAM**, and finally a simulated **CPU** executes it instruction by instruction until the response is produced.\n\n## The companion compiler\n\nIn a parallel project I built a **compiler** that performs its own Lexer and Parser stages and goes all the way to executable output, including a small **executing virtual machine**. The two projects complement each other: one looks from the lowest level (machine code and CPU), the other from the level of the language.\n\n## What I learned\n\n- Numbers, memory and addresses stop being abstract concepts; you manage them by hand\n- Debugging at the opcode level is slow but deeply educational\n- Designing a simple VM teaches you a lot about computer architecture\n\n## Wrap up\n\nIf you truly want to understand how programs run, build a small simulator or compiler — even a very simple one changes how you see every tool you use daily.",
                    'cover' => 'assets/img/media/post-machine-simulator-compiler.svg', 'published_at' => '2025-10-05 10:00:00',
                ],
                [
                    'slug' => 'offline-ml-search',
                    'title' => $m('جست‌وجوی آفلاین با یادگیری ماشین: تصویر، صوت و دسته‌بندی', 'Offline ML Search: images, audio and classification'),
                    'excerpt' => $m(
                        'سه پروژه با PyTorch: موتور جست‌وجوی تصاویر بر اساس محتوا، جست‌وجوی فایل‌های صوتی بر اساس متن وویس و دسته‌بند عکس و فیلم.',
                        'Three projects with PyTorch: a content-based image search engine, audio search by voice text, and an image & video classifier.'
                    ),
                    'body_fa' => "## چرا آفلاین؟\n\nبیشتر ابزارهای جست‌وجو به اینترنت وابسته‌اند؛ نه‌اینکه جست‌وجوهای ما را روی سرورهای دیگران بفرستند. ایده اصلی این سه پروژه ساده بود: جست‌وجو باید بدون اینترنت و کامل روی سیستم خود کاربر انجام شود.\n\n## جست‌وجوی تصویر بر اساس محتوا\n\nدر پروژه اول، تصاویر به **بردارهای ویژگی (Embedding)** تبدیل می‌شوند و جست‌وجو با مقایسه بردار تصویر کوئری و بردارهای بانک تصاویر انجام می‌شود. نتیجه بر اساس شباهت مرتب می‌شود و کل پردازش با **PyTorch** روی سیستم محلی انجام می‌شود.\n\n## جست‌وجوی صوت بر اساس متن وویس\n\nپروژه دوم همین ایده را برای صوت اجرا می‌کند: فایل‌های صوتی به متن تبدیل می‌شوند، متن‌ها ایندکس می‌شوند و بعد می‌توان بین ساعت‌ها ضبط‌صوت، بر اساس متن داخل وویس‌ها جست‌وجو کرد و دقیقاً به همان بازه از فایل رسید.\n\n## دسته‌بندی عکس و فیلم\n\nپروژه سوم، دسته‌بند عکس و فیلم است: با دسته‌های ورودی کاربر، رسانه‌ها به‌صورت خودکار مرتب می‌شوند. برای ویدیوها از فریم‌های کلیدی استفاده کردم تا پردازش سریع بماند.\n\n## جمع‌بندی\n\nجست‌وجوی معنایی و مدل‌های یادگیری ماشین مالِ ابر نیستند؛ با چند ابزار درست و کمی صبر، همه این‌ها روی سیستم خودمان هم کار می‌کند — سریع‌تر، خصوصی‌تر و بدون هزینه اینترنت.",
                    'body_en' => "## Why offline?\n\nMost search tools depend on the internet — and on sending what you search to someone else's servers. The core idea of these three projects was simple: search should run fully offline, on the user's own machine.\n\n## Content-based image search\n\nIn the first project, images are converted into **feature embeddings** and search works by comparing the query image vector against the vectors of the image bank. Results are ranked by similarity and everything runs locally with **PyTorch**.\n\n## Audio search by voice text\n\nThe second project applies the same idea to audio: recordings are transcribed to text, the transcripts are indexed, and then you can search across hours of recordings by the text inside the voice and jump exactly to that range of the file.\n\n## Image & video classification\n\nThe third project is an image and video classifier: media is sorted automatically into user-defined categories. For videos I sample key frames so processing stays fast.\n\n## Wrap up\n\nSemantic search and ML models are not cloud-only; with the right tools and some patience, all of this runs on our own machines — faster, more private and with zero internet cost.",
                    'cover' => 'assets/img/media/post-offline-ml-search.svg', 'published_at' => '2025-11-20 09:30:00',
                ],
            ];
            foreach ($posts as $p) {
                Database::run(
                    "INSERT INTO posts (slug, title_fa, title_en, excerpt_fa, excerpt_en, body_fa, body_en, cover, status, published_at, created_at)
                     VALUES (?,?,?,?,?,?,?,?,1,?,?)",
                    [$p['slug'], $p['title']['fa'], $p['title']['en'], $p['excerpt']['fa'], $p['excerpt']['en'],
                     $p['body_fa'], $p['body_en'], $p['cover'], $p['published_at'], $now]
                );
            }
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM photos") ?? 0) === 0) {
            $photos = [
                ['داشبورد سامانه ژتون دانشگاه جهرم', 'Jahrom meal-ticket dashboard', 'assets/img/media/shot-1.svg'],
                ['اپلیکیشن نظرسنجی سلف', 'Self-survey mobile app', 'assets/img/media/shot-2.svg'],
                ['خروجی مدل تشخیص تومور مغزی', 'Brain tumor model output', 'assets/img/media/shot-3.svg'],
                ['نمونه جست‌وجوی تصویر آفلاین', 'Offline image search sample', 'assets/img/media/shot-4.svg'],
                ['ترمینال و ابزارهای توسعه', 'Terminal and dev tools', 'assets/img/media/shot-5.svg'],
                ['پنل مدیریت پروژه‌ها', 'Projects admin panel', 'assets/img/media/shot-6.svg'],
            ];
            $i = 0;
            foreach ($photos as $ph) {
                Database::run(
                    "INSERT INTO photos (title_fa, title_en, image, sort_order, created_at) VALUES (?,?,?,?,?)",
                    [$ph[0], $ph[1], $ph[2], $i++, $now]
                );
            }
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM tracks") ?? 0) === 0) {
            $tracks = [
                ['آهنگ نمونه یک', 'Sample Song One', 'SoundHelix', 'assets/img/media/music-1.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3'],
                ['آهنگ نمونه دو', 'Sample Song Two', 'SoundHelix', 'assets/img/media/music-2.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3'],
                ['آهنگ نمونه سه', 'Sample Song Three', 'SoundHelix', 'assets/img/media/music-3.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3'],
            ];
            $i = 0;
            foreach ($tracks as $t) {
                Database::run(
                    "INSERT INTO tracks (title_fa, title_en, artist, cover, url, sort_order) VALUES (?,?,?,?,?,?)",
                    [$t[0], $t[1], $t[2], $t[3], $t[4], $i++]
                );
            }
        }
    }
}
