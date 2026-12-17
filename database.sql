-- ============================================================
-- macportfo — MySQL schema + sample bilingual content
-- Manual alternative to install.php:
--   1) import this file in phpMyAdmin (cPanel) into your database
--   2) then open install.php — it will only write config.php
--      and create your admin account (tables already exist).
-- ============================================================
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `settings` (
            `skey`   VARCHAR(190) NOT NULL PRIMARY KEY,
            `svalue` MEDIUMTEXT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_users` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(64) NOT NULL UNIQUE,
            `password_hash` VARCHAR(255) NOT NULL,
            `created_at` DATETIME NOT NULL,
            `last_login_at` DATETIME NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `projects` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `skills` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `category_fa` VARCHAR(120) NOT NULL,
            `category_en` VARCHAR(120) NOT NULL,
            `items_json` MEDIUMTEXT NULL,
            `sort_order` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `experience` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `posts` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `photos` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `title_fa` VARCHAR(190) NULL,
            `title_en` VARCHAR(190) NULL,
            `image` VARCHAR(255) NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0,
            `created_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tracks` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `title_fa` VARCHAR(190) NOT NULL,
            `title_en` VARCHAR(190) NOT NULL,
            `artist` VARCHAR(190) NULL,
            `cover` VARCHAR(255) NULL,
            `url` VARCHAR(500) NOT NULL,
            `sort_order` INT NOT NULL DEFAULT 0
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `messages` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(120) NOT NULL,
            `email` VARCHAR(190) NOT NULL,
            `subject` VARCHAR(190) NULL,
            `body` TEXT NOT NULL,
            `is_read` TINYINT(1) NOT NULL DEFAULT 0,
            `ip` VARCHAR(45) NULL,
            `created_at` DATETIME NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `visits` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `desk_files` (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- data: settings
INSERT INTO `settings` (`skey`, `svalue`) VALUES
('profile_name_fa', 'رضا باهنر'),
('profile_name_en', 'Reza Bahonar'),
('profile_initials', 'RB'),
('profile_role_fa', 'توسعه‌دهنده فول‌استک و موبایل'),
('profile_role_en', 'Full-stack & Mobile Developer'),
('profile_headline_fa', 'توسعه‌دهنده Python، Flutter و Django — از وب و موبایل تا یادگیری ماشین'),
('profile_headline_en', 'Python, Flutter & Django developer — from web and mobile to machine learning'),
('profile_location_fa', 'ایران'),
('profile_location_en', 'Iran'),
('profile_email', 'hello@example.com'),
('profile_phone', '+98 912 000 0000'),
('profile_website', 'https://example.com'),
('profile_avatar', 'assets/img/media/avatar.svg'),
('profile_resume_pdf', ''),
('profile_availability_fa', 'آماده همکاری در پروژه‌های فریلنس و همکاری تمام‌وقت'),
('profile_availability_en', 'Open to freelance projects and full-time roles'),
('profile_education_fa', 'مهندسی کامپیوتر'),
('profile_education_en', 'Computer Engineering'),
('profile_university_fa', 'دانشگاه جهرم'),
('profile_university_en', 'Jahrom University'),
('profile_summary_fa', 'توسعه‌دهنده‌ای با تمرکز بر Python و Dart؛ بیشترِ کارهایم را با Django، Flask و Flutter انجام می‌دهم و برای سمت فرانت‌اند از React استفاده می‌کنم.

در کنار وب و موبایل، با PyTorch و OpenCV پروژه‌های یادگیری ماشین و بینایی کامپیوتر ساخته‌ام — از موتورهای جست‌وجوی آفلاین تصاویر و صوت‌ها تا تشخیص و موقعیت‌یابی تومور مغزی از عکس‌های پزشکی. به سوالات سطح پایین هم علاقه‌مندم؛ شبیه‌ساز ماشین، ساخت کامپایلر و کامپایل هسته شخصی‌سازی‌شده لینوکس بخشی از پروژه‌های علمی من هستند.

برای دانشگاه جهرم سامانه ثبت‌نام و فروش ژتون و اپلیکیشن آنالیز و نظرسنجی سلف را طراحی و پیاده‌سازی کرده‌ام و تجربه تبدیل یک ایده واقعی به محصولِ در دست کاربر واقعی را دارم.'),
('profile_summary_en', 'A developer focused on Python and Dart; I mostly build with Django, Flask and Flutter on the backend side and use React for the frontend.

Besides web and mobile, I have built machine-learning and computer-vision projects with PyTorch and OpenCV — from offline search engines for images and audio to brain tumor detection and localization on medical images. I also enjoy low-level questions: my scientific projects include a machine simulator, building a compiler and compiling a customized Linux kernel.

For Jahrom University I designed and implemented a meal-ticket registration & sales system and a self-evaluation & survey Android app, so I know what it takes to turn a real idea into a product used by real users.'),
('profile_focus_fa', 'توسعه وب با Django، Flask و React
اپلیکیشن‌های موبایل با Flutter
یادگیری ماشین و بینایی کامپیوتر با PyTorch و OpenCV
برنامه‌نویسی سیستمی با C و C++'),
('profile_focus_en', 'Web development with Django, Flask and React
Mobile apps with Flutter
Machine learning and computer vision with PyTorch and OpenCV
Systems programming with C and C++'),
('profile_motto_fa', 'از ایده تا اجرا؛ ساختن ابزارهایی که واقعاً کار می‌کنند.'),
('profile_motto_en', 'From idea to execution; building tools that actually work.'),
('socials_json', '[{"id":"github","label":"GitHub","handle":"@chessmentop-dot","href":"https:\/\/github.com\/chessmentop-dot"},{"id":"telegram","label":"Telegram","handle":"@username","href":"https:\/\/t.me\/username"},{"id":"email","label":"Email","handle":"hello@example.com","href":"mailto:hello@example.com"}]'),
('fun_facts_fa', 'سه موتور جست‌وجوی آفلاین ساخته‌ام؛ بدون اینترنت هم می‌شود عکس، صوت و متن را جست‌وجو کرد.
اسمبلی، آپکد و RAM برای من فقط مفاهیم کتابی نیستند؛ شبیه‌ساز ماشینی نوشتم که همه را واقعاً اجرا می‌کند.
VS Code، Android Studio و ترمینال جای ثابتی در ستاپ روزانه‌ام دارند.
ساعت‌ها را صرف پیدا کردن آخرین باگ بینایی ماشین می‌کنم — و معمولاً می‌برم.'),
('fun_facts_en', 'I have built three offline search engines; you can search images, audio and text without internet.
Assembly, opcodes and RAM are not just book concepts to me — I wrote a machine simulator that actually runs them.
VS Code, Android Studio and the terminal have a permanent place in my daily setup.
I can spend hours hunting the last computer-vision bug — and I usually win.'),
('default_theme', 'dark'),
('default_wallpaper', 'sonoma'),
('default_lang', 'en'),
('mail_enabled', '1'),
('mail_from', ''),
('mail_from_name', 'Portfolio'),
('mail_to', ''),
('smtp_host', ''),
('smtp_port', '587'),
('smtp_secure', 'tls'),
('smtp_user', ''),
('smtp_pass', ''),
('schema_ver', '3'),
('hero_title_fa', 'سلام 👋'),
('hero_title_en', 'Hi there 👋'),
('hero_text_fa', 'به دسکتاپ من خوش آمدید! از داک یکی از برنامه‌ها را باز کنید یا دکمه ⌘K/جستجو را امتحان کنید.'),
('hero_text_en', 'Welcome to my desktop! Open an app from the dock or try search (Ctrl+K).'),
('hero_name_fa', 'رضا باهنر | Reza Bahonar'),
('hero_name_en', 'Reza Bahonar | رضا باهنر'),
('hero_welcome_fa', 'به پورتفولیو من خوش آمدید! اینجا دسکتاپ من است؛ پروژه‌ها، نوشته‌ها و راه‌های ارتباط با من همه همین‌جاست.'),
('hero_welcome_en', 'Welcome to my portfolio! This is my desktop — projects, blog posts and every way to reach me live here.'),
('hero_skills_fa', 'توسعه وب با Python و Django
اپلیکیشن موبایل با Flutter
یادگیری ماشین و بینایی کامپیوتر
از ایده تا استقرار روی هاست'),
('hero_skills_en', 'Web development with Python & Django
Mobile apps with Flutter
Machine learning & computer vision
From idea to deployed product'),
('layout_dock', '["finder","safari","notes","blog","music","photos","terminal","vscode","contact","resume","settings","|","mail","github","telegram","|","trash"]'),
('layout_mobile_home', '["safari","blog","notes","music","photos","finder","terminal","vscode","resume","settings","github","telegram","mail","contact","trash"]'),
('layout_mobile_dock', '["safari","notes","contact","mail"]'),
('layout_desktop_icons', '["projects","readme","resume"]');

-- data: projects
INSERT INTO `projects` (`id`, `slug`, `title_fa`, `title_en`, `summary_fa`, `summary_en`, `description_fa`, `description_en`, `tags_json`, `cover`, `images_json`, `live_url`, `repo_url`, `year`, `featured`, `sort_order`, `status`, `created_at`) VALUES
('1', 'brain-tumor-detection', 'تشخیص و موقعیت‌یابی تومور مغزی از عکس‌های پزشکی', 'Brain Tumor Detection & Localization', 'مدل تشخیص و تعیین محل تومور مغزی روی تصاویر پزشکی با PyTorch و YOLO', 'Brain tumor detection and localization model on medical images with PyTorch and YOLO', 'این پروژه با هدف تشخیص خودکار تومور مغزی و تعیین موقعیت آن روی تصاویر پزشکی (MRI) ساخته شده است.

مدل با PyTorch آموزش دیده و برای مکان‌یابی ناحیه تومور از YOLO استفاده می‌کند؛ پیش‌پردازش تصاویر و نمایش خروجی‌ها با NumPy و OpenCV انجام می‌شود. مدل ناحیه مشکوک را روی تصویر مشخص می‌کند و برای ارزیابی از متریک‌های دقت و بازیابی استفاده شده است.

مهم‌ترین بخش کار، مدیریت عدم‌توازن داده‌ها و افزایش داده (Data Augmentation) بود تا مدل روی نمونه‌های کم‌تعداد هم عملکرد قابل اعتمادی داشته باشد.', 'This project aims to automatically detect brain tumors and localize them on medical (MRI) images.

The model is trained with PyTorch and uses YOLO for tumor localization, while preprocessing and visualization are done with NumPy and OpenCV. The model highlights the suspicious region on the image, and evaluation is based on precision and recall metrics.

The most challenging part was handling data imbalance and data augmentation so the model stays reliable even on rare samples.', '["PyTorch","YOLO","NumPy","OpenCV"]', 'assets/img/media/brain-tumor-detection.svg', '["assets\/img\/media\/brain-tumor-detection.svg","assets\/img\/media\/shot-1.svg","assets\/img\/media\/shot-4.svg"]', '', '', '', '1', '0', '1', '2026-12-17 06:46:01'),
('2', 'jahrom-meal-ticket-system', 'سامانه ثبت‌نام و فروش ژتون دانشگاه جهرم', 'Jahrom University Meal Ticket System', 'سامانه ثبت‌نام و خرید آنلاین ژتون غذا با پنل مدیریت، ساخته‌شده با React و Next.js', 'Online meal-ticket registration and sales system with an admin panel, built with React and Next.js', 'سامانه ثبت‌نام و فروش ژتون دانشگاه جهرم یک وب‌اپلیکیشن کامل برای ثبت‌نام، خرید و مدیریت ژتون غذاست که با React و Next.js ساخته‌ام.

دانشجو می‌تواند حساب بسازد، وعده‌های غذایی را ببیند، ژتون خریداری کند و تاریخچه سفارش‌هایش را پیگیری کند. در سمت مدیریت، امکان مدیریت وعده‌ها و موجودی و گزارش فروش فراهم است.

تمرکز اصلی روی تجربه کاربری ساده و سرعت بود؛ صفحات با رندر سمت سرور (SSR) سریع بارگذاری می‌شوند و رابط کاربری با React واکنش‌گرا طراحی شده است.', 'The Jahrom University meal-ticket system is a complete web app for registering, buying and managing meal tickets, built with React and Next.js.

Students can create an account, browse meal plans, buy tickets and track their order history. The admin side covers meal and inventory management plus sales reporting.

The main focus was a simple UX and speed: pages load fast with server-side rendering and the UI is fully responsive thanks to React.', '["React","Next.js"]', 'assets/img/media/jahrom-meal-ticket-system.svg', '["assets\/img\/media\/jahrom-meal-ticket-system.svg","assets\/img\/media\/shot-2.svg","assets\/img\/media\/shot-6.svg"]', '', '', '', '1', '1', '1', '2026-12-17 06:46:01'),
('3', 'jahrom-self-survey-app', 'اپلیکیشن آنالیز و نظرسنجی سلف دانشگاه جهرم', 'Jahrom University Self-Survey App', 'اپلیکیشن اندروید آنالیز و نظرسنجی سلف با Flutter و بک‌اند Django برای دانشگاه جهرم', 'Android self-evaluation & survey app built with Flutter and a Django backend for Jahrom University', 'اپلیکیشن اندروید آنالیز و نظرسنجی سلف برای دانشگاه جهرم؛ سمت موبایل با Flutter توسعه داده شده و بک‌اند آن با Django پیاده‌سازی شده است.

دانشجوها در اپ نظرسنجی پر می‌کنند و نتایج به‌صورت تحلیل‌شده و آماری نمایش داده می‌شود. APIهای Django داده‌ها را مدیریت می‌کنند و پنل گزارش‌گیری برای مسئولان دانشگاه پیش‌بینی شده است.

چالش جالب پروژه، طراحی پرسش‌های چندبخشی و نمایش نتایج به شکلی قابل فهم بود که با دسته‌بندی پاسخ‌ها و نمودارهای ساده حل شد.', 'A self-evaluation and survey Android app for Jahrom University; the mobile side is developed with Flutter and the backend is implemented with Django.

Students fill the surveys in the app and the results are presented in a processed, statistical form. Django APIs manage the data and a reporting panel is provided for university staff.

An interesting challenge was designing multi-section questions and presenting results in an understandable way, solved with answer grouping and simple charts.', '["Flutter","Django"]', 'assets/img/media/jahrom-self-survey-app.svg', '["assets\/img\/media\/jahrom-self-survey-app.svg","assets\/img\/media\/shot-3.svg"]', '', '', '', '1', '2', '1', '2026-12-17 06:46:01'),
('4', 'offline-image-search', 'موتور جست‌وجوی آفلاین تصاویر بر اساس محتوا', 'Offline Content-Based Image Search Engine', 'جست‌وجوی تصاویر بر اساس محتوای بصری با PyTorch — کاملاً آفلاین', 'Search images by their visual content with PyTorch — fully offline', 'موتور جست‌وجوی آفلاین تصاویر بر اساس محتوای بصری؛ با PyTorch ساخته شده و کاملاً بدون نیاز به اینترنت کار می‌کند.

تصاویر به بردارهای ویژگی (Embedding) تبدیل می‌شوند و جست‌وجو با مقایسه بردار تصویر کوئری و بردارهای بانک تصاویر انجام می‌شود؛ نتایج بر اساس شباهت مرتب می‌شوند.

ایده اصلی پروژه، حریم خصوصی و استفاده بدون اینترنت بود؛ همه پردازش‌ها روی سیستم محلی انجام می‌شود.', 'An offline search engine that finds images by their visual content; built with PyTorch and fully usable without internet.

Images are converted into feature embeddings, and search works by comparing the query image vector against the vectors of the image bank; results are ranked by similarity.

The core idea was privacy and offline usage — everything runs locally on the machine.', '["PyTorch"]', 'assets/img/media/offline-image-search.svg', '["assets\/img\/media\/offline-image-search.svg","assets\/img\/media\/shot-1.svg"]', '', '', '', '1', '3', '1', '2026-12-17 06:46:01'),
('5', 'offline-audio-search', 'موتور جست‌وجوی آفلاین فایل‌های صوتی بر اساس متن وویس', 'Offline Audio Search by Voice Text', 'جست‌وجوی بین فایل‌های صوتی بر اساس متن درون وویس‌ها با PyTorch', 'Search audio files by the text inside voice recordings with PyTorch', 'موتور جست‌وجوی آفلاین فایل‌های صوتی بر اساس متن داخل وویس‌ها؛ با PyTorch پیاده‌سازی شده است.

فایل‌های صوتی به متن تبدیل می‌شوند و متن‌ها ایندکس می‌شوند تا جست‌وجوی متنی بین وویس‌ها ممکن شود؛ سپس بازه مربوطه در همان فایل صوتی مشخص می‌شود.

این ابزار برای پیدا کردن بخش‌های موردنظر بین ساعت‌ها ضبط‌صوت طراحی شده و کاملاً آفلاین کار می‌کند.', 'An offline search engine for audio files based on the text inside voice recordings, implemented with PyTorch.

Audio files are transcribed to text and the transcripts are indexed so textual search across recordings becomes possible; the matching time range inside the audio file is then highlighted.

The tool is designed to find the right moment among hours of recordings and works completely offline.', '["PyTorch"]', 'assets/img/media/offline-audio-search.svg', '["assets\/img\/media\/offline-audio-search.svg","assets\/img\/media\/shot-5.svg"]', '', '', '', '0', '4', '1', '2026-12-17 06:46:01'),
('6', 'media-classifier', 'دسته‌بند عکس و فیلم بر اساس دسته‌های ورودی', 'Image & Video Classifier', 'دسته‌بندی خودکار عکس و فیلم بر اساس دسته‌بندی‌های دلخواه با PyTorch', 'Automatically classify images and videos into custom categories with PyTorch', 'دسته‌بند عکس و فیلم بر اساس دسته‌بندی‌های ورودی کاربر با PyTorch؛ تصاویر و ویدیوها به‌صورت خودکار در دسته‌های تعریف‌شده مرتب می‌شوند.

برای تصاویر از مدل طبقه‌بندی و برای ویدیوها از فریم‌های کلیدی استفاده می‌شود تا سرعت پردازش بالا بماند.

خروجی، ساختار پوشه‌بندی مرتب یا گزارش CSV است که برای مدیریت آرشیوهای بزرگ رسانه‌ای کاربرد دارد.', 'An image and video classifier built with PyTorch that sorts media into user-defined categories automatically.

Images go through a classification model while videos are sampled on key frames to keep processing fast.

The output is a tidy folder structure or a CSV report, handy for organizing large media archives.', '["PyTorch"]', 'assets/img/media/media-classifier.svg', '["assets\/img\/media\/media-classifier.svg","assets\/img\/media\/shot-2.svg"]', '', '', '', '0', '5', '1', '2026-12-17 06:46:01'),
('7', 'gps-free-drone-localization', 'تشخیص موقعیت پهپاد از تصویر هوایی بدون GPS', 'GPS-Free Drone Localization from Aerial Images', 'تعیین موقعیت پهپاد از روی تصویر هوایی بدون استفاده از GPS با OpenCV', 'Localize a drone from aerial imagery without GPS using OpenCV', 'تشخیص موقعیت پهپاد از طریق تصویر هوایی بدون استفاده از GPS؛ با OpenCV پیاده‌سازی شده است.

با تطبیق الگو (Template Matching) و استخراج ویژگی‌های تصویر، موقعیت پهپاد نسبت به نقاط شناخته‌شده زمین محاسبه می‌شود.

این روش برای محیط‌هایی که GPS در آن‌ها قابل اتکا نیست طراحی شده و به‌صورت آزمایشی روی تصاویر هوایی واقعی تست شده است.', 'Drone position detection from aerial imagery without using GPS, implemented with OpenCV.

Template matching and image feature extraction are used to compute the drone position relative to known ground landmarks.

The method is designed for environments where GPS is unreliable and was tested experimentally on real aerial images.', '["OpenCV"]', 'assets/img/media/gps-free-drone-localization.svg', '["assets\/img\/media\/gps-free-drone-localization.svg","assets\/img\/media\/shot-3.svg"]', '', '', '', '0', '6', '1', '2026-12-17 06:46:01'),
('8', 'machine-simulator', 'شبیه‌ساز ماشین: از کد اسمبلی تا اجرا روی CPU', 'Machine Simulator: Assembly to CPU Execution', 'شبیه‌سازی کامل چرخه اجرای کد: از اسمبلی تا کد ماشین، RAM و اجرا روی CPU با C++', 'A full execution-cycle simulator: assembly to machine code, RAM and CPU execution in C++', 'شبیه‌ساز ماشین: از لحظه اجرای کد اسمبلی تا پاسخ؛ با C++ نوشته شده است.

کد به اسمبلی تبدیل می‌شود، از روی اسمبلی با آپکدها کد ماشین تولید می‌شود، کد ماشین در RAM نوشته می‌شود و سپس توسط CPU شبیه‌سازی‌شده اجرا می‌شود.

این پروژه با پروژه ساخت کامپایلر مکمل است و برای درک عمیق‌تر چرخه اجرای برنامه ساخته شد.', 'A machine simulator covering the whole path of executing assembly code up to the response; written in C++.

Code is translated to assembly, machine code is generated from opcodes, written into simulated RAM and then executed by a simulated CPU.

The project complements my compiler project and was built to understand the program execution cycle deeply.', '["C++"]', 'assets/img/media/machine-simulator.svg', '["assets\/img\/media\/machine-simulator.svg","assets\/img\/media\/shot-4.svg"]', '', '', '', '0', '7', '1', '2026-12-17 06:46:01'),
('9', 'compiler-construction', 'ساخت کامپایلر: Lexer، Parser و ماشین مجازی', 'Compiler Construction: Lexer, Parser & VM', 'کامپایلر کامل با Lexer، Parser و ماشین مجازی اجراکننده با C++ و Dart', 'A full compiler with lexer, parser and an executing virtual machine in C++ and Dart', 'ساخت کامپایلر از مرحله تبدیل کد به زبان اسمبلی؛ شامل Lexer، Parser و حتی ماشین مجازی اجراکننده.

تحلیل‌گر لغوی، تحلیل‌گر نحوی و تولید کد در این پروژه پیاده‌سازی شده و خروجی نهایی در ماشین مجازی پروژه اجرا می‌شود.

این پروژه مکمل شبیه‌ساز ماشین است و کنار هم تصویر کاملی از چرخه کد تا اجرا می‌سازند.', 'A compiler built up to the assembly-generation stage, including a lexer, a parser and even a virtual machine that executes the result.

Lexical analysis, syntax analysis and code generation are implemented in this project, and the final output runs on the project''s own virtual machine.

It complements my machine simulator; together they paint a complete picture of the journey from code to execution.', '["C++","Dart"]', 'assets/img/media/compiler-construction.svg', '["assets\/img\/media\/compiler-construction.svg","assets\/img\/media\/shot-5.svg"]', '', '', '', '0', '8', '1', '2026-12-17 06:46:01'),
('10', 'custom-linux-kernel', 'کامپایل هسته لینوکس شخصی‌سازی‌شده', 'Compiling a Customized Linux Kernel', 'پیکربندی و کامپایل هسته شخصی‌سازی‌شده لینوکس با C', 'Configuring and compiling a customized Linux kernel with C', 'کامپایل کردن هسته لینوکس شخصی‌سازی‌شده؛ انتخاب ماژول‌ها، تنظیمات و ساخت هسته با C.

هسته بر اساس سخت‌افزار هدف و نیازهای پروژه پیکربندی شده و ماژول‌های غیرضروری حذف شده‌اند تا حجم و زمان بوت کاهش یابد.

تجربه این پروژه، درک بهتری از لایه‌های پایین سیستم‌عامل، درایورها و فرایند بوت به من داد.', 'Compiling a customized Linux kernel: selecting modules, tuning configuration and building the kernel with C.

The kernel is configured for the target hardware and project needs; unnecessary modules are removed to reduce size and boot time.

This project gave me a much better understanding of low-level OS layers, drivers and the boot process.', '["C","Linux"]', 'assets/img/media/custom-linux-kernel.svg', '["assets\/img\/media\/custom-linux-kernel.svg"]', '', '', '', '0', '9', '1', '2026-12-17 06:46:01'),
('11', 'vajour-puzzle-solver', 'حل‌کننده پازل واجور', 'Vajour Puzzle Solver', 'اپلیکیشن حل‌کننده پازل واجور با Flutter', 'A Vajour puzzle solver app built with Flutter', 'حل‌کننده پازل واجور با Flutter؛ اپلیکیشن موبایلی که پازل را حل می‌کند و مراحل رسیدن به جواب را نشان می‌دهد.

الگوریتم جست‌وجو با مرتب‌سازی هوشمند فضای حالت‌ها، سریع به جواب می‌رسد و رابط کاربری با Flutter ساخته شده است.', 'A Vajour puzzle solver built with Flutter; a mobile app that solves the puzzle and shows the steps toward the answer.

The search algorithm reaches the solution quickly by smartly pruning the state space, and the UI is built with Flutter.', '["Flutter"]', 'assets/img/media/vajour-puzzle-solver.svg', '["assets\/img\/media\/vajour-puzzle-solver.svg","assets\/img\/media\/shot-6.svg"]', '', '', '', '0', '10', '1', '2026-12-17 06:46:01'),
('12', 'nonogram-solver', 'حل‌کننده پازل نونوگرام (لوموسیتی)', 'Nonogram (Lumosity) Puzzle Solver', 'حل‌کننده پازل نونوگرام با Python — ورودی اعداد جدول، خروجی جدول کامل', 'A Python nonogram solver — clues in, solved grid out', 'حل‌کننده پازل نونوگرام (لوموسیتی) با Python؛ ورودی، اعداد کنار جدول است و خروجی، جدول کامل حل‌شده.

الگوریتم با ترکیب استنتاج خطی و جست‌وجوی محدودشده، حتی پازل‌های سخت را حل می‌کند و در حالت‌های چندجوابی همه راه‌حل‌ها را پیدا می‌کند.', 'A nonogram (Lumosity) puzzle solver in Python; the clues beside the grid go in and the fully solved grid comes out.

The algorithm combines line-wise deduction with bounded search, solves even hard puzzles, and in multi-solution cases finds every solution.', '["Python"]', 'assets/img/media/nonogram-solver.svg', '["assets\/img\/media\/nonogram-solver.svg"]', '', '', '', '0', '11', '1', '2026-12-17 06:46:01'),
('13', 'digikala-negative-review-finder', 'یابنده نظرات منفی محصولات دیجیکالا', 'Digikala Negative Review Finder', 'ابزاری با Flask برای استخراج و تفکیک نظرات منفی یک محصول در دیجیکالا', 'A Flask tool that extracts and separates negative reviews of a Digikala product', 'ابزاری برای یافتن نظرات منفی یک محصول در دیجیکالا با Flask؛ نظرات صفحه محصول را جمع می‌کند و منفی‌ها را جدا و خلاصه می‌کند.

پردازش متن نظرات برای تفکیک مثبت/منفی انجام می‌شود و خروجی به شکل فهرستی قابل مرور نمایش داده می‌شود تا تصمیم خرید راحت‌تر شود.', 'A Flask tool for finding negative reviews of a Digikala product; it collects the product-page reviews, separates the negative ones and summarizes them.

Review text is processed for positive/negative classification and the output is a browsable list that makes buying decisions easier.', '["Flask","Python"]', 'assets/img/media/digikala-negative-review-finder.svg', '["assets\/img\/media\/digikala-negative-review-finder.svg"]', '', '', '', '0', '12', '1', '2026-12-17 06:46:01'),
('14', 'time-locked-files', 'سیستم قفل‌گذاری زمان‌دار فایل‌ها', 'Time-Locked File System', 'قفل‌گذاری زمان‌دار فایل‌ها با Python — تا موعد مقرر بازگشایی ممکن نیست', 'Time-locked file protection in Python — files stay locked until the set moment', 'سیستم قفل‌گذاری زمان‌دار فایل‌ها با Python؛ فایل‌ها تا رسیدن زمان مشخص‌شده باز نمی‌شوند.

رمزنگاری فایل با کلیدی وابسته به زمان انجام می‌شود و تا پیش از موعد مقرر، بازگشایی ممکن نیست. برای زمان‌بندی از ابزارهای سیستمی استفاده شده است.', 'A time-locked file protection system in Python; files cannot be opened until the specified time arrives.

Files are encrypted with a time-dependent key, so unlocking before the deadline is not possible. System scheduling facilities are used for timing.', '["Python"]', 'assets/img/media/time-locked-files.svg', '["assets\/img\/media\/time-locked-files.svg"]', '', '', '', '0', '13', '1', '2026-12-17 06:46:01'),
('15', 'bank-management-pyqt', 'نرم‌افزار مدیریت بانک با PyQt', 'Bank Management App with PyQt', 'پروژه مدیریت بانک با تاکید بر رابط کاربری در PyQt', 'A bank management project with a strong focus on UI in PyQt', 'پروژه ساده مدیریت بانک با تاکید بر UI در PyQt؛ شامل حساب‌ها، تراکنش‌ها و گزارش‌های ساده.

تمرکز اصلی پروژه روی طراحی رابط کاربری بود: جدول‌های تمیز، فرم‌های اعتبارسنجی‌شده و جریان‌های کاری روان برای انجام تراکنش‌ها.', 'A simple bank management project with a strong UI focus in PyQt; it covers accounts, transactions and simple reports.

The main focus of the project was UI design: clean tables, validated forms and smooth workflows for performing transactions.', '["PyQt","Python"]', 'assets/img/media/bank-management-pyqt.svg', '["assets\/img\/media\/bank-management-pyqt.svg","assets\/img\/media\/shot-6.svg"]', '', '', '', '0', '14', '1', '2026-12-17 06:46:01'),
('16', 'file-tagging-tools', 'ابزار تغییر نام و برچسب‌گذاری فایل‌ها', 'File Renaming & Tagging Tools', 'ابزارهای تغییر نام و سهل‌الوصول برای برچسب‌زنی به فایل‌ها با PyQt', 'Renaming and accessibility tools for tagging files, built with PyQt', 'ابزار تغییر نام و ابزارهای سهل‌الوصول برای برچسب‌زنی به فایل‌ها با PyQt؛ تغییر نام گروهی با الگو و افزودن برچسب به فایل‌ها.

رابط کاربری برای دسترسی راحت طراحی شده و پیش‌نمایش تغییرات قبل از اعمال نشان داده می‌شود.', 'A PyQt tool for renaming files and making them easier to access through tagging; it does pattern-based bulk renaming and adds labels to files.

The UI is designed for easy access and shows a preview of changes before applying them.', '["PyQt","Python"]', 'assets/img/media/file-tagging-tools.svg', '["assets\/img\/media\/file-tagging-tools.svg"]', '', '', '', '0', '15', '1', '2026-12-17 06:46:01'),
('17', 'jalali-timeline-shortcuts', 'شورتکات‌های خط زمان تقویم شمسی', 'Jalali Timeline Shortcuts', 'ایجاد شورتکات بر اساس تایم‌لاین شمسی برای دسترسی راحت با Python', 'Jalali-timeline based shortcuts for easy access, built with Python', 'ایجاد شورتکات بر اساس تایم‌لاین شمسی و دسترسی راحت با Python؛ بر اساس تقویم هجری شمسی، میان‌برهایی برای فایل‌ها و رویدادها می‌سازد.

تاریخ‌ها به‌صورت شمسی مدیریت می‌شوند و برای هر بازه زمانی دسترسی سریع فراهم است.', 'Creating shortcuts based on the Jalali (Solar Hijri) timeline for easy access, built with Python; it generates shortcuts for files and events according to the Solar Hijri calendar.

Dates are managed in the Jalali calendar and every time range gets fast, convenient access.', '["Python"]', 'assets/img/media/jalali-timeline-shortcuts.svg', '["assets\/img\/media\/jalali-timeline-shortcuts.svg"]', '', '', '', '0', '16', '1', '2026-12-17 06:46:01'),
('18', 'compression-structure-simulator', 'شبیه‌ساز ساختار فایل در فشرده‌سازی‌های سنگین', 'File Structure Simulator under Heavy Compression', 'شبیه‌سازی رفتار ساختار فایل‌ها در فشرده‌سازی‌های سنگین و پرتعداد با Python', 'Simulating file-structure behavior under heavy, frequent compression with Python', 'شبیه‌ساز ساختار فایل در فشرده‌سازی‌های سنگین و پرتعداد با Python؛ رفتار ساختار فایل‌ها را در فشرده‌سازی‌های حجیم شبیه‌سازی و تحلیل می‌کند.

خروجی پروژه، گزارشی از رفتار ساختارها است که برای انتخاب روش مناسب فشرده‌سازی کمک‌کننده است.', 'A simulator for file structures under heavy and frequent compression, built with Python; it models and analyzes how file structures behave in large-scale compression runs.

The output is a behavior report that helps choose the right compression approach.', '["Python"]', 'assets/img/media/compression-structure-simulator.svg', '["assets\/img\/media\/compression-structure-simulator.svg"]', '', '', '', '0', '17', '1', '2026-12-17 06:46:01'),
('19', 'upload-monitoring', 'مانیتورینگ صفحه آپلود و گزارش خطا', 'Upload Page Monitoring & Error Reporting', 'رصد صفحه آپلود و گزارش خطاها با پردازش تصویر (OpenCV)', 'Monitoring an upload page and reporting errors with computer vision (OpenCV)', 'مانیتورینگ صفحه آپلود و گزارش خطا با OpenCV؛ تغییرات صفحه آپلود به‌صورت لحظه‌ای رصد می‌شوند و خطاها گزارش می‌شوند.

با پردازش تصویر، وضعیت صفحه تشخیص داده می‌شود و در صورت بروز خطا گزارش مناسب ثبت می‌گردد.', 'Upload page monitoring and error reporting with OpenCV; changes on the upload page are watched in real time and errors get reported.

Computer vision detects the page state, and whenever an error appears the appropriate report is recorded.', '["OpenCV","Python"]', 'assets/img/media/upload-monitoring.svg', '["assets\/img\/media\/upload-monitoring.svg"]', '', '', '', '0', '18', '1', '2026-12-17 06:46:01');

-- data: skills
INSERT INTO `skills` (`id`, `category_fa`, `category_en`, `items_json`, `sort_order`) VALUES
('1', 'زبان‌های برنامه‌نویسی', 'Programming Languages', '["Python 9\/10","Dart 8\/10","C# 6\/10","JavaScript 6\/10","C++ 5\/10","C 4\/10","Java 3\/10","VHDL 3\/10","Kotlin 2\/10","Pascal 1\/10"]', '0'),
('2', 'فریم‌ورک‌ها و کتابخانه‌ها', 'Frameworks & Libraries', '["Flutter 7\/10","Django 6\/10","React 3\/10","ASP.NET Core 3\/10","Flask 2\/10"]', '1'),
('3', 'یادگیری ماشین و بینایی ماشین', 'Machine Learning & Vision', '["PyTorch","YOLO","OpenCV","NumPy"]', '2'),
('4', 'ابزارها', 'Tools', '["VS Code 8\/10","Android Studio 6\/10","Git 6\/10","Microsoft ISA Server 4\/10","Proteus 3\/10","CodeVisionAVR 3\/10"]', '3');

-- data: experience
INSERT INTO `experience` (`id`, `kind`, `title_fa`, `title_en`, `org_fa`, `org_en`, `period_fa`, `period_en`, `description_fa`, `description_en`, `sort_order`) VALUES
('1', 'education', 'مهندسی کامپیوتر', 'Computer Engineering', 'دانشگاه جهرم', 'Jahrom University', '', '', 'ساخت سامانه ثبت‌نام و فروش ژتون و اپلیکیشن آنالیز و نظرسنجی سلف برای دانشگاه جهرم؛ به‌همراه پروژه‌های علمی در حوزه یادگیری ماشین و سیستم‌ها.', 'Built the university meal-ticket system and the self-survey app for Jahrom University, along with scientific projects in machine learning and systems.', '0');

-- data: posts
INSERT INTO `posts` (`id`, `slug`, `title_fa`, `title_en`, `excerpt_fa`, `excerpt_en`, `body_fa`, `body_en`, `cover`, `status`, `published_at`, `created_at`) VALUES
('1', 'machine-simulator-compiler', 'شبیه‌ساز ماشین و کامپایلر: سفر یک کد از اسمبلی تا CPU', 'Machine Simulator & Compiler: a code’s journey from assembly to the CPU', 'از تبدیل کد به اسمبلی، تولید کد ماشین از آپکدها، نوشتن در RAM و اجرا روی CPU؛ تجربه‌ام از ساخت شبیه‌ساز ماشین و کامپایلر مکمل آن.', 'From translating code to assembly, generating machine code from opcodes, writing it to RAM and executing it on the CPU; my experience building a machine simulator and its companion compiler.', '## چرا شبیه‌ساز ماشین؟

همیشه دوست داشتم بدانم وقتی دکمه اجرا را می‌زنیم دقیقاً چه اتفاقی می‌افتد؛ اسمبلی چطور به کد ماشین تبدیل می‌شود، آن کد کجا می‌رود و CPU چطور آن را اجرا می‌کند. بهترین راه فهمیدنش، ساختن بود: یک شبیه‌ساز ماشین با C++.

## چرخه اجرا در شبیه‌ساز

کد ورودی ابتدا به **اسمبلی** تبدیل می‌شود. سپس از روی اسمبلی با **آپکدها** کد ماشین تولید می‌شود؛ هر دستور یک آپکد مشخص دارد. کد ماشین تولیدشده در **RAM** شبیه‌سازی‌شده نوشته می‌شود و در نهایت **CPU** شبیه‌سازی‌شده دستوربه‌دستور اجرا می‌کند تا پاسخ نهایی آماده شود.

## کامپایلر مکمل شبیه‌ساز

در پروژه موازی، یک **کامپایلر** هم ساختم که خودش مراحل Lexer و Parser را انجام می‌دهد و تا تولید خروجی قابل اجرا جلو می‌رود؛ حتی یک **ماشین مجازی اجراکننده** هم برایش نوشتم. این دو پروژه مکمل هم‌اند: یکی از پایین‌ترین سطح (کد ماشین و CPU) نگاه می‌کند و دیگری از سطح زبان.

## چه چیزی یاد گرفتم؟

- اعداد، حافظه و آدرس‌ها دیگر مفاهیم انتزاعی نیستند؛ در شبیه‌ساز همه را دستی مدیریت می‌کنید
- دیباگ کردن در سطح آپکد، صبر می‌خواهد ولی درک عمیقی می‌دهد
- طراحی یک ماشین مجازی ساده، درک خوبی از معماری کامپیوتر می‌دهد

## جمع‌بندی

اگر می‌خواهید واقعاً بفهمید برنامه‌ها چطور اجرا می‌شوند، بهترین راه ساختن یک شبیه‌ساز یا کامپایلر کوچک است؛ حتی نسخه خیلی ساده‌اش درک شما را از همه ابزارهایی که هر روز استفاده می‌کنید عوض می‌کند.', '## Why a machine simulator?

I always wanted to know what really happens when you press run: how assembly becomes machine code, where that code goes and how the CPU executes it. The best way to understand it was to build it — a machine simulator in C++.

## The execution cycle in the simulator

The input code is first translated to **assembly**. Machine code is then generated from the assembly using **opcodes**; each instruction maps to a specific opcode. The generated machine code is written into a simulated **RAM**, and finally a simulated **CPU** executes it instruction by instruction until the response is produced.

## The companion compiler

In a parallel project I built a **compiler** that performs its own Lexer and Parser stages and goes all the way to executable output, including a small **executing virtual machine**. The two projects complement each other: one looks from the lowest level (machine code and CPU), the other from the level of the language.

## What I learned

- Numbers, memory and addresses stop being abstract concepts; you manage them by hand
- Debugging at the opcode level is slow but deeply educational
- Designing a simple VM teaches you a lot about computer architecture

## Wrap up

If you truly want to understand how programs run, build a small simulator or compiler — even a very simple one changes how you see every tool you use daily.', 'assets/img/media/post-machine-simulator-compiler.svg', '1', '2025-10-05 10:00:00', '2026-12-17 06:46:01'),
('2', 'offline-ml-search', 'جست‌وجوی آفلاین با یادگیری ماشین: تصویر، صوت و دسته‌بندی', 'Offline ML Search: images, audio and classification', 'سه پروژه با PyTorch: موتور جست‌وجوی تصاویر بر اساس محتوا، جست‌وجوی فایل‌های صوتی بر اساس متن وویس و دسته‌بند عکس و فیلم.', 'Three projects with PyTorch: a content-based image search engine, audio search by voice text, and an image & video classifier.', '## چرا آفلاین؟

بیشتر ابزارهای جست‌وجو به اینترنت وابسته‌اند؛ نه‌اینکه جست‌وجوهای ما را روی سرورهای دیگران بفرستند. ایده اصلی این سه پروژه ساده بود: جست‌وجو باید بدون اینترنت و کامل روی سیستم خود کاربر انجام شود.

## جست‌وجوی تصویر بر اساس محتوا

در پروژه اول، تصاویر به **بردارهای ویژگی (Embedding)** تبدیل می‌شوند و جست‌وجو با مقایسه بردار تصویر کوئری و بردارهای بانک تصاویر انجام می‌شود. نتیجه بر اساس شباهت مرتب می‌شود و کل پردازش با **PyTorch** روی سیستم محلی انجام می‌شود.

## جست‌وجوی صوت بر اساس متن وویس

پروژه دوم همین ایده را برای صوت اجرا می‌کند: فایل‌های صوتی به متن تبدیل می‌شوند، متن‌ها ایندکس می‌شوند و بعد می‌توان بین ساعت‌ها ضبط‌صوت، بر اساس متن داخل وویس‌ها جست‌وجو کرد و دقیقاً به همان بازه از فایل رسید.

## دسته‌بندی عکس و فیلم

پروژه سوم، دسته‌بند عکس و فیلم است: با دسته‌های ورودی کاربر، رسانه‌ها به‌صورت خودکار مرتب می‌شوند. برای ویدیوها از فریم‌های کلیدی استفاده کردم تا پردازش سریع بماند.

## جمع‌بندی

جست‌وجوی معنایی و مدل‌های یادگیری ماشین مالِ ابر نیستند؛ با چند ابزار درست و کمی صبر، همه این‌ها روی سیستم خودمان هم کار می‌کند — سریع‌تر، خصوصی‌تر و بدون هزینه اینترنت.', '## Why offline?

Most search tools depend on the internet — and on sending what you search to someone else''s servers. The core idea of these three projects was simple: search should run fully offline, on the user''s own machine.

## Content-based image search

In the first project, images are converted into **feature embeddings** and search works by comparing the query image vector against the vectors of the image bank. Results are ranked by similarity and everything runs locally with **PyTorch**.

## Audio search by voice text

The second project applies the same idea to audio: recordings are transcribed to text, the transcripts are indexed, and then you can search across hours of recordings by the text inside the voice and jump exactly to that range of the file.

## Image & video classification

The third project is an image and video classifier: media is sorted automatically into user-defined categories. For videos I sample key frames so processing stays fast.

## Wrap up

Semantic search and ML models are not cloud-only; with the right tools and some patience, all of this runs on our own machines — faster, more private and with zero internet cost.', 'assets/img/media/post-offline-ml-search.svg', '1', '2025-11-20 09:30:00', '2026-12-17 06:46:01');

-- data: photos
INSERT INTO `photos` (`id`, `title_fa`, `title_en`, `image`, `sort_order`, `created_at`) VALUES
('1', 'داشبورد سامانه ژتون دانشگاه جهرم', 'Jahrom meal-ticket dashboard', 'assets/img/media/shot-1.svg', '0', '2026-12-17 06:46:01'),
('2', 'اپلیکیشن نظرسنجی سلف', 'Self-survey mobile app', 'assets/img/media/shot-2.svg', '1', '2026-12-17 06:46:01'),
('3', 'خروجی مدل تشخیص تومور مغزی', 'Brain tumor model output', 'assets/img/media/shot-3.svg', '2', '2026-12-17 06:46:01'),
('4', 'نمونه جست‌وجوی تصویر آفلاین', 'Offline image search sample', 'assets/img/media/shot-4.svg', '3', '2026-12-17 06:46:01'),
('5', 'ترمینال و ابزارهای توسعه', 'Terminal and dev tools', 'assets/img/media/shot-5.svg', '4', '2026-12-17 06:46:01'),
('6', 'پنل مدیریت پروژه‌ها', 'Projects admin panel', 'assets/img/media/shot-6.svg', '5', '2026-12-17 06:46:01');

-- data: tracks
INSERT INTO `tracks` (`id`, `title_fa`, `title_en`, `artist`, `cover`, `url`, `sort_order`) VALUES
('1', 'آهنگ نمونه یک', 'Sample Song One', 'SoundHelix', 'assets/img/media/music-1.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3', '0'),
('2', 'آهنگ نمونه دو', 'Sample Song Two', 'SoundHelix', 'assets/img/media/music-2.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3', '1'),
('3', 'آهنگ نمونه سه', 'Sample Song Three', 'SoundHelix', 'assets/img/media/music-3.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3', '2');

SET FOREIGN_KEY_CHECKS = 1;
-- After import, run install.php to create config.php + admin user.