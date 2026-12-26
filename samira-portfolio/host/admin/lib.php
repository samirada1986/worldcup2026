<?php
declare(strict_types=1);

/*
 * Admin panel (no database). Edits the site's own files: data/site.json, data/projects/<slug>.json,
 * data/notes.json, and photographs under media/u/.
 * Private state (password hash, messages, backups, login attempts) lives in admin/_private/, which
 * .htaccess keeps off the web; every private file is also a .php file that stops at its first line.
 */

if (!defined('SAMIRA_ADMIN')) {
    http_response_code(403);
    exit;
}

define('SAMIRA', true);
require __DIR__ . '/../inc/lib.php';

const PRIVATE_DIR   = __DIR__ . '/_private';
const BACKUP_DIR    = PRIVATE_DIR . '/backups';
const UPLOAD_DIR    = ROOT . '/media/u';
const PRIVATE_GUARD = "<?php http_response_code(404); exit; ?>\n";

const MAX_IMAGE_MB = 25;
const MAX_VIDEO_MB = 200;
const LARGE_WIDTH  = 2400;   // longest stored width; photographs are never shown larger than their own pixels
const SMALL_WIDTH  = 640;    // small copy for phones and thumbnails

// ------------------------------------------------------------------ form helpers

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim(str_replace("\r\n", "\n", $v)) : $default;
}

/** {en, fa} from "<name>_en" / "<name>_fa". */
function post_pair(string $name): array
{
    return ['en' => post($name . '_en'), 'fa' => post($name . '_fa')];
}

/** {en: [...], fa: [...]} from textareas: one item per line. */
function post_lines(string $name): array
{
    $split = static fn(string $s) => array_values(array_filter(array_map('trim', explode("\n", $s)), static fn($x) => $x !== ''));
    return ['en' => $split(post($name . '_en')), 'fa' => $split(post($name . '_fa'))];
}

/** {en: [...], fa: [...]} from textareas: paragraphs separated by an empty line. */
function post_paras(string $name): array
{
    $split = static fn(string $s) => array_values(array_filter(array_map(
        static fn($p) => trim(preg_replace('/\s*\n\s*/', ' ', $p)), preg_split('/\n\s*\n/', $s) ?: []), static fn($x) => $x !== ''));
    return ['en' => $split(post($name . '_en')), 'fa' => $split(post($name . '_fa'))];
}

function pair_text(mixed $p, string $lang): string
{
    return is_array($p) ? (string)(is_array($p[$lang] ?? null) ? '' : ($p[$lang] ?? '')) : '';
}

function lines_text(mixed $p, string $lang, string $sep = "\n"): string
{
    return is_array($p) && is_array($p[$lang] ?? null) ? implode($sep, $p[$lang]) : '';
}

/** WCAG contrast ratio of a #rrggbb colour against the site's background (#F2F1ED). */
function contrast_on_paper(string $hex): float
{
    $lum = static function (string $h): float {
        $c = array_map(static function (string $x): float {
            $v = hexdec($x) / 255;
            return $v <= 0.04045 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split(ltrim($h, '#'), 2));
        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    };
    return ($lum('#f2f1ed') + 0.05) / ($lum($hex) + 0.05);
}

function client_ip(): string
{
    return (string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
}

// ------------------------------------------------------------------ files

function ensure_private(): void
{
    foreach ([PRIVATE_DIR, BACKUP_DIR] as $d) {
        if (!is_dir($d) && !@mkdir($d, 0750, true) && !is_dir($d)) {
            throw new RuntimeException('پوشه‌ی admin/_private ساخته نشد. دسترسی نوشتن پوشه‌ی admin را بررسی کنید.');
        }
    }
    if (!is_file(PRIVATE_DIR . '/.htaccess')) {
        @file_put_contents(PRIVATE_DIR . '/.htaccess', "Require all denied\n");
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
        throw new RuntimeException('ذخیره نشد: داده قابل تبدیل نیست.');
    }
    if (str_ends_with($file, '.php')) {
        $json = PRIVATE_GUARD . $json;
    }
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $tmp = $file . '.tmp-' . bin2hex(random_bytes(4));
    if (@file_put_contents($tmp, $json, LOCK_EX) === false || !@rename($tmp, $file)) {
        @unlink($tmp);
        throw new RuntimeException('ذخیره نشد. دسترسی نوشتن فایل ' . basename($file) . ' را بررسی کنید.');
    }
}

/** Label of a data file in the backups list, e.g. "site", "project-documentary", "notes". */
function backup_key(string $file): string
{
    $rel = substr($file, strlen(DATA_DIR) + 1);
    return preg_replace('/[^a-z0-9-]/', '', str_replace(['projects/', '.json'], ['project-', ''], $rel));
}

/** Keep a copy of a data file before it is changed or removed. */
function backup(string $file): void
{
    ensure_private();
    if (!is_file($file)) {
        return;
    }
    $key = backup_key($file);
    write_json(BACKUP_DIR . '/' . $key . '--' . (new DateTime())->format('Ymd-His-u') . bin2hex(random_bytes(2)) . '.php',
        ['file' => substr($file, strlen(DATA_DIR) + 1), 'data' => read_json($file)]);
    $all = glob(BACKUP_DIR . '/*.php') ?: [];
    usort($all, static fn($a, $b) => filemtime($a) <=> filemtime($b) ?: strcmp($a, $b));
    foreach (array_slice($all, 0, max(0, count($all) - 80)) as $f) {
        @unlink($f);
    }
}

function save_data(string $file, mixed $data): void
{
    // Reordering saves every series; only files that really change take one of the 80 backup slots.
    if (is_file($file) && read_json($file) === $data) {
        return;
    }
    backup($file);
    write_json($file, $data);
}

// ------------------------------------------------------------------ content

function load_site_data(): array
{
    ensure_data();
    $s = read_json(DATA_DIR . '/site.json');
    if (!is_array($s)) {
        throw new RuntimeException('فایل data/site.json خراب است. از بخش «نسخه‌های پشتیبان» آخرین نسخه را برگردانید.');
    }
    return $s;
}

function project_file(string $slug): string
{
    return DATA_DIR . '/projects/' . preg_replace('/[^a-z0-9-]/', '', $slug) . '.json';
}

function load_project(string $slug): ?array
{
    if ($slug === '' || preg_match('/[^a-z0-9-]/', $slug)) {
        return null;
    }
    $p = read_json(project_file($slug));
    if (!is_array($p)) {
        return null;
    }
    $p['images'] = array_values($p['images'] ?? []);
    return $p;
}

function save_project(array $p): void
{
    $p['images'] = array_values($p['images']);
    // The cover must be one of the photographs.
    $srcs = array_column($p['images'], 'src');
    if (!in_array($p['cover'] ?? '', $srcs, true)) {
        $p['cover'] = $srcs[0] ?? '';
    }
    save_data(project_file($p['slug']), $p);
}

/** Every project, drafts included, in order. */
function admin_projects(): array
{
    ensure_data();
    $all = [];
    foreach (glob(DATA_DIR . '/projects/*.json') ?: [] as $f) {
        $p = read_json($f);
        if (is_array($p) && !empty($p['slug'])) {
            $p['images'] = array_values($p['images'] ?? []);
            $all[] = $p;
        }
    }
    usort($all, static fn($a, $b) => [(int)($a['order'] ?? 99), $a['slug']] <=> [(int)($b['order'] ?? 99), $b['slug']]);
    return $all;
}

function load_notes(): array
{
    ensure_data();
    $n = read_json(DATA_DIR . '/notes.json', []);
    return is_array($n) ? array_values($n) : [];
}

/** URL-safe name from a title: "Street Notes" → "street-notes". */
function slugify(string $s): string
{
    $s = strtolower(trim(preg_replace('/[^A-Za-z0-9]+/', '-', $s), '-'));
    return substr($s, 0, 60);
}

function unique_slug(string $want, array $taken, string $fallback): string
{
    $base = slugify($want) ?: $fallback;
    $slug = $base;
    for ($i = 2; in_array($slug, $taken, true); $i++) {
        $slug = $base . '-' . $i;
    }
    return $slug;
}

function new_id(): string
{
    return bin2hex(random_bytes(5));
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
    session_name('samira_admin');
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

/** File-based counter per key over a time window. Returns false once the limit is passed. */
function rate_hit(string $key, int $max, int $window, bool $count = true): bool
{
    ensure_private();
    $fh = fopen(PRIVATE_DIR . '/ratelimit.php', 'c+');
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
 * Store an uploaded photograph under media/u/<folder>/: re-encoded as JPEG (which also removes EXIF data
 * such as the GPS location), at most LARGE_WIDTH wide, plus a SMALL_WIDTH copy. Never cropped.
 * @return array{id:string, src:string, sm:?string, w:int, h:int}
 */
function store_upload(array $file, string $folder): array
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
        throw new RuntimeException('«' . ($file['name'] ?? '') . '»: حجم فایل از حد مجاز هاست بیشتر است.');
    }
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException('آپلود انجام نشد (کد ' . (int)$err . ').');
    }
    $kind = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (in_array($kind, ['video/mp4', 'video/webm', 'video/quicktime'], true)) {
        return store_video($file, $folder, $kind);
    }
    if ($file['size'] > MAX_IMAGE_MB * 1048576) {
        throw new RuntimeException('«' . $file['name'] . '»: حجم عکس بیشتر از ' . fa_digits((string)MAX_IMAGE_MB) . ' مگابایت است.');
    }
    if (!function_exists('imagecreatefromjpeg')) {
        throw new RuntimeException('افزونه‌ی GD روی هاست فعال نیست (cPanel ← Select PHP Version ← Extensions ← gd).');
    }
    $mime = (string)(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $src = match ($mime) {
        'image/jpeg' => @imagecreatefromjpeg($file['tmp_name']),
        'image/png'  => @imagecreatefrompng($file['tmp_name']),
        'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file['tmp_name']) : false,
        default      => false,
    };
    if (!$src) {
        throw new RuntimeException('«' . $file['name'] . '»: فقط عکس JPEG، PNG یا WebP قبول می‌شود.');
    }
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $o = (int)(@exif_read_data($file['tmp_name'])['Orientation'] ?? 1);
        $angle = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($angle && ($r = imagerotate($src, $angle, 0))) {
            $src = $r;
        }
    }
    // Flatten transparency onto white so PNGs look right as JPEG.
    $w = imagesx($src);
    $h = imagesy($src);
    $flat = imagecreatetruecolor($w, $h);
    imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
    imagecopy($flat, $src, 0, 0, 0, 0, $w, $h);

    $folder = preg_replace('/[^a-z0-9-]/', '', $folder) ?: 'misc';
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('پوشه‌ی media/u ساخته نشد. دسترسی نوشتن پوشه‌ی media را بررسی کنید.');
    }
    $name = slugify(pathinfo((string)$file['name'], PATHINFO_FILENAME)) ?: 'photo';
    $base = substr($name, 0, 40) . '-' . bin2hex(random_bytes(3));
    $large = fit_width($flat, LARGE_WIDTH);
    if (!imagejpeg($large, "$dir/$base.jpg", 90)) {
        throw new RuntimeException('عکس ذخیره نشد. دسترسی نوشتن پوشه‌ی media را بررسی کنید.');
    }
    $sm = null;
    if (imagesx($large) > SMALL_WIDTH) {
        imagejpeg(fit_width($large, SMALL_WIDTH), "$dir/$base-640.jpg", 84);
        $sm = "media/u/$folder/$base-640.jpg";
    }
    // A middle size for laptops, so only large screens fetch the full file.
    $md = null;
    if (imagesx($large) > 1600) {
        imagejpeg(fit_width($large, 1280), "$dir/$base-1280.jpg", 86);
        $md = "media/u/$folder/$base-1280.jpg";
    }
    return ['id' => new_id(), 'src' => "media/u/$folder/$base.jpg", 'sm' => $sm, 'md' => $md, 'w' => imagesx($large), 'h' => imagesy($large)];
}

/**
 * A film is stored exactly as uploaded (no re-encoding on a shared host). Its pixel size comes from the
 * browser, which reads it before the upload (admin.js); 16:9 is assumed when that is missing.
 */
/** A PDF to download (CV, portfolio, project). Stored under media/u/files with a random suffix. */
function store_pdf(?array $file, string $base): string
{
    $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
    if ($err !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException($err === UPLOAD_ERR_INI_SIZE ? 'حجم فایل از حد مجاز هاست بیشتر است.' : 'فایلی آپلود نشد.');
    }
    if ((new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) !== 'application/pdf') {
        throw new RuntimeException('فقط فایل PDF پذیرفته می‌شود.');
    }
    if ($file['size'] > 30 * 1048576) {
        throw new RuntimeException('حجم PDF بیشتر از ۳۰ مگابایت است.');
    }
    $dir = UPLOAD_DIR . '/files';
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('پوشه‌ی media/u ساخته نشد.');
    }
    $name = (preg_replace('/[^a-z0-9-]/', '', $base) ?: 'file') . '-' . bin2hex(random_bytes(3)) . '.pdf';
    if (!move_uploaded_file($file['tmp_name'], "$dir/$name")) {
        throw new RuntimeException('فایل ذخیره نشد.');
    }
    return "media/u/files/$name";
}

function store_video(array $file, string $folder, string $mime): array
{
    if ($file['size'] > MAX_VIDEO_MB * 1048576) {
        throw new RuntimeException('«' . $file['name'] . '»: حجم ویدیو بیشتر از ' . fa_digits((string)MAX_VIDEO_MB) . ' مگابایت است.');
    }
    $folder = preg_replace('/[^a-z0-9-]/', '', $folder) ?: 'misc';
    $dir = UPLOAD_DIR . '/' . $folder;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException('پوشه‌ی media/u ساخته نشد. دسترسی نوشتن پوشه‌ی media را بررسی کنید.');
    }
    $ext = $mime === 'video/webm' ? 'webm' : 'mp4';
    $name = slugify(pathinfo((string)$file['name'], PATHINFO_FILENAME)) ?: 'film';
    $base = substr($name, 0, 40) . '-' . bin2hex(random_bytes(3));
    if (!move_uploaded_file($file['tmp_name'], "$dir/$base.$ext")) {
        throw new RuntimeException('ویدیو ذخیره نشد. دسترسی نوشتن پوشه‌ی media را بررسی کنید.');
    }
    $dims = json_decode((string)($_POST['dims'] ?? ''), true);
    [$w, $h] = is_array($dims[$file['name']] ?? null) ? array_map('intval', $dims[$file['name']]) : [0, 0];
    if ($w < 16 || $h < 16 || $w > 8000 || $h > 8000) {
        [$w, $h] = [1600, 900];
    }
    return ['id' => new_id(), 'type' => 'video', 'src' => "media/u/$folder/$base.$ext", 'sm' => null, 'w' => $w, 'h' => $h];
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

/** Delete a photograph uploaded through the admin (never anything outside media/u/). */
function delete_upload(?array $im): void
{
    foreach ([$im['src'] ?? null, $im['sm'] ?? null, $im['md'] ?? null] as $rel) {
        if (!$rel || !str_starts_with($rel, 'media/u/')) {
            continue;
        }
        $root = realpath(UPLOAD_DIR);
        $full = realpath(ROOT . '/' . $rel);
        if ($root && $full && str_starts_with($full, $root . DIRECTORY_SEPARATOR) && is_file($full)) {
            @unlink($full);
        }
    }
}

/** Is a photograph still used by any project or the portrait? (Backups may point at it, so we keep it then.) */
function image_in_use(string $src): bool
{
    foreach (admin_projects() as $p) {
        if (in_array($src, array_column($p['images'], 'src'), true)) {
            return true;
        }
    }
    return (load_site_data()['portrait']['src'] ?? '') === $src;
}

/** Normalise uploaded multi-file input to a list, in file-name order. */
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
