<?php
declare(strict_types=1);

/*
 * Bahar Aflatoonian — lightweight admin (no database).
 * Edits the static site's own files: data/bootstrap.json, data/articles/<id>.json and images/.
 * Private state (password hash, messages, backups, login attempts) lives in admin/_private/,
 * which .htaccess keeps off the web.
 */

if (!defined('BAHAR_ADMIN')) {
    http_response_code(403);
    exit;
}

const SITE_ROOT   = __DIR__ . '/..';
const DATA_FILE   = SITE_ROOT . '/data/bootstrap.json';
const ARTICLE_DIR = SITE_ROOT . '/data/articles';
const IMAGE_DIR   = SITE_ROOT . '/images';
const PRIVATE_DIR = __DIR__ . '/_private';
const BACKUP_DIR  = PRIVATE_DIR . '/backups';

// Private files are .php files that stop at their first line when requested over the web, so they stay
// unreadable even on a server that ignores .htaccess. read_json()/write_json() add and strip this line.
const PRIVATE_GUARD = "<?php http_response_code(404); exit; ?>\n";

/** Shown in the panel and in admin/version.txt, to check which version is on the host. */
const PANEL_VERSION = '1.3';

const MAX_IMAGE_MB = 20;
const LARGE_WIDTH  = 2400;
const THUMB_WIDTH  = 480;

/** Writing kinds (admin labels). */
const KINDS = ['press' => 'مطبوعات (دربارهٔ هنرمند)', 'essay' => 'مقاله / نوشتهٔ هنرمند', 'interview' => 'گفت‌وگو'];

/** Biography list sections: [admin label, site heading en, site heading fa]. */
const BIO_SECTIONS = ['education' => ['تحصیلات و تدریس', 'Education & teaching', 'تحصیلات و تدریس'],
                      'awards' => ['جوایز', 'Selected awards', 'جوایز منتخب'],
                      'collections' => ['مجموعه‌ها / نمایشگاه‌ها', 'Public collections', 'مجموعه‌های عمومی']];

/** Home slideshow options. */
const SLIDE_RATIOS = ['full' => 'تمام صفحه (هر اندازه‌ای که صفحه دارد)', '3:2' => '۳:۲ (افقی، مثل عکس دوربین)', '16:9' => '۱۶:۹ (افقی پهن)',
                      '4:3' => '۴:۳ (افقی)', '1:1' => '۱:۱ (مربع)', '4:5' => '۴:۵ (عمودی، مثل اینستاگرام)', '2:3' => '۲:۳ (عمودی)'];
const SLIDE_FITS = ['contain' => 'کامل — کل عکس دیده شود، بدون برش', 'cover' => 'پرکردن قاب — قاب پر شود، لبه‌ها بریده می‌شوند'];
const SLIDE_FOCUS = ['' => 'وسط', 'top' => 'بالا', 'bottom' => 'پایین', 'left' => 'چپ', 'right' => 'راست'];

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Tehran');

// ------------------------------------------------------------------ small helpers

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fa_digits(string $s): string
{
    return strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

/** Persian/Arabic digits → ASCII. */
function en_digits(string $s): string
{
    return strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
                      '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
}

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : $default;
}

/** {en, fa} from two form fields "<name>_en" and "<name>_fa"; empty text becomes null. */
function post_pair(string $name): array
{
    $en = post($name . '_en');
    $fa = post($name . '_fa');
    return ['en' => $en === '' ? null : $en, 'fa' => $fa === '' ? null : $fa];
}

function pair_text(?array $p, string $lang): string
{
    return (string)($p[$lang] ?? '');
}

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

// ------------------------------------------------------------------ files

function ensure_private(): void
{
    foreach ([PRIVATE_DIR, BACKUP_DIR] as $d) {
        if (!is_dir($d) && !@mkdir($d, 0750, true) && !is_dir($d)) {
            throw new RuntimeException('پوشهٔ admin/_private ساخته نشد. دسترسی نوشتن پوشهٔ admin را بررسی کنید.');
        }
    }
    $ht = PRIVATE_DIR . '/.htaccess';
    if (!is_file($ht)) {
        @file_put_contents($ht, "Require all denied\n");
    }
}

function read_json(string $file, mixed $default = null): mixed
{
    if (!is_file($file)) {
        return $default;
    }
    $raw = (string)file_get_contents($file);
    if (str_starts_with($raw, PRIVATE_GUARD)) {
        $raw = substr($raw, strlen(PRIVATE_GUARD));
    }
    $data = json_decode($raw, true);
    return $data === null ? $default : $data;
}

/** Write JSON atomically (temp file + rename) so the site never sees a half-written file. */
function write_json(string $file, mixed $data): void
{
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    if ($json === false) {
        throw new RuntimeException('ذخیره نشد: داده قابل تبدیل به JSON نیست.');
    }
    if (str_ends_with($file, '.php')) {
        $json = PRIVATE_GUARD . $json;
    }
    $tmp = $file . '.tmp-' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $json, LOCK_EX) === false || !@rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('ذخیره نشد. دسترسی نوشتن فایل ' . basename($file) . ' را بررسی کنید.');
    }
}

// ------------------------------------------------------------------ content store

function load_site(): array
{
    $d = read_json(DATA_FILE);
    if (!is_array($d) || !isset($d['series'])) {
        throw new RuntimeException('فایل data/bootstrap.json پیدا نشد یا خراب است. از بخش «نسخه‌های پشتیبان» آخرین نسخه را برگردانید.');
    }
    return $d;
}

/** Back up the current file, recompute derived fields and save. */
function save_site(array $d): void
{
    ensure_private();
    if (is_file(DATA_FILE)) {
        write_json(BACKUP_DIR . '/bootstrap-' . date('Ymd-His') . '-' . bin2hex(random_bytes(2)) . '.php', read_json(DATA_FILE));
        $old = glob(BACKUP_DIR . '/bootstrap-*.php') ?: [];
        sort($old);
        foreach (array_slice($old, 0, max(0, count($old) - 40)) as $f) {
            @unlink($f);
        }
    }
    write_json(DATA_FILE, normalize($d));
}

function next_id(array $items): int
{
    $max = 0;
    foreach ($items as $it) {
        $max = max($max, (int)($it['id'] ?? 0));
    }
    return $max + 1;
}

function all_photos(array $d): array
{
    $out = [];
    foreach ($d['series'] as $s) {
        foreach ($s['photos'] as $p) {
            $out[] = $p;
        }
    }
    return $out;
}

function find_series_index(array $d, string $slug): ?int
{
    foreach ($d['series'] as $i => $s) {
        if ($s['slug'] === $slug) {
            return $i;
        }
    }
    return null;
}

/**
 * Recompute everything the front end derives: photo index, plate numbers and labels, cover, counts,
 * previous/next series, home slides, article flags, bio/contact copies of site fields.
 */
function normalize(array $d): array
{
    $n = count($d['series']);
    foreach ($d['series'] as $i => &$s) {
        $s['id'] = $s['id'] ?? ($i + 1);
        $s['palette'] = $s['palette'] ?? 'warm';
        foreach ($s['photos'] as $j => &$p) {
            $p['index'] = $j;
            $p['plate_no'] = $j + 1;
            $num = str_pad((string)($j + 1), 2, '0', STR_PAD_LEFT);
            $p['plate'] = ['en' => 'Plate ' . $num, 'fa' => 'قاب ' . fa_digits($num)];
            $p['placeholder'] = $p['image_url'] ? null : ['palette' => $s['palette'], 'index' => $j];
            $p['place'] = $p['place'] ?? ['en' => null, 'fa' => null];
            $p['caption'] = $p['caption'] ?? ['en' => null, 'fa' => null];
        }
        unset($p);
        $s['photo_count'] = count($s['photos']);
        $s['cover'] = $s['photos'][0] ?? null;
    }
    unset($s);
    foreach ($d['series'] as $i => &$s) {
        $prev = $d['series'][($i - 1 + $n) % $n];
        $next = $d['series'][($i + 1) % $n];
        $s['prev'] = ['slug' => $prev['slug'], 'title' => $prev['title']];
        $s['next'] = ['slug' => $next['slug'], 'title' => $next['title']];
    }
    unset($s);

    // Home slides are stored by photo id; rebuild them from the current photos.
    $byId = [];
    foreach ($d['series'] as $s) {
        foreach ($s['photos'] as $p) {
            $byId[$p['id']] = ['photo' => $p, 'series' => $s];
        }
    }
    $slides = [];
    foreach ($d['home'] ?? [] as $sl) {
        $pid = (int)($sl['photo']['id'] ?? 0);
        if (isset($byId[$pid])) {
            $slides[] = ['series_slug' => $byId[$pid]['series']['slug'], 'series_title' => $byId[$pid]['series']['title'],
                         'year' => $byId[$pid]['series']['year'], 'photo' => $byId[$pid]['photo'],
                         'fit' => in_array($sl['fit'] ?? null, ['cover', 'contain'], true) ? $sl['fit'] : null,
                         'focus' => in_array($sl['focus'] ?? null, ['top', 'bottom', 'left', 'right'], true) ? $sl['focus'] : null];
        }
    }
    $d['home'] = $slides;

    foreach ($d['articles'] as &$a) {
        $body = read_json(ARTICLE_DIR . '/' . (int)$a['id'] . '.json', []);
        $a['readable'] = !empty($body['body']['en']) || !empty($body['body']['fa']);
    }
    unset($a);

    // News: newest year first.
    usort($d['news']['years'], static fn($a, $b) => $b['year'] <=> $a['year']);

    $d['bio']['name'] = $d['site']['name'];
    $d['bio']['portrait_caption'] = $d['site']['texts']['portrait_caption'] ?? ['en' => null, 'fa' => null];
    $handle = ltrim((string)($d['site']['instagram'] ?? ''), '@');
    $d['site']['instagram'] = $handle !== '' ? '@' . $handle : null;
    $d['site']['instagram_url'] = $handle !== '' ? 'https://www.instagram.com/' . rawurlencode($handle) . '/' : null;
    $d['contact']['instagram'] = $d['site']['instagram'];
    return $d;
}

// ------------------------------------------------------------------ auth

function auth_file(): string
{
    return PRIVATE_DIR . '/auth.php';
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('bahar_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/admin/'), '/\\') . '/',
        'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (isset($_SESSION['last']) && time() - $_SESSION['last'] > 7200) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last'] = time();
}

function logged_in(): bool
{
    start_session();
    return !empty($_SESSION['admin']);
}

function csrf_token(): string
{
    start_session();
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(24));
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    start_session();
    $sent = (string)($_POST['_csrf'] ?? '');
    if ($sent === '' || !hash_equals((string)($_SESSION['csrf'] ?? ''), $sent)) {
        http_response_code(419);
        exit('صفحه منقضی شده است. برگردید، صفحه را دوباره باز کنید و دوباره امتحان کنید.');
    }
}

/** Simple file-based counter, per key, over a time window. */
function rate_hit(string $key, int $max, int $window, bool $count = true): bool
{
    ensure_private();
    $file = PRIVATE_DIR . '/ratelimit.php';
    $fh = fopen($file, 'c+');
    if (!$fh) {
        return true;
    }
    flock($fh, LOCK_EX);
    $raw = (string)stream_get_contents($fh);
    $all = json_decode(str_starts_with($raw, PRIVATE_GUARD) ? substr($raw, strlen(PRIVATE_GUARD)) : $raw, true) ?: [];
    $now = time();
    foreach ($all as $k => $v) {
        if ($v['t'] < $now - 86400) {
            unset($all[$k]);
        }
    }
    $entry = $all[$key] ?? ['n' => 0, 't' => $now];
    if ($entry['t'] < $now - $window) {
        $entry = ['n' => 0, 't' => $now];
    }
    if ($count) {
        $entry['n']++;
        $all[$key] = $entry;
        ftruncate($fh, 0);
        rewind($fh);
        fwrite($fh, PRIVATE_GUARD . json_encode($all));
    }
    flock($fh, LOCK_UN);
    fclose($fh);
    return $entry['n'] <= $max;
}

function rate_clear(string $key): void
{
    $file = PRIVATE_DIR . '/ratelimit.php';
    $all = read_json($file, []);
    unset($all[$key]);
    @file_put_contents($file, PRIVATE_GUARD . json_encode($all), LOCK_EX);
}

// ------------------------------------------------------------------ images

/**
 * Store an uploaded image in images/: re-encoded as JPEG (this also removes EXIF data such as the GPS
 * location), at most LARGE_WIDTH wide, plus a THUMB_WIDTH thumbnail.
 * @return array{image_url:string, thumb_url:string, width:int, height:int}
 */
function store_upload(array $file, string $prefix): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('حجم این عکس از سقف آپلود هاست (' . ini_get('upload_max_filesize') . ') بیشتر است. عکس را کوچک‌تر کنید، یا در cPanel ← Select PHP Version ← Options مقدار upload_max_filesize را 32M کنید.');
    }
    $why = [
        UPLOAD_ERR_PARTIAL    => 'فایل نیمه‌کاره رسید (اینترنت قطع شد؟). دوباره امتحان کنید.',
        UPLOAD_ERR_NO_FILE    => 'هیچ فایلی انتخاب نشده بود.',
        UPLOAD_ERR_NO_TMP_DIR => 'پوشهٔ موقت آپلود روی هاست وجود ندارد؛ به پشتیبانی هاست بگویید «upload_tmp_dir تنظیم نیست».',
        UPLOAD_ERR_CANT_WRITE => 'هاست نتوانست فایل را روی دیسک بنویسد (فضای هاست پر است؟).',
        UPLOAD_ERR_EXTENSION  => 'یک افزونهٔ PHP روی هاست جلوی آپلود را گرفت؛ به پشتیبانی هاست اطلاع دهید.',
    ];
    if ($err !== UPLOAD_ERR_OK) {
        throw new RuntimeException('آپلود «' . ($file['name'] ?? '') . '» انجام نشد: ' . ($why[$err] ?? 'کد خطای ' . (int)$err));
    }
    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('آپلود انجام نشد: فایل موقت پیدا نشد.');
    }
    if ($file['size'] > MAX_IMAGE_MB * 1048576) {
        throw new RuntimeException('حجم عکس بیشتر از ' . MAX_IMAGE_MB . ' مگابایت است.');
    }
    if (!function_exists('imagecreatefromjpeg')) {
        throw new RuntimeException('افزونهٔ GD روی هاست فعال نیست (cPanel ← Select PHP Version ← Extensions ← gd).');
    }
    $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    // A decoded photo takes ~4 bytes per pixel (a 12-megapixel phone photo ≈ 50 MB), and the host's
    // memory_limit is often 128 MB. Raise it for this request and refuse cleanly if that isn't possible.
    $size = @getimagesize($file['tmp_name']);
    if ($size) {
        $need = (int)($size[0] * $size[1] * 4 * 1.7) + 48 * 1048576;
        if (memory_bytes() < $need) {
            @ini_set('memory_limit', (string)max(512 * 1048576, $need + 64 * 1048576));
        }
        if (memory_bytes() < $need) {
            throw new RuntimeException('این عکس برای حافظهٔ هاست خیلی بزرگ است (' . fa_digits((string)$size[0]) . '×' . fa_digits((string)$size[1])
                . ' پیکسل). عکس را قبل از آپلود کوچک‌تر کنید (مثلاً عرض ۲۵۰۰ پیکسل) یا از هاست بخواهید memory_limit را ۲۵۶M یا بیشتر کنند.');
        }
    }
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'image/png'  => @imagecreatefrompng($file['tmp_name']),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
        default      => false,
    };
    if (!$src) {
        throw new RuntimeException('فقط عکس JPEG، PNG یا WebP قبول می‌شود.');
    }
    // Shrink first (frees the full-size bitmap), then rotate and flatten the smaller copy: far less memory.
    $o = ($mime === 'image/jpeg' && function_exists('exif_read_data')) ? (int)(@exif_read_data($file['tmp_name'])['Orientation'] ?? 1) : 1;
    $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    $limit = $angle === 90 || $angle === -90 ? (int)round(LARGE_WIDTH * imagesx($src) / max(1, imagesy($src))) : LARGE_WIDTH;
    $large = fit_width($src, min($limit, LARGE_WIDTH * 2));
    unset($src);
    if ($angle && ($r = imagerotate($large, $angle, 0))) {
        $large = $r;
    }
    $large = fit_width($large, LARGE_WIDTH);
    if ($mime !== 'image/jpeg') {
        // Flatten transparency onto white so PNG/WebP look right as JPEG.
        $flat = imagecreatetruecolor(imagesx($large), imagesy($large));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $large, 0, 0, 0, 0, imagesx($large), imagesy($large));
        $large = $flat;
        unset($flat);
    }
    $thumb = fit_width($large, THUMB_WIDTH);
    $base = preg_replace('/[^a-z0-9-]/', '', strtolower($prefix)) . '-' . bin2hex(random_bytes(4));
    if (!is_dir(IMAGE_DIR)) {
        @mkdir(IMAGE_DIR, 0755, true);
    }
    if (!imagejpeg($large, IMAGE_DIR . '/' . $base . '.jpg', 88) || !imagejpeg($thumb, IMAGE_DIR . '/' . $base . '-thumb.jpg', 85)) {
        throw new RuntimeException('عکس ذخیره نشد. دسترسی نوشتن پوشهٔ images را بررسی کنید.');
    }
    return ['image_url' => 'images/' . $base . '.jpg', 'thumb_url' => 'images/' . $base . '-thumb.jpg',
            'width' => imagesx($large), 'height' => imagesy($large)];
}

/** An ini size such as "128M" in bytes; PHP_INT_MAX for unlimited. */
function ini_bytes(string $key): int
{
    $v = trim((string)ini_get($key));
    if ($v === '' || $v === '-1') {
        return PHP_INT_MAX;
    }
    $n = (int)$v;
    return match (strtolower(substr($v, -1))) { 'g' => $n << 30, 'm' => $n << 20, 'k' => $n << 10, default => $n };
}

function memory_bytes(): int
{
    return ini_bytes('memory_limit');
}

/** Problems with the host that stop the panel from saving; [] when all is well. */
function host_problems(): array
{
    $p = [];
    $paths = ['data/bootstrap.json' => DATA_FILE, 'data' => SITE_ROOT . '/data', 'data/articles' => ARTICLE_DIR, 'images' => IMAGE_DIR, 'admin/_private' => PRIVATE_DIR];
    foreach ($paths as $label => $path) {
        if (file_exists($path) && !is_writable($path)) {
            $p[] = 'PHP اجازهٔ نوشتن در «' . $label . '» را ندارد. در File Manager روی آن راست‌کلیک ← Change Permissions: پوشه‌ها 755 و فایل‌ها 644.';
        }
    }
    if (!function_exists('imagecreatefromjpeg')) {
        $p[] = 'افزونهٔ GD روی هاست فعال نیست؛ آپلود عکس کار نمی‌کند (cPanel ← Select PHP Version ← Extensions ← gd).';
    }
    $up = (string)ini_get('upload_max_filesize');
    if (ini_bytes('upload_max_filesize') < 8 << 20 || ini_bytes('post_max_size') < 8 << 20) {
        $p[] = 'سقف حجم آپلود هاست ' . $up . ' (کل فرم: ' . ini_get('post_max_size') . ') است؛ عکس‌های بزرگ‌تر آپلود نمی‌شوند. در cPanel ← Select PHP Version ← Options مقدار upload_max_filesize را 32M و post_max_size را 64M کنید.';
    }
    return $p;
}

function fit_width(GdImage $img, int $max): GdImage
{
    $w = imagesx($img);
    $h = imagesy($img);
    if ($w <= $max) {
        return $img;
    }
    $nh = (int)round($h * $max / $w);
    $out = imagecreatetruecolor($max, $nh);
    imagecopyresampled($out, $img, 0, 0, 0, 0, $max, $nh, $w, $h);
    return $out;
}

/** Delete a file under images/ (never anything else). */
function delete_image(?string $url): void
{
    if (!$url || !str_starts_with($url, 'images/')) {
        return;
    }
    $root = realpath(IMAGE_DIR);
    $full = realpath(SITE_ROOT . '/' . $url);
    if ($root && $full && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) {
        @unlink($full);
    }
}

/** Normalise uploaded multi-file input to a list. */
function files_list(?array $f): array
{
    if (!$f || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return ($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE ? [] : [$f];
    }
    $out = [];
    foreach ($f['name'] as $i => $name) {
        if (($f['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        $out[] = ['name' => (string)$name, 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    usort($out, static fn($a, $b) => strnatcasecmp($a['name'], $b['name']));
    return $out;
}
