<?php
/**
 * Custom app icons — catalog of icon slots, upload processing and the
 * site-side icon map consumed by Content::siteData().
 *
 * The admin uploads any image (PNG / JPG / WebP / GIF, or an SVG) from the
 * panel; raster images are automatically converted to a square 512×512 PNG
 * with transparent padding (GD), SVG files are sanitized and kept as vectors.
 * One file is stored per slot under uploads/icons/ and referenced from the
 * `custom_icons` settings key (JSON: {slot: "uploads/icons/slot.ext"}).
 */
declare(strict_types=1);

final class Icons
{
    /** Target size every raster upload is converted to (square, px). */
    public const SIZE = 512;
    /** Extra apple-touch-icon variant generated for the favicon slot. */
    public const APPLE_SIZE = 180;
    /** Max accepted upload size (MB). */
    public const MAX_MB = 5;

    /** Icon slots the admin can customize. */
    public const SLOTS = [
        'finder', 'safari', 'notes', 'blog', 'music', 'photos', 'terminal',
        'vscode', 'contact', 'resume', 'settings', 'mail', 'github', 'telegram',
        'trash', 'folder', 'txt', 'favicon',
    ];

    /** Persian label + where each icon appears on the site. */
    public const META = [
        'finder'   => ['label' => 'Finder',              'where' => 'داک، اسپات‌لایت، خانهٔ موبایل'],
        'safari'   => ['label' => 'Safari (پروژه‌ها)',    'where' => 'داک، خانهٔ موبایل، داک موبایل'],
        'notes'    => ['label' => 'یادداشت‌ها',           'where' => 'داک، خانهٔ موبایل، داک موبایل'],
        'blog'     => ['label' => 'بلاگ',                 'where' => 'داک، خانهٔ موبایل'],
        'music'    => ['label' => 'موسیقی',               'where' => 'داک، خانهٔ موبایل، جلد پخش‌کننده'],
        'photos'   => ['label' => 'گالری عکس',            'where' => 'داک، خانهٔ موبایل'],
        'terminal' => ['label' => 'ترمینال',              'where' => 'داک، خانهٔ موبایل، منوی راست‌کلیک'],
        'vscode'   => ['label' => 'VS Code',              'where' => 'داک، خانهٔ موبایل'],
        'contact'  => ['label' => 'مخاطبین',              'where' => 'داک، خانهٔ موبایل، داک موبایل'],
        'resume'   => ['label' => 'رزومه',                'where' => 'داک، آیکن دسکتاپ، خانهٔ موبایل'],
        'settings' => ['label' => 'تنظیمات',              'where' => 'داک، خانهٔ موبایل، فاوآیکون پنل مدیریت'],
        'mail'     => ['label' => 'ایمیل (فرم تماس)',     'where' => 'داک، خانهٔ موبایل، داک موبایل'],
        'github'   => ['label' => 'GitHub',               'where' => 'داک، خانهٔ موبایل (لینک)'],
        'telegram' => ['label' => 'تلگرام',               'where' => 'داک، خانهٔ موبایل (لینک)'],
        'trash'    => ['label' => 'سطل زباله',            'where' => 'داک، خانهٔ موبایل'],
        'folder'   => ['label' => 'پوشهٔ پروژه‌ها',        'where' => 'آیکن «پوشهٔ پروژه‌ها» روی دسکتاپ'],
        'txt'      => ['label' => 'فایل راهنما (Readme)', 'where' => 'آیکن «فایل راهنما» روی دسکتاپ'],
        'favicon'  => ['label' => 'فاوآیکون مرورگر',      'where' => 'تب مرورگر + آیکن صفحهٔ اصلی موبایل (Apple)'],
    ];

    public static function exists(string $slot): bool
    {
        return in_array($slot, self::SLOTS, true);
    }

    /** slot => relative path (only valid, existing-in-DB entries). */
    public static function all(): array
    {
        $arr = json_decode((string)settings('custom_icons', '[]'), true);
        if (!is_array($arr)) {
            return [];
        }
        $out = [];
        foreach ($arr as $slot => $rel) {
            if (!in_array((string)$slot, self::SLOTS, true) || !is_string($rel)) {
                continue;
            }
            // only files inside uploads/icons/ are trusted
            if (!preg_match('#^uploads/icons/[A-Za-z0-9._-]+$#', $rel) || str_contains($rel, '..')) {
                continue;
            }
            $out[$slot] = $rel;
        }
        return $out;
    }

    /** Map for the frontend: slot => {src, v} (v = mtime, cache-buster). */
    public static function siteMap(): array
    {
        $out = [];
        foreach (self::all() as $slot => $rel) {
            $abs = dirname(__DIR__) . '/' . $rel;
            if (!is_file($abs)) {
                continue;
            }
            $entry = ['src' => $rel, 'v' => (int)filemtime($abs)];
            if ($slot === 'favicon' && is_file(dirname(__DIR__) . '/uploads/icons/favicon-apple.png')) {
                $entry['apple'] = 'uploads/icons/favicon-apple.png';
            }
            $out[$slot] = $entry;
        }
        return $out;
    }

    /**
     * Bundled default icon map for the frontend: slot => URL. PNG renders are
     * preferred when present (iOS-style pack), otherwise the bundled SVG.
     */
    public static function defaultMap(): array
    {
        $out = [];
        $base = dirname(__DIR__) . '/assets/img/apps/';
        foreach (self::SLOTS as $slot) {
            $name = $slot === 'favicon' ? 'finder' : $slot;
            $out[$slot] = 'assets/img/apps/' . $name . (is_file($base . $name . '.png') ? '.png' : '.svg');
        }
        return $out;
    }

    /** Preview URL for the admin panel: custom file if set, else the bundled PNG/SVG. */
    public static function previewUrl(string $slot): string
    {
        $rel = self::all()[$slot] ?? null;
        if ($rel && is_file(dirname(__DIR__) . '/' . $rel)) {
            return url($rel) . '?v=' . (int)filemtime(dirname(__DIR__) . '/' . $rel);
        }
        return url(self::defaultMap()[$slot] ?? ('assets/img/apps/' . ($slot === 'favicon' ? 'finder' : $slot) . '.svg'));
    }

    public static function hasCustom(string $slot): bool
    {
        $rel = self::all()[$slot] ?? null;
        return (bool)($rel && is_file(dirname(__DIR__) . '/' . $rel));
    }

    /** Persist a slot (and delete a previous file with a different extension). */
    private static function setSlot(string $slot, string $rel): void
    {
        $cur = self::all();
        $old = $cur[$slot] ?? null;
        if ($old && $old !== $rel) {
            self::unlinkRel($old);
        }
        $cur[$slot] = $rel;
        setting_set('custom_icons', json_encode($cur, JSON_UNESCAPED_UNICODE));
    }

    /** Remove a custom icon: delete the file and drop the slot from settings. */
    public static function resetSlot(string $slot): void
    {
        if (!self::exists($slot)) {
            return;
        }
        $cur = self::all();
        $old = $cur[$slot] ?? null;
        if ($old) {
            self::unlinkRel($old);
            if ($slot === 'favicon') {
                self::unlinkRel('uploads/icons/favicon-apple.png');
            }
            unset($cur[$slot]);
            setting_set('custom_icons', json_encode($cur, JSON_UNESCAPED_UNICODE));
        }
    }

    private static function unlinkRel(string $rel): void
    {
        $abs = realpath(dirname(__DIR__) . '/' . $rel);
        $root = realpath(dirname(__DIR__) . '/uploads');
        if ($abs && $root && str_starts_with($abs, $root . DIRECTORY_SEPARATOR)) {
            @unlink($abs);
        }
    }

    private static function iconsDir(): ?string
    {
        $dir = dirname(__DIR__) . '/uploads/icons';
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return null;
        }
        return is_writable($dir) ? $dir : null;
    }

    /**
     * Validate + convert + store one upload. Returns [ok, message] — the
     * message is Persian and shown as an admin flash.
     */
    public static function processUpload(string $slot, array $file): array
    {
        if (!self::exists($slot)) {
            return [false, 'آیکن مورد نظر شناخته نشد.'];
        }
        if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return [false, 'فایلی انتخاب نشده بود یا آپلود ناقص ماند.'];
        }
        if (!is_uploaded_file($file['tmp_name'] ?? '')) {
            return [false, 'فایل آپلودی معتبر نیست.'];
        }
        if (((int)($file['size'] ?? 0)) > self::MAX_MB * 1048576) {
            return [false, 'حجم فایل بیش از ' . self::MAX_MB . ' مگابایت است.'];
        }
        $dir = self::iconsDir();
        if ($dir === null) {
            return [false, 'پوشهٔ uploads/icons قابل نوشتن نیست — دسترسی فایل (permission) را در هاست بررسی کنید.'];
        }

        $data = @file_get_contents($file['tmp_name']);
        if ($data === false || $data === '') {
            return [false, 'خواندن فایل ناموفق بود.'];
        }

        // SVG? (sniff by content too — finfo is not always certain for SVG)
        $head = substr(ltrim($data), 0, 400);
        if (str_contains(strtolower($head), '<svg')) {
            $svg = self::sanitizeSvg($data);
            if ($svg === null) {
                return [false, 'فایل SVG معتبر نیست یا محتوای امنیتیِ ممنوع (اسکریپت) دارد.'];
            }
            $rel = 'uploads/icons/' . $slot . '.svg';
            if (@file_put_contents($dir . '/' . basename($rel), $svg) === false) {
                return [false, 'ذخیرهٔ فایل روی دیسک ناموفق بود.'];
            }
            self::setSlot($slot, $rel);
            return [true, 'آیکن «' . self::META[$slot]['label'] . '» به‌صورت SVG ذخیره شد (وکتور، بدون تغییر ابعاد).'];
        }

        if (!function_exists('imagecreatetruecolor')) {
            return [false, 'کتابخانهٔ GD روی سرور فعال نیست؛ از منوی cPanel → Select PHP Version → Extensions آن را فعال کنید یا فایل SVG آپلود کنید.'];
        }

        $mime = (string)((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) ?: '');
        if (!in_array($mime, ['image/png', 'image/jpeg', 'image/webp', 'image/gif'], true)) {
            return [false, 'فرمت پشتیبانی نمی‌شود (' . $mime . '). فرمت‌های مجاز: PNG، JPG، WebP، GIF و SVG.'];
        }
        $src = @imagecreatefromstring($data);
        if (!$src) {
            return [false, 'تصویر قابل خواندن نبود — فایل احتمالاً خراب است.'];
        }

        $rel = 'uploads/icons/' . $slot . '.png';
        $path = $dir . '/' . basename($rel);
        if (!self::writeSquarePng($src, $path, self::SIZE)) {
            imagedestroy($src);
            return [false, 'تبدیل تصویر ناموفق بود.'];
        }
        imagedestroy($src);

        if ($slot === 'favicon') {
            $apple = @imagecreatefromstring((string)@file_get_contents($path));
            if ($apple) {
                self::writeSquarePng($apple, $dir . '/favicon-apple.png', self::APPLE_SIZE);
                imagedestroy($apple);
            }
        }

        self::setSlot($slot, $rel);
        $extra = $slot === 'favicon' ? ' + نسخهٔ ' . self::APPLE_SIZE . '×' . self::APPLE_SIZE . ' برای Apple' : '';
        return [true, 'آیکن «' . self::META[$slot]['label'] . '» آپلود و خودکار به ' . self::SIZE . '×' . self::SIZE . ' PNG تبدیل شد' . $extra . '.'];
    }

    /** Center the source image on a transparent SIZE×SIZE canvas (contain). */
    private static function writeSquarePng($src, string $path, int $size): bool
    {
        $w = imagesx($src);
        $h = imagesy($src);
        if ($w < 1 || $h < 1) {
            return false;
        }
        $scale = min($size / $w, $size / $h);
        $nw = max(1, (int)round($w * $scale));
        $nh = max(1, (int)round($h * $scale));
        $dst = imagecreatetruecolor($size, $size);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefilledrectangle($dst, 0, 0, $size, $size, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagealphablending($dst, true);
        $ok = imagecopyresampled($dst, $src, (int)(($size - $nw) / 2), (int)(($size - $nh) / 2), 0, 0, $nw, $nh, $w, $h)
            && imagepng($dst, $path, 6);
        imagedestroy($dst);
        return $ok;
    }

    /**
     * Minimal SVG hardening for admin uploads: XML must parse, root must be
     * <svg>, and <script>/event-handler/javascript: content is stripped so the
     * file can be served from uploads/ without script execution.
     */
    private static function sanitizeSvg(string $data): ?string
    {
        if (!class_exists('DOMDocument')) {
            $d = preg_replace('#<script\b[^>]*>[\s\S]*?</script>#i', '', $data) ?? '';
            $d = preg_replace('#<script\b[^>]*/?>#i', '', $d) ?? '';
            return stripos($d, '<script') === false ? $d : null;
        }
        libxml_use_internal_errors(true);
        $dom = new DOMDocument();
        if (!$dom->loadXML($data, LIBXML_NONET | LIBXML_COMPACT)) {
            return null;
        }
        $root = $dom->documentElement;
        if (!$root || strtolower($root->tagName) !== 'svg') {
            return null;
        }
        foreach (['script', 'foreignObject', 'iframe', 'embed', 'object'] as $tag) {
            $nodes = [];
            foreach ($dom->getElementsByTagName($tag) as $n) {
                $nodes[] = $n;
            }
            foreach ($nodes as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        foreach (iterator_to_array($dom->getElementsByTagName('*')) as $el) {
            if (!$el instanceof DOMElement) {
                continue;
            }
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->name);
                $val = strtolower(trim($attr->nodeValue));
                if (str_starts_with($name, 'on') || str_contains($val, 'javascript:')) {
                    $el->removeAttribute($attr->name);
                }
            }
        }
        return (string)$dom->saveXML();
    }
}
