# فرمت ایمپورت / اکسپورت محتوا (JSON)

از بخش **پنل مدیریت → ایمپورت / اکسپورت** می‌توانید کل محتوای سایت را به‌صورت یک فایل JSON خروجی بگیرید یا محتوایی از بیرون وارد کنید. این صفحه فرمت دقیق فایل را مستند می‌کند تا هر کس (یا هر ابزاری) بتواند فایل سازگار تولید کند.

---

## قواعد کلی

1. فایل باید **UTF-8** و JSON معتبر باشد.
2. کلید `_format` **الزامی** است و باید دقیقاً برابر `"macportfo.export"` باشد؛ در غیر این صورت ایمپورت رد می‌شود.
3. هر فیلد متنی یک جفت `..._fa` و `..._en` دارد (دوزبانه). اگر یکی خالی باشد، سایت به‌صورت خودکار از دیگری استفاده می‌کند.
4. تصاویر **به‌صورت فایل منتقل نمی‌شوند**؛ فقط مسیرشان در JSON ذخیره می‌شود. سه حالت مسیر مجاز است:
   - مسیر داخل سایت: `assets/img/media/cover-1.svg` یا `uploads/projects/xxx.jpg`
   - آدرس کامل بیرونی: `https://example.com/image.jpg`
5. متن توضیحات و نوشته‌ها از **مارک‌داون ساده** پشتیبانی می‌کنند: `## تیتر`، `**بولد**`، `*ایتالیک*`، `` `کد` ``، بلوک ``` ``` ```، لیست با `-` یا `1.`، نقل‌قول با `>`، لینک `[متن](https://...)`

## قالب فایل

```json
{
  "_format": "macportfo.export",
  "_version": 2,
  "_exported_at": "2026-12-17T09:30:00+03:30",

  "profile":   { },
  "projects":  [ ],
  "skills":    [ ],
  "experience":[ ],
  "posts":     [ ],
  "photos":    [ ],
  "tracks":    [ ],
  "desktop":   { },
  "files":     [ ]
}
```

هر بخش می‌تواند در فایل حذف شود — در آن صورت بخش مربوطه دست‌نخورده می‌ماند (به‌جز حالت «جایگزینی» که آن بخش را خالی می‌کند).

---

## 1) `profile` — درباره من

| کلید | نوع | توضیح |
|---|---|---|
| `name_fa` / `name_en` | string | نام کامل |
| `initials` | string | حروف اول برای آواتار پیش‌فرض (مثل `AR`) |
| `role_fa` / `role_en` | string | عنوان شغلی |
| `headline_fa` / `headline_en` | string | هدلاین (زیر عنوان صفحه) |
| `location_fa` / `location_en` | string | موقعیت مکانی |
| `email` | string | ایمیل |
| `phone` | string | تلفن |
| `website` | string | وب‌سایت |
| `availability_fa` / `availability_en` | string | وضعیت آماده‌به‌کاری |
| `education_fa` / `education_en` | string | مدرک تحصیلی |
| `university_fa` / `university_en` | string | دانشگاه/موسسه |
| `summary_fa` / `summary_en` | string | متن درباره من — **هر پاراگراف با `\n\n` جدا شود** |
| `focus_fa` / `focus_en` | string | تمرکز فعلی — **هر مورد با `\n` (یک خط)** |
| `motto_fa` / `motto_en` | string | شعار |
| `avatar` | string | مسیر تصویر پروفایل |
| `resume_pdf` | string | مسیر فایل رزومه PDF |
| `fun_facts_fa` / `fun_facts_en` | string | حقایق جالب — هر مورد یک خط |
| `socials` | array | شبکه‌های اجتماعی — هر آیتم: `{"id","label","handle","href"}` |

## 2) `projects` — پروژه‌ها

| کلید | نوع | توضیح |
|---|---|---|
| `slug` | string | شناسه یکتا در URL (لاتین/عدد/خط تیره). اگر تکراری باشد در ادغام نادیده گرفته می‌شود |
| `title_fa` / `title_en` | string | عنوان (حداقل یکی الزامی) |
| `summary_fa` / `summary_en` | string | خلاصه کوتاه (کارت پروژه) |
| `description_fa` / `description_en` | string | توضیح کامل — مارک‌داون |
| `tags` | string[] | برچسب‌ها: `["PHP", "MySQL"]` |
| `cover` | string | مسیر تصویر کاور |
| `images` | string[] | مسیر عکس‌های گالری |
| `live_url` | string | لینک دموی زنده |
| `repo_url` | string | لینک سورس‌کد |
| `year` | string | سال (مثلاً `1403`) |
| `featured` | 0 یا 1 | پروژه ویژه |
| `status` | 0 یا 1 | نمایش در سایت |

## 3) `skills` — دسته‌های مهارت

```json
[
  { "category_fa": "بک‌اند", "category_en": "Backend", "items": ["PHP", "Laravel", "MySQL"] }
]
```

## 4) `experience` — سوابق کاری و تحصیلی

```json
[
  {
    "kind": "work",            // یا "education"
    "title_fa": "توسعه‌دهنده وب", "title_en": "Web Developer",
    "org_fa": "شرکت نمونه",     "org_en": "Sample Co.",
    "period_fa": "۱۴۰۲ تاکنون", "period_en": "2023 - Present",
    "description_fa": "…",      "description_en": "…"
  }
]
```

## 5) `posts` — نوشته‌های بلاگ

| کلید | نوع | توضیح |
|---|---|---|
| `slug` | string | یکتا |
| `title_fa` / `title_en` | string | عنوان |
| `excerpt_fa` / `excerpt_en` | string | خلاصه |
| `body_fa` / `body_en` | string | متن کامل — مارک‌داون |
| `cover` | string | کاور |
| `status` | 0 یا 1 | انتشار |
| `published_at` | string | `YYYY-MM-DD HH:MM:SS` |

## 6) `photos` — گالری

```json
[ { "title_fa": "گزارش داشبورد", "title_en": "Dashboard report", "image": "assets/img/media/shot-1.svg" } ]
```

## 7) `tracks` — آهنگ‌ها

```json
[
  {
    "title_fa": "آهنگ نمونه", "title_en": "Sample Song",
    "artist": "SoundHelix",
    "cover": "assets/img/media/music-1.svg",
    "url": "https://example.com/song.mp3"   // یا مسیر uploads/music/xxx.mp3
  }
]
```

## 8) `desktop` — ویجت‌ها، چیدمان داک و فایل‌های دسکتاپ

این بخش در نسخهٔ ۲ فرمت اضافه شده است. در صفحهٔ ایمپورت/اکسپورت، فرم «ایمپورت بخش دسکتاپ» فقط همین بخش و `files` را اعمال می‌کند.

| کلید | نوع | توضیح |
|---|---|---|
| `hero_title_fa` / `hero_title_en` | string | عنوان کادر خوش‌آمد روی دسکتاپ |
| `hero_text_fa` / `hero_text_en` | string | متن کادر خوش‌آمد |
| `hero_name_fa` / `hero_name_en` | string | نام داخل کادر معرفی |
| `hero_welcome_fa` / `hero_welcome_en` | string | متن خوش‌آمد کادر معرفی |
| `hero_skills_fa` / `hero_skills_en` | string | فهرست توانایی‌ها — هر مورد یک خط (تیک سبز) |
| `layout_dock` | string[] | چیدمان Dock دسکتاپ — آیکن‌ها به ترتیب؛ `"\|"` = جداکننده |
| `layout_mobile_home` | string[] | آیکن‌های صفحهٔ اصلی موبایل |
| `layout_mobile_dock` | string[] | داک پایین صفحهٔ موبایل |
| `layout_desktop_icons` | string[] | آیکن‌های روی پس‌زمینهٔ دسکتاپ؛ مقادیر ویژه: `projects`، `readme`، `resume` |

شناسه‌های مجاز برنامه‌ها: `finder, safari, notes, blog, music, photos, terminal, vscode, contact, resume, settings, mail, github, telegram, trash`

## 9) `files` — پوشه‌ها و یادداشت‌های Finder

همان پوشه‌ها/یادداشت‌هایی که در پنل → «فایل‌ها و پوشه‌ها» می‌سازید و داخل Finder → Documents نمایش داده می‌شوند:

```json
[
  { "id": 1, "parent_id": null, "kind": "folder", "title_fa": "پروژه‌های شخصی", "title_en": "Personal Projects", "body_fa": "", "body_en": "" },
  { "id": 2, "parent_id": 1,    "kind": "note",   "title_fa": "ایده‌ها", "title_en": "ideas.txt", "body_fa": "متن یادداشت", "body_en": "Note body" }
]
```

ایمپورت این بخش همیشه کل جدول را جایگزین می‌کند (فایل‌های دسکتاپ کم‌حجم و ترتیب‌پذیرند).

---

## حالت‌های ایمپورت

| حالت | رفتار |
|---|---|
| **ادغام (merge)** | پروژه‌ها و نوشته‌ها فقط وقتی اضافه می‌شوند که slug تکراری نباشد؛ مهارت‌ها کامل جایگزین می‌شوند؛ بقیه بخش‌ها اضافه می‌شوند |
| **جایگزینی (replace)** | محتوای فعلی هر بخشی که در فایل آمده، حذف و با فایل جایگزین می‌شود |

> ایمپورت داخل تراکنش انجام می‌شود؛ اگر خطایی پیش بیاید هیچ تغییری اعمال نمی‌شود و پیام خطا نمایش داده می‌شود.

## چطور فایل درست ساختم؟

**ساده‌ترین راه:** از پنل خود سایت یک خروجی بگیرید (دکمه «دانلود خروجی JSON»)، آن را ویرایش کنید و دوباره ایمپورت کنید. ساختار فایل خروجی دقیقاً همان چیزی است که ایمپورت انتظار دارد.

**یا:** دکمه «دانلود قالب نمونه JSON» در پنل، یک فایل خالی‌شده با تمام کلیدها می‌دهد — کافی است مقادیر را پر کنید.

## مثال کامل حداقلی

```json
{
  "_format": "macportfo.export",
  "_version": 2,
  "profile": {
    "name_fa": "سارا محمدی", "name_en": "Sara Mohammadi",
    "initials": "SM",
    "role_fa": "طراح محصول", "role_en": "Product Designer",
    "email": "sara@example.com",
    "summary_fa": "پاراگراف اول درباره من.\n\nپاراگراف دوم.",
    "focus_fa": "طراحی محصول\nتحقیق کاربر",
    "socials": [
      { "id": "github", "label": "GitHub", "handle": "@sara", "href": "https://github.com/sara" }
    ]
  },
  "projects": [
    {
      "slug": "portfolio-redesign",
      "title_fa": "بازطراحی پرتفولیو", "title_en": "Portfolio Redesign",
      "summary_fa": "طراحی مجدد سایت شخصی", "summary_en": "Personal site redesign",
      "description_fa": "## اهداف\n\n- سادگی\n- سرعت",
      "tags": ["Figma", "CSS"],
      "cover": "assets/img/media/cover-1.svg",
      "images": ["assets/img/media/shot-1.svg"],
      "year": "1403", "featured": 1, "status": 1
    }
  ]
}
```

این فایل فقط پروفایل و پروژه‌ها را عوض می‌کند و به بقیه بخش‌ها دست نمی‌زند.
