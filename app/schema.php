<?php
/**
 * Schema builder + sample seed data.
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
            `items_json` MEDIUMTEXT NOT NULL DEFAULT '[]',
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
    ];

    public static function migrate(): void
    {
        $tables = Database::isMySQL() ? self::TABLES_MYSQL : self::TABLES_SQLITE;
        foreach ($tables as $name => $ddl) {
            Database::run(str_replace('{table}', $name, $ddl));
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

    /** Fill tables with professional bilingual sample content (only when empty). */
    public static function seed(): void
    {
        $now = date('Y-m-d H:i:s');
        $m = static fn(string $fa, string $en) => ['fa' => $fa, 'en' => $en];

        if ((int)(Database::value("SELECT COUNT(*) FROM settings") ?? 0) === 0) {
            $settings = [
                'profile_name_fa'      => 'علی رضایی',
                'profile_name_en'      => 'Ali Rezaei',
                'profile_initials'     => 'AR',
                'profile_role_fa'      => 'توسعه‌دهنده فول‌استک',
                'profile_role_en'      => 'Full-stack Developer',
                'profile_headline_fa'  => 'توسعه‌دهنده فول‌استک | ساختن محصولات وب مدرن',
                'profile_headline_en'  => 'Full-stack Developer | Building modern web products',
                'profile_location_fa'  => 'تهران، ایران',
                'profile_location_en'  => 'Tehran, Iran',
                'profile_email'        => 'hello@example.com',
                'profile_phone'        => '+98 912 000 0000',
                'profile_website'      => 'https://example.com',
                'profile_avatar'       => 'assets/img/media/avatar.svg',
                'profile_resume_pdf'   => '',
                'profile_availability_fa' => 'آماده همکاری در پروژه‌های فریلنس و همکاری تمام‌وقت',
                'profile_availability_en' => 'Open to freelance projects and full-time roles',
                'profile_education_fa' => 'کارشناسی مهندسی کامپیوتر',
                'profile_education_en' => 'B.Sc. in Computer Engineering',
                'profile_university_fa'=> 'دانشگاه تهران',
                'profile_university_en'=> 'University of Tehran',
                'profile_summary_fa'   => "توسعه‌دهنده فول‌استک هستم و تمرکزم روی ساختن محصولات وب کاربردی، سریع و مقیاس‌پذیر است.\n\nبیشتر با PHP، لاراول و جاوااسکریپت کار می‌کنم و از تبدیل یک ایده به محصول واقعی — از طراحی دیتابیس تا رابط کاربری — لذت می‌برم. برایم مهم است که کد تمیز باشد، تجربه کاربر روان باشد و محصول واقعاً مسئله‌ای را حل کند.\n\nدر پروژه‌هایم معمولاً هم نقش توسعه‌دهنده و هم طراح محصول را بر عهده دارم و عاشق جزئیاتی هستم که یک ابزار معمولی را به یک تجربه لذت‌بخش تبدیل می‌کند.",
                'profile_summary_en'   => "I'm a full-stack developer focused on building practical, fast and scalable web products.\n\nI mostly work with PHP, Laravel and JavaScript, and I enjoy turning an idea into a real product — from database design all the way to the user interface. Clean code, smooth UX and solving real problems matter to me.\n\nIn my projects I usually wear both the developer and the product-designer hats, and I love the tiny details that turn an ordinary tool into a delightful experience.",
                'profile_focus_fa'     => "وب‌اپلیکیشن‌های فول‌استک و محصولات SaaS\nفروشگاه‌های اینترنتی و سیستم‌های رزرو\nAPIهای تمیز و معماری قابل توسعه\nتجربه‌های کاربری فارسی درست‌وحسابی",
                'profile_focus_en'     => "Full-stack web apps and SaaS products\nE-commerce and booking systems\nClean APIs and scalable architecture\nProper Persian-first user experiences",
                'profile_motto_fa'     => 'همیشه در حال یادگیری، ساختن و تبدیل ایده به محصول.',
                'profile_motto_en'     => 'Always learning, building, and turning ideas into products.',
                'socials_json'         => json_encode([
                    ['id' => 'github',   'label' => 'GitHub',   'handle' => '@chessmentop-dot', 'href' => 'https://github.com/chessmentop-dot'],
                    ['id' => 'telegram', 'label' => 'Telegram', 'handle' => '@username',        'href' => 'https://t.me/username'],
                    ['id' => 'email',    'label' => 'Email',    'handle' => 'hello@example.com','href' => 'mailto:hello@example.com'],
                ], JSON_UNESCAPED_UNICODE),
                'fun_facts_fa'         => "کد را فقط به‌خاطر یک تورفتگی نامرتب ری‌فکتور می‌کنم و آخرش کل کامپوننت را از نو می‌نویسم. می‌ارزد.\nمعتقدم سوییچ درست کیبورد مکانیکی می‌تواند بهره‌وری را ۲۰۰٪ بالا ببرد.\nبیشتر ایده‌های طراحی‌ام نیمه‌شب و وسط یک گشت‌وگذار بی‌پایان در اینترنت پیدا می‌شوند.\nهمیشه فقط یک افزونه VS Code با ستاپ ایده‌آلم فاصله دارم.",
                'fun_facts_en'         => "I refactor code because the indentation was slightly off, and somehow end up rewriting the whole component. Worth it.\nI believe the right mechanical keyboard switch can boost productivity by 200%.\nMost of my design ideas happen in a rabbit hole at midnight.\nI'm always one VS Code extension away from the perfect setup.",
                'default_theme'        => 'dark',
                'default_wallpaper'    => 'sonoma',
                'default_lang'         => 'fa',
            ];
            foreach ($settings as $k => $v) {
                self::setSetting($k, (string)$v);
            }
        }

        if ((int)(Database::value("SELECT COUNT(*) FROM projects") ?? 0) === 0) {
            $projects = [
                [
                    'slug' => 'mehrab-shop',
                    'title' => $m('فروشگاه اینترنتی «مهربان»', 'Mehraban Online Store'),
                    'summary' => $m(
                        'فروشگاه اینترنتی کامل با پنل مدیریت، درگاه پرداخت و جستجوی هوشمند',
                        'Full e-commerce store with admin panel, payment gateway and smart search'
                    ),
                    'description' => $m(
                        "مهربان یک فروشگاه اینترنتی کامل برای یک برند لوازم خانگی است که از صفر طراحی و پیاده‌سازی کردم.\n\nدر سمت کاربر، تجربه خرید به‌صورت سه‌مرحله‌ای ساده شده، فیلتر محصولات با قیمت و ویژگی‌ها به‌صورت لحظه‌ای کار می‌کند و صفحات با کش چندلایه سریع بارگذاری می‌شوند.\n\nدر سمت مدیریت، پنل ادمین امکان مدیریت کالا، موجودی، سفارش‌ها و تخفیف‌ها را می‌دهد و گزارش فروش روزانه و ماهانه را به‌صورت نمودار نشان می‌دهد. پرداخت به درگاه بانکی متصل است و اتصال انبار با به‌روزرسانی خودکار موجودی انجام می‌شود.",
                        "Mehraban is a complete online store for a home-appliance brand that I designed and built from scratch.\n\nOn the customer side, checkout is simplified into three steps, product filters by price and attributes work instantly, and pages load fast thanks to multi-layer caching.\n\nOn the admin side, the panel handles products, inventory, orders and discounts, and shows daily and monthly sales reports as charts. Payment is connected to a bank gateway and warehouse sync keeps stock levels up to date automatically."
                    ),
                    'tags' => ['Laravel', 'Vue', 'MySQL', 'Redis', 'Tailwind'],
                    'cover' => 'assets/img/media/cover-1.svg',
                    'images' => [
                        'assets/img/media/cover-1.svg',
                        'assets/img/media/shot-1.svg',
                        'assets/img/media/shot-2.svg',
                        'assets/img/media/shot-3.svg',
                    ],
                    'live' => 'https://example.com', 'repo' => 'https://github.com/chessmentop-dot',
                    'year' => '1403', 'featured' => 1,
                ],
                [
                    'slug' => 'parspay-dashboard',
                    'title' => $m('داشبورد مدیریت مالی «پارس‌پی»', 'ParsPay Finance Dashboard'),
                    'summary' => $m(
                        'پنل مدیریت مالی با گزارش‌های تعاملی، مدیریت مشتریان و صدور فاکتور',
                        'Finance panel with interactive reports, customer management and invoicing'
                    ),
                    'description' => $m(
                        "پارس‌پی یک سامانه مدیریت مالی برای شرکت‌های کوچک است که صورت‌حساب‌ها، مشتریان و پرداخت‌ها را یک‌جا مدیریت می‌کند.\n\nمهم‌ترین بخش پروژه، موتور گزارش‌ساز تعاملی است که با چند کلیک، نمودار درآمد و هزینه را بر اساس بازه زمانی، دسته‌بندی یا مشتری می‌سازد.\n\nبرای نمایش داده‌ها از کامپوننت‌های سبک سفارشی استفاده کردم تا سرعت بارگذاری حتی با چند صد هزار رکورد بالا بماند. خروجی اکسل و PDF نیز برای همه گزارش‌ها در دسترس است.",
                        "ParsPay is a finance system for small companies that keeps invoices, customers and payments in one place.\n\nThe most important part of the project is the interactive report engine that builds revenue and cost charts by time range, category or customer with a few clicks.\n\nI used lightweight custom components for rendering so performance stays high even with hundreds of thousands of records. Excel and PDF exports are available for every report."
                    ),
                    'tags' => ['PHP', 'JavaScript', 'MySQL', 'Chart.js'],
                    'cover' => 'assets/img/media/cover-2.svg',
                    'images' => ['assets/img/media/cover-2.svg', 'assets/img/media/shot-2.svg', 'assets/img/media/shot-4.svg'],
                    'live' => 'https://example.com', 'repo' => '',
                    'year' => '1402', 'featured' => 1,
                ],
                [
                    'slug' => 'clinic-yar',
                    'title' => $m('اپلیکیشن رزرو نوبت «کلینیک‌یار»', 'ClinicYar Booking App'),
                    'summary' => $m(
                        'سامانه رزرو نوبت پزشکی با تقویم شمسی و پیامک یادآوری',
                        'Medical appointment system with Persian calendar and SMS reminders'
                    ),
                    'description' => $m(
                        "کلینیک‌یار سامانه نوبت‌دهی آنلاین برای مطب‌ها و کلینیک‌هاست.\n\nبیمار انتخاب می‌کند پزشک، روز و ساعت را از تقویم شمسی و پنل منشی تقویم هر پزشک را مدیریت می‌کند. نوبت‌های هم‌زمان با قفل بهینه‌سازی جلوگیری می‌شوند و یادآوری پیامکی ۲۴ ساعت قبل ارسال می‌شود.\n\nبخش جالب پروژه، صفحه انتظار زنده است که جای بیمار در صف روزانه را نشان می‌دهد و هر تغییر به‌صورت لحظه‌ای به صفحه همه بیماران اعمال می‌شود.",
                        "ClinicYar is an online booking system for clinics and practices.\n\nThe patient picks a doctor, day and time on a Persian calendar, while the receptionist panel manages each doctor's schedule. Concurrent bookings are prevented with row locks and an SMS reminder is sent 24 hours before the visit.\n\nA fun part of the project is the live waiting page that shows the patient's position in the day's queue and updates for everyone in real time."
                    ),
                    'tags' => ['Laravel', 'Livewire', 'MySQL', 'Bootstrap'],
                    'cover' => 'assets/img/media/cover-3.svg',
                    'images' => ['assets/img/media/cover-3.svg', 'assets/img/media/shot-3.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '1402', 'featured' => 0,
                ],
                [
                    'slug' => 'arya-tech-site',
                    'title' => $m('وب‌سایت شرکتی «آریاتک»', 'AryaTech Corporate Website'),
                    'summary' => $m(
                        'وب‌سایت شرکتی چندزبانه با بلاگ و صفحه محصولات',
                        'Bilingual corporate website with blog and product pages'
                    ),
                    'description' => $m(
                        "آریاتک وب‌سایت معرفی شرکت یک تیم نرم‌افزاری است که شامل صفحات محصولات، تیم، بلاگ و فرم تماس است.\n\nسایت کاملاً واکنش‌گرا است و امتیاز Lighthouse آن در موبایل بالای ۹۵ است. بخش بلاگ با ویرایشگر ساده مارک‌داون کار می‌کند و برای هر نوشته خودکار تصویر کاور انتخاب می‌شود.\n\nهمچنین یک مینی‌لندینگ برای هر محصول ساخته‌ام که فرم درخواست دمو را به پنل مدیریت و ارسال می‌کند.",
                        "AryaTech is the corporate website of a software team, including product pages, team, blog and a contact form.\n\nThe site is fully responsive and scores above 95 on mobile Lighthouse. The blog works with a simple markdown editor and each post automatically gets a cover image.\n\nI also built a mini landing page for every product whose demo-request form goes straight into the admin panel."
                    ),
                    'tags' => ['PHP', 'SCSS', 'Alpine.js'],
                    'cover' => 'assets/img/media/cover-4.svg',
                    'images' => ['assets/img/media/cover-4.svg', 'assets/img/media/shot-1.svg'],
                    'live' => '', 'repo' => '',
                    'year' => '1401', 'featured' => 0,
                ],
                [
                    'slug' => 'telegram-reminder-bot',
                    'title' => $m('ربات تلگرام «یادآور»', 'Telegram Reminder Bot'),
                    'summary' => $m(
                        'ربات یادآور وظایف با زمان‌بندی فارسی و پنل وب',
                        'Task reminder bot with Persian scheduling and a web panel'
                    ),
                    'description' => $m(
                        "یادآور یک ربات تلگرام است که به کاربر اجازه می‌دهد یادآورها را با متن فارسی مثل «هر روز ساعت ۸ صبح» تعریف کند.\n\nموتور زمان‌بندی، عبارات فارسی روز و ساعت را تحلیل می‌کند و زمان دقیق را از آن استخراج می‌کند. یادآورها در صف اجرا می‌شوند و در صورت نبود اینترنت کاربر، چند بار تلاش می‌شوند.\n\nیک پنل وب کوچک هم آمار استفاده و پیام‌های خطا را برای نگهداری نشان می‌دهد.",
                        "Yadavar is a Telegram bot that lets users create reminders with Persian text like «every day at 8 in the morning».\n\nThe scheduling engine parses Persian day and time phrases and extracts the exact trigger time. Reminders run through a job queue and are retried a few times if delivery fails.\n\nA small web panel shows usage stats and error messages for maintenance."
                    ),
                    'tags' => ['PHP', 'Cron', 'Redis'],
                    'cover' => 'assets/img/media/cover-5.svg',
                    'images' => ['assets/img/media/cover-5.svg'],
                    'live' => '', 'repo' => 'https://github.com/chessmentop-dot',
                    'year' => '1401', 'featured' => 0,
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
                ['فرانت‌اند', 'Frontend', ['React', 'Vue', 'TypeScript', 'JavaScript', 'Alpine.js']],
                ['بک‌اند', 'Backend', ['PHP', 'Laravel', 'Node.js', 'REST API', 'WebSockets']],
                ['پایگاه داده', 'Database', ['MySQL', 'MariaDB', 'Redis', 'SQLite']],
                ['استایل‌دهی', 'Styling', ['Tailwind CSS', 'Bootstrap', 'Sass']],
                ['DevOps', 'DevOps', ['Docker', 'Git', 'Linux', 'Nginx', 'cPanel']],
                ['سایر', 'Also', ['Figma', 'SEO', 'Markdown', 'Accessibility']],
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
                ['work', 'توسعه‌دهنده ارشد وب', 'Senior Web Developer', 'شرکت نمونه‌تک', 'SampleTech Co.', '۱۴۰۲ تاکنون', '2023 - Present',
                 'رهبری فنی تیم سه‌نفره، طراحی معماری محصولات SaaS و بازسازی سرویس‌های قدیمی.', 'Leading a team of three, designing SaaS architecture and rebuilding legacy services.'],
                ['work', 'توسعه‌دهنده فول‌استک', 'Full-stack Developer', 'استودیو دیجیتال نمونه', 'Sample Digital Studio', '۱۴۰۰ تا ۱۴۰۲', '2021 - 2023',
                 'ساخت فروشگاه‌ها و سامانه‌های سفارشی برای مشتریان و نگهداری آن‌ها.', 'Building custom stores and systems for clients and maintaining them.'],
                ['education', 'کارشناسی مهندسی کامپیوتر', 'B.Sc. Computer Engineering', 'دانشگاه تهران', 'University of Tehran', '۱۳۹۶ تا ۱۴۰۰', '2017 - 2021',
                 'تمرکز بر نرم‌افزار و پایگاه داده.', 'Focus on software and databases.'],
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
                    'slug' => 'clean-api-laravel',
                    'title' => $m('چطور با لاراول یک API تمیز بسازیم', 'How to build a clean API with Laravel'),
                    'excerpt' => $m(
                        'ساختار پوشه‌ها، Form Request، منابع API و پاسخ‌های یکدست؛ چیزهایی که یک API را قابل نگهداری می‌کند.',
                        'Folder structure, Form Requests, API resources and consistent responses; what makes an API maintainable.'
                    ),
                    'body_fa' => "## چرا تمیزی API مهم است؟\n\nوقتی یک API بدون قاعده رشد می‌کند، خیلی زود کدنویسی هر بخش، سبک خودش را پیدا می‌کند و نگهداری‌اش غیرممکن می‌شود. تجربه من این است که اگر از روز اول چند قاعده ساده را رعایت کنیم، بعد از دو سال هم کد قابل فهم می‌ماند.\n\n## ساختار پیشنهادی\n\n- کنترلرها فقط باید درخواست را بگیرند و پاسخ بدهند\n- منطق تجاری در سرویس‌ها یا اکشن‌های جدا باشد\n- اعتبارسنجی با **Form Request** انجام شود\n- خروجی‌ها با **API Resource** یکدست شوند\n\n## پاسخ یکدست\n\nیک قالب ساده برای همه پاسخ‌ها:\n\n```json\n{\n  \"ok\": true,\n  \"data\": [],\n  \"message\": \"\"\n}\n```\n\nبا این قالب، فرانت‌اند می‌داند همیشه کجا داده اصلی و کجا پیام خطا است و دیباگ خیلی ساده‌تر می‌شود.\n\n## جمع‌بندی\n\nتمیزی یک API به پیچیدگی ابزارها ربطی ندارد؛ به ثابت بودن قواعد ربطی دارد. همین چند قاعده ساده، تفاوت بین پروژه‌ای که دو ماه بعد رها می‌شود و پروژه‌ای که دو سال زندگی می‌کند را می‌سازد.",
                    'body_en' => "## Why API cleanliness matters\n\nWhen an API grows without rules, every part soon develops its own style and maintenance becomes impossible. My experience: if you follow a few simple rules from day one, the code is still readable two years later.\n\n## Suggested structure\n\n- Controllers should only take a request and return a response\n- Business logic lives in separate services or actions\n- Validation happens in **Form Requests**\n- Output is normalized with **API Resources**\n\n## One consistent response\n\nA simple envelope for every response:\n\n```json\n{\n  \"ok\": true,\n  \"data\": [],\n  \"message\": \"\"\n}\n```\n\nWith this envelope the frontend always knows where the payload is and where the error message lives, and debugging becomes much easier.\n\n## Wrap up\n\nAPI cleanliness is not about fancy tools; it is about consistent rules. These few simple rules are the difference between a project abandoned after two months and a project that lives for two years.",
                    'cover' => 'assets/img/media/post-1.svg', 'published_at' => '2025-09-10 10:00:00',
                ],
                [
                    'slug' => 'ten-css-tips',
                    'title' => $m('۱۰ نکته CSS که هر توسعه‌دهنده باید بداند', '10 CSS tips every developer should know'),
                    'excerpt' => $m(
                        'از Grid و Logical Properties تا Container Query؛ نکات کوتاهی که کیفیت رابط کاربری را جدی بالا می‌برند.',
                        'From Grid and Logical Properties to Container Queries; short tips that seriously improve UI quality.'
                    ),
                    'body_fa' => "## شروع\n\nاین‌ها نکاتی است که در پروژه‌های واقعی بیشترین استفاده را از آن‌ها برده‌ام؛ هر کدام یک خط توضیح دارند و بقیه را کد می‌گوید.\n\n## لیست نکات\n\n1. برای چیدمان دو‌بعدی از **Grid** و برای چیدمان یک‌بعدی از Flexbox استفاده کنید\n2. به‌جای left/right از **Logical Properties** مثل `margin-inline-start` استفاده کنید تا راست‌چین‌سازی رایگان شود\n3. با `clamp()` سایز فونت واکنش‌گرا بسازید بدون مدیا کوئری\n4. **Container Query**‌ها اجازه می‌دهند کامپوننت به جای صفحه، به کانتینر خودش واکنش نشان دهد\n5. با `:focus-visible` فقط برای کیبورد حلقه فوکوس بگذارید\n6. `aspect-ratio` جای محاسبه‌های پیچیده نسبت تصویر را می‌گیرد\n7. برای متن فارسی `font-feature-settings` را دست نزنید مگر بدانید چه می‌کنید\n8. انیمیشن‌ها را فقط روی `transform` و `opacity` اجرا کنید\n9. با `color-scheme` حالت تیره را به فرم‌های پیش‌فرض هم بدهید\n10. هرگز برای فاصله‌ها از مقدار جادویی استفاده نکنید؛ یک مقیاس ثابت تعریف کنید\n\n## جمع‌بندی\n\nCSS ابزار خوبی است؛ فقط باید مثل یک سیستم با آن برخورد کنیم نه مجموعه‌ای از ترفندهای پراکنده.",
                    'body_en' => "## Intro\n\nThese are the tips I use most in real projects; each has a one-line explanation and the code says the rest.\n\n## The list\n\n1. Use **Grid** for two-dimensional layout and Flexbox for one-dimensional\n2. Instead of left/right use **Logical Properties** like `margin-inline-start` so RTL comes for free\n3. Build responsive font sizes with `clamp()` without media queries\n4. **Container Queries** let a component respond to its container instead of the viewport\n5. Use `:focus-visible` to show focus rings only for keyboard users\n6. `aspect-ratio` replaces complicated image-ratio math\n7. Do not touch `font-feature-settings` for Persian text unless you know why\n8. Animate only `transform` and `opacity`\n9. Give default form controls your dark mode with `color-scheme`\n10. Never use magic spacing values; define a fixed scale\n\n## Wrap up\n\nCSS is a great tool; you just need to treat it as a system instead of a pile of scattered tricks.",
                    'cover' => 'assets/img/media/post-2.svg', 'published_at' => '2025-11-02 09:30:00',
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
                ['گزارش داشبورد فروش', 'Sales dashboard report', 'assets/img/media/shot-1.svg'],
                ['نمای موبایل محصولات', 'Mobile product view', 'assets/img/media/shot-2.svg'],
                ['صفحه پرداخت', 'Checkout page', 'assets/img/media/shot-3.svg'],
                ['نمودار درآمد ماهانه', 'Monthly revenue chart', 'assets/img/media/shot-4.svg'],
                ['طرح اولیه رابط کاربری', 'UI wireframe sketch', 'assets/img/media/shot-5.svg'],
                ['پنل مدیریت سفارش‌ها', 'Orders admin panel', 'assets/img/media/shot-6.svg'],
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
