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
            `items_json` MEDIUMTEXT NOT NULL DEFAULT '[]',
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

-- data: projects
INSERT INTO `projects` (`id`, `slug`, `title_fa`, `title_en`, `summary_fa`, `summary_en`, `description_fa`, `description_en`, `tags_json`, `cover`, `images_json`, `live_url`, `repo_url`, `year`, `featured`, `sort_order`, `status`, `created_at`) VALUES
('1', 'mehrab-shop', 'فروشگاه اینترنتی «مهربان»', 'Mehraban Online Store', 'فروشگاه اینترنتی کامل با پنل مدیریت، درگاه پرداخت و جستجوی هوشمند', 'Full e-commerce store with admin panel, payment gateway and smart search', 'مهربان یک فروشگاه اینترنتی کامل برای یک برند لوازم خانگی است که از صفر طراحی و پیاده‌سازی کردم.

در سمت کاربر، تجربه خرید به‌صورت سه‌مرحله‌ای ساده شده، فیلتر محصولات با قیمت و ویژگی‌ها به‌صورت لحظه‌ای کار می‌کند و صفحات با کش چندلایه سریع بارگذاری می‌شوند.

در سمت مدیریت، پنل ادمین امکان مدیریت کالا، موجودی، سفارش‌ها و تخفیف‌ها را می‌دهد و گزارش فروش روزانه و ماهانه را به‌صورت نمودار نشان می‌دهد. پرداخت به درگاه بانکی متصل است و اتصال انبار با به‌روزرسانی خودکار موجودی انجام می‌شود.', 'Mehraban is a complete online store for a home-appliance brand that I designed and built from scratch.

On the customer side, checkout is simplified into three steps, product filters by price and attributes work instantly, and pages load fast thanks to multi-layer caching.

On the admin side, the panel handles products, inventory, orders and discounts, and shows daily and monthly sales reports as charts. Payment is connected to a bank gateway and warehouse sync keeps stock levels up to date automatically.', '["Laravel","Vue","MySQL","Redis","Tailwind"]', 'assets/img/media/cover-1.svg', '["assets\/img\/media\/cover-1.svg","assets\/img\/media\/shot-1.svg","assets\/img\/media\/shot-2.svg","assets\/img\/media\/shot-3.svg"]', 'https://example.com', 'https://github.com/chessmentop-dot', '1403', '1', '0', '1', '2026-12-17 02:04:24'),
('2', 'parspay-dashboard', 'داشبورد مدیریت مالی «پارس‌پی»', 'ParsPay Finance Dashboard', 'پنل مدیریت مالی با گزارش‌های تعاملی، مدیریت مشتریان و صدور فاکتور', 'Finance panel with interactive reports, customer management and invoicing', 'پارس‌پی یک سامانه مدیریت مالی برای شرکت‌های کوچک است که صورت‌حساب‌ها، مشتریان و پرداخت‌ها را یک‌جا مدیریت می‌کند.

مهم‌ترین بخش پروژه، موتور گزارش‌ساز تعاملی است که با چند کلیک، نمودار درآمد و هزینه را بر اساس بازه زمانی، دسته‌بندی یا مشتری می‌سازد.

برای نمایش داده‌ها از کامپوننت‌های سبک سفارشی استفاده کردم تا سرعت بارگذاری حتی با چند صد هزار رکورد بالا بماند. خروجی اکسل و PDF نیز برای همه گزارش‌ها در دسترس است.', 'ParsPay is a finance system for small companies that keeps invoices, customers and payments in one place.

The most important part of the project is the interactive report engine that builds revenue and cost charts by time range, category or customer with a few clicks.

I used lightweight custom components for rendering so performance stays high even with hundreds of thousands of records. Excel and PDF exports are available for every report.', '["PHP","JavaScript","MySQL","Chart.js"]', 'assets/img/media/cover-2.svg', '["assets\/img\/media\/cover-2.svg","assets\/img\/media\/shot-2.svg","assets\/img\/media\/shot-4.svg"]', 'https://example.com', '', '1402', '1', '1', '1', '2026-12-17 02:04:24'),
('3', 'clinic-yar', 'اپلیکیشن رزرو نوبت «کلینیک‌یار»', 'ClinicYar Booking App', 'سامانه رزرو نوبت پزشکی با تقویم شمسی و پیامک یادآوری', 'Medical appointment system with Persian calendar and SMS reminders', 'کلینیک‌یار سامانه نوبت‌دهی آنلاین برای مطب‌ها و کلینیک‌هاست.

بیمار انتخاب می‌کند پزشک، روز و ساعت را از تقویم شمسی و پنل منشی تقویم هر پزشک را مدیریت می‌کند. نوبت‌های هم‌زمان با قفل بهینه‌سازی جلوگیری می‌شوند و یادآوری پیامکی ۲۴ ساعت قبل ارسال می‌شود.

بخش جالب پروژه، صفحه انتظار زنده است که جای بیمار در صف روزانه را نشان می‌دهد و هر تغییر به‌صورت لحظه‌ای به صفحه همه بیماران اعمال می‌شود.', 'ClinicYar is an online booking system for clinics and practices.

The patient picks a doctor, day and time on a Persian calendar, while the receptionist panel manages each doctor''s schedule. Concurrent bookings are prevented with row locks and an SMS reminder is sent 24 hours before the visit.

A fun part of the project is the live waiting page that shows the patient''s position in the day''s queue and updates for everyone in real time.', '["Laravel","Livewire","MySQL","Bootstrap"]', 'assets/img/media/cover-3.svg', '["assets\/img\/media\/cover-3.svg","assets\/img\/media\/shot-3.svg"]', '', '', '1402', '0', '2', '1', '2026-12-17 02:04:24'),
('4', 'arya-tech-site', 'وب‌سایت شرکتی «آریاتک»', 'AryaTech Corporate Website', 'وب‌سایت شرکتی چندزبانه با بلاگ و صفحه محصولات', 'Bilingual corporate website with blog and product pages', 'آریاتک وب‌سایت معرفی شرکت یک تیم نرم‌افزاری است که شامل صفحات محصولات، تیم، بلاگ و فرم تماس است.

سایت کاملاً واکنش‌گرا است و امتیاز Lighthouse آن در موبایل بالای ۹۵ است. بخش بلاگ با ویرایشگر ساده مارک‌داون کار می‌کند و برای هر نوشته خودکار تصویر کاور انتخاب می‌شود.

همچنین یک مینی‌لندینگ برای هر محصول ساخته‌ام که فرم درخواست دمو را به پنل مدیریت و ارسال می‌کند.', 'AryaTech is the corporate website of a software team, including product pages, team, blog and a contact form.

The site is fully responsive and scores above 95 on mobile Lighthouse. The blog works with a simple markdown editor and each post automatically gets a cover image.

I also built a mini landing page for every product whose demo-request form goes straight into the admin panel.', '["PHP","SCSS","Alpine.js"]', 'assets/img/media/cover-4.svg', '["assets\/img\/media\/cover-4.svg","assets\/img\/media\/shot-1.svg"]', '', '', '1401', '0', '3', '1', '2026-12-17 02:04:24'),
('5', 'telegram-reminder-bot', 'ربات تلگرام «یادآور»', 'Telegram Reminder Bot', 'ربات یادآور وظایف با زمان‌بندی فارسی و پنل وب', 'Task reminder bot with Persian scheduling and a web panel', 'یادآور یک ربات تلگرام است که به کاربر اجازه می‌دهد یادآورها را با متن فارسی مثل «هر روز ساعت ۸ صبح» تعریف کند.

موتور زمان‌بندی، عبارات فارسی روز و ساعت را تحلیل می‌کند و زمان دقیق را از آن استخراج می‌کند. یادآورها در صف اجرا می‌شوند و در صورت نبود اینترنت کاربر، چند بار تلاش می‌شوند.

یک پنل وب کوچک هم آمار استفاده و پیام‌های خطا را برای نگهداری نشان می‌دهد.', 'Yadavar is a Telegram bot that lets users create reminders with Persian text like «every day at 8 in the morning».

The scheduling engine parses Persian day and time phrases and extracts the exact trigger time. Reminders run through a job queue and are retried a few times if delivery fails.

A small web panel shows usage stats and error messages for maintenance.', '["PHP","Cron","Redis"]', 'assets/img/media/cover-5.svg', '["assets\/img\/media\/cover-5.svg"]', '', 'https://github.com/chessmentop-dot', '1401', '0', '4', '1', '2026-12-17 02:04:24');

-- data: skills
INSERT INTO `skills` (`id`, `category_fa`, `category_en`, `items_json`, `sort_order`) VALUES
('1', 'فرانت‌اند', 'Frontend', '["React","Vue","TypeScript","JavaScript","Alpine.js"]', '0'),
('2', 'بک‌اند', 'Backend', '["PHP","Laravel","Node.js","REST API","WebSockets"]', '1'),
('3', 'پایگاه داده', 'Database', '["MySQL","MariaDB","Redis","SQLite"]', '2'),
('4', 'استایل‌دهی', 'Styling', '["Tailwind CSS","Bootstrap","Sass"]', '3'),
('5', 'DevOps', 'DevOps', '["Docker","Git","Linux","Nginx","cPanel"]', '4'),
('6', 'سایر', 'Also', '["Figma","SEO","Markdown","Accessibility"]', '5');

-- data: experience
INSERT INTO `experience` (`id`, `kind`, `title_fa`, `title_en`, `org_fa`, `org_en`, `period_fa`, `period_en`, `description_fa`, `description_en`, `sort_order`) VALUES
('1', 'work', 'توسعه‌دهنده ارشد وب', 'Senior Web Developer', 'شرکت نمونه‌تک', 'SampleTech Co.', '۱۴۰۲ تاکنون', '2023 - Present', 'رهبری فنی تیم سه‌نفره، طراحی معماری محصولات SaaS و بازسازی سرویس‌های قدیمی.', 'Leading a team of three, designing SaaS architecture and rebuilding legacy services.', '0'),
('2', 'work', 'توسعه‌دهنده فول‌استک', 'Full-stack Developer', 'استودیو دیجیتال نمونه', 'Sample Digital Studio', '۱۴۰۰ تا ۱۴۰۲', '2021 - 2023', 'ساخت فروشگاه‌ها و سامانه‌های سفارشی برای مشتریان و نگهداری آن‌ها.', 'Building custom stores and systems for clients and maintaining them.', '1'),
('3', 'education', 'کارشناسی مهندسی کامپیوتر', 'B.Sc. Computer Engineering', 'دانشگاه تهران', 'University of Tehran', '۱۳۹۶ تا ۱۴۰۰', '2017 - 2021', 'تمرکز بر نرم‌افزار و پایگاه داده.', 'Focus on software and databases.', '2');

-- data: posts
INSERT INTO `posts` (`id`, `slug`, `title_fa`, `title_en`, `excerpt_fa`, `excerpt_en`, `body_fa`, `body_en`, `cover`, `status`, `published_at`, `created_at`) VALUES
('1', 'clean-api-laravel', 'چطور با لاراول یک API تمیز بسازیم', 'How to build a clean API with Laravel', 'ساختار پوشه‌ها، Form Request، منابع API و پاسخ‌های یکدست؛ چیزهایی که یک API را قابل نگهداری می‌کند.', 'Folder structure, Form Requests, API resources and consistent responses; what makes an API maintainable.', '## چرا تمیزی API مهم است؟

وقتی یک API بدون قاعده رشد می‌کند، خیلی زود کدنویسی هر بخش، سبک خودش را پیدا می‌کند و نگهداری‌اش غیرممکن می‌شود. تجربه من این است که اگر از روز اول چند قاعده ساده را رعایت کنیم، بعد از دو سال هم کد قابل فهم می‌ماند.

## ساختار پیشنهادی

- کنترلرها فقط باید درخواست را بگیرند و پاسخ بدهند
- منطق تجاری در سرویس‌ها یا اکشن‌های جدا باشد
- اعتبارسنجی با **Form Request** انجام شود
- خروجی‌ها با **API Resource** یکدست شوند

## پاسخ یکدست

یک قالب ساده برای همه پاسخ‌ها:

```json
{
  "ok": true,
  "data": [],
  "message": ""
}
```

با این قالب، فرانت‌اند می‌داند همیشه کجا داده اصلی و کجا پیام خطا است و دیباگ خیلی ساده‌تر می‌شود.

## جمع‌بندی

تمیزی یک API به پیچیدگی ابزارها ربطی ندارد؛ به ثابت بودن قواعد ربطی دارد. همین چند قاعده ساده، تفاوت بین پروژه‌ای که دو ماه بعد رها می‌شود و پروژه‌ای که دو سال زندگی می‌کند را می‌سازد.', '## Why API cleanliness matters

When an API grows without rules, every part soon develops its own style and maintenance becomes impossible. My experience: if you follow a few simple rules from day one, the code is still readable two years later.

## Suggested structure

- Controllers should only take a request and return a response
- Business logic lives in separate services or actions
- Validation happens in **Form Requests**
- Output is normalized with **API Resources**

## One consistent response

A simple envelope for every response:

```json
{
  "ok": true,
  "data": [],
  "message": ""
}
```

With this envelope the frontend always knows where the payload is and where the error message lives, and debugging becomes much easier.

## Wrap up

API cleanliness is not about fancy tools; it is about consistent rules. These few simple rules are the difference between a project abandoned after two months and a project that lives for two years.', 'assets/img/media/post-1.svg', '1', '2025-09-10 10:00:00', '2026-12-17 02:04:24'),
('2', 'ten-css-tips', '۱۰ نکته CSS که هر توسعه‌دهنده باید بداند', '10 CSS tips every developer should know', 'از Grid و Logical Properties تا Container Query؛ نکات کوتاهی که کیفیت رابط کاربری را جدی بالا می‌برند.', 'From Grid and Logical Properties to Container Queries; short tips that seriously improve UI quality.', '## شروع

این‌ها نکاتی است که در پروژه‌های واقعی بیشترین استفاده را از آن‌ها برده‌ام؛ هر کدام یک خط توضیح دارند و بقیه را کد می‌گوید.

## لیست نکات

1. برای چیدمان دو‌بعدی از **Grid** و برای چیدمان یک‌بعدی از Flexbox استفاده کنید
2. به‌جای left/right از **Logical Properties** مثل `margin-inline-start` استفاده کنید تا راست‌چین‌سازی رایگان شود
3. با `clamp()` سایز فونت واکنش‌گرا بسازید بدون مدیا کوئری
4. **Container Query**‌ها اجازه می‌دهند کامپوننت به جای صفحه، به کانتینر خودش واکنش نشان دهد
5. با `:focus-visible` فقط برای کیبورد حلقه فوکوس بگذارید
6. `aspect-ratio` جای محاسبه‌های پیچیده نسبت تصویر را می‌گیرد
7. برای متن فارسی `font-feature-settings` را دست نزنید مگر بدانید چه می‌کنید
8. انیمیشن‌ها را فقط روی `transform` و `opacity` اجرا کنید
9. با `color-scheme` حالت تیره را به فرم‌های پیش‌فرض هم بدهید
10. هرگز برای فاصله‌ها از مقدار جادویی استفاده نکنید؛ یک مقیاس ثابت تعریف کنید

## جمع‌بندی

CSS ابزار خوبی است؛ فقط باید مثل یک سیستم با آن برخورد کنیم نه مجموعه‌ای از ترفندهای پراکنده.', '## Intro

These are the tips I use most in real projects; each has a one-line explanation and the code says the rest.

## The list

1. Use **Grid** for two-dimensional layout and Flexbox for one-dimensional
2. Instead of left/right use **Logical Properties** like `margin-inline-start` so RTL comes for free
3. Build responsive font sizes with `clamp()` without media queries
4. **Container Queries** let a component respond to its container instead of the viewport
5. Use `:focus-visible` to show focus rings only for keyboard users
6. `aspect-ratio` replaces complicated image-ratio math
7. Do not touch `font-feature-settings` for Persian text unless you know why
8. Animate only `transform` and `opacity`
9. Give default form controls your dark mode with `color-scheme`
10. Never use magic spacing values; define a fixed scale

## Wrap up

CSS is a great tool; you just need to treat it as a system instead of a pile of scattered tricks.', 'assets/img/media/post-2.svg', '1', '2025-11-02 09:30:00', '2026-12-17 02:04:24');

-- data: photos
INSERT INTO `photos` (`id`, `title_fa`, `title_en`, `image`, `sort_order`, `created_at`) VALUES
('1', 'گزارش داشبورد فروش', 'Sales dashboard report', 'assets/img/media/shot-1.svg', '0', '2026-12-17 02:04:24'),
('2', 'نمای موبایل محصولات', 'Mobile product view', 'assets/img/media/shot-2.svg', '1', '2026-12-17 02:04:24'),
('3', 'صفحه پرداخت', 'Checkout page', 'assets/img/media/shot-3.svg', '2', '2026-12-17 02:04:24'),
('4', 'نمودار درآمد ماهانه', 'Monthly revenue chart', 'assets/img/media/shot-4.svg', '3', '2026-12-17 02:04:24'),
('5', 'طرح اولیه رابط کاربری', 'UI wireframe sketch', 'assets/img/media/shot-5.svg', '4', '2026-12-17 02:04:24'),
('6', 'پنل مدیریت سفارش‌ها', 'Orders admin panel', 'assets/img/media/shot-6.svg', '5', '2026-12-17 02:04:24');

-- data: tracks
INSERT INTO `tracks` (`id`, `title_fa`, `title_en`, `artist`, `cover`, `url`, `sort_order`) VALUES
('1', 'آهنگ نمونه یک', 'Sample Song One', 'SoundHelix', 'assets/img/media/music-1.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-1.mp3', '0'),
('2', 'آهنگ نمونه دو', 'Sample Song Two', 'SoundHelix', 'assets/img/media/music-2.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-2.mp3', '1'),
('3', 'آهنگ نمونه سه', 'Sample Song Three', 'SoundHelix', 'assets/img/media/music-3.svg', 'https://www.soundhelix.com/examples/mp3/SoundHelix-Song-3.mp3', '2');

SET FOREIGN_KEY_CHECKS = 1;
-- After import, run install.php to create config.php + admin user.