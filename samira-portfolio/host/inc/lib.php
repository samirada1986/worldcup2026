<?php
declare(strict_types=1);

/*
 * Samira Dadashi — portfolio for an ordinary PHP host (cPanel / DirectAdmin, Apache or LiteSpeed).
 * No database: content lives in JSON files under data/ and photographs under media/.
 *
 *   seed/   content shipped in the upload package. Copied to data/ on the very first visit only,
 *           so uploading a newer package later never overwrites what was edited in the admin.
 *   data/   the live content, edited by the admin panel (admin/).
 *   media/  photographs. media/u/ holds files uploaded through the admin.
 */

if (!defined('SAMIRA')) {
    http_response_code(403);
    exit;
}

const ROOT      = __DIR__ . '/..';
const DATA_DIR  = ROOT . '/data';
const SEED_DIR  = ROOT . '/seed';
const LOCALES   = ['en', 'fa'];
/** Languages visitors can see. The artist wants English only; Persian texts stay in data for later. */
const SITE_LOCALES = ['en'];

mb_internal_encoding('UTF-8');
date_default_timezone_set('Asia/Tehran');

// ------------------------------------------------------------------ helpers

function e(mixed $v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fa_digits(string $s): string
{
    return strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']);
}

/** A number in the page's own digits. */
function num(int $n, string $l): string
{
    return $l === 'fa' ? fa_digits((string)$n) : (string)$n;
}

/** Two-digit plate number ("01" / "۰۱"). */
function plate_no(int $i, string $l): string
{
    $s = str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT);
    return $l === 'fa' ? fa_digits($s) : $s;
}

/** Text of a bilingual value; Persian falls back to English when it was left empty. */
function t(mixed $pair, string $l): string
{
    if (!is_array($pair)) {
        return (string)($pair ?? '');
    }
    $v = $pair[$l] ?? '';
    if (($v === '' || $v === null || $v === []) && $l === 'fa') {
        $v = $pair['en'] ?? '';
    }
    return is_array($v) ? '' : (string)$v;
}

/** List of a bilingual value (paragraphs, lines); Persian falls back to English when empty. */
function tl(mixed $pair, string $l): array
{
    if (!is_array($pair)) {
        return [];
    }
    $v = $pair[$l] ?? [];
    if ((!is_array($v) || $v === []) && $l === 'fa') {
        $v = $pair['en'] ?? [];
    }
    return array_values(array_filter(is_array($v) ? $v : [], static fn($x) => is_string($x) && trim($x) !== ''));
}

/** Path of the installation (works in a sub-folder too). */
function base(): string
{
    static $b = null;
    if ($b === null) {
        $b = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
    }
    return $b;
}

/** Site-relative link: href('/en/works'). */
function href(string $path = '/'): string
{
    return base() . ($path === '' ? '/' : $path);
}

/** URL of a stored file (media/…, assets/…). */
function asset(string $rel): string
{
    return base() . '/' . ltrim($rel, '/');
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Absolute origin + base, for canonical links, sitemap and Open Graph. */
function site_url(): string
{
    $host = preg_replace('/[^A-Za-z0-9.\-:\[\]]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    return (is_https() ? 'https://' : 'http://') . $host . base();
}

// ------------------------------------------------------------------ content store

function read_json_file(string $file, mixed $default = null): mixed
{
    if (!is_file($file)) {
        return $default;
    }
    $data = json_decode((string)file_get_contents($file), true);
    return $data === null ? $default : $data;
}

/** First visit after installation: copy the shipped content into data/. */
function ensure_data(): void
{
    if (is_file(DATA_DIR . '/site.json')) {
        import_new_seed();
        return;
    }
    if (!is_dir(SEED_DIR)) {
        throw new RuntimeException('Content folder missing (seed/).');
    }
    $copy = static function (string $from, string $to) use (&$copy): void {
        if (!is_dir($to) && !@mkdir($to, 0755, true) && !is_dir($to)) {
            throw new RuntimeException('Cannot create ' . basename($to) . '/ — check folder permissions.');
        }
        foreach (scandir($from) ?: [] as $f) {
            if ($f === '.' || $f === '..') {
                continue;
            }
            is_dir("$from/$f") ? $copy("$from/$f", "$to/$f") : @copy("$from/$f", "$to/$f");
        }
    };
    $copy(SEED_DIR, DATA_DIR);
    if (!is_file(DATA_DIR . '/site.json')) {
        throw new RuntimeException('Cannot write data/ — check folder permissions.');
    }
}

/**
 * Projects and notes added in a later upload package (listed in seed/additions.json) are copied
 * into an existing site once. Nothing already in data/ is overwritten, and something the artist
 * later deletes in the admin is not brought back (data/imported.json remembers what was copied).
 */
function import_new_seed(): void
{
    $list = read_json_file(SEED_DIR . '/additions.json', null);
    if (!is_array($list)) {
        return;
    }
    $doneFile = DATA_DIR . '/imported.json';
    $done = read_json_file($doneFile, []);
    $changed = false;
    foreach ($list['projects'] ?? [] as $slug) {
        $key = "project:$slug";
        if (in_array($key, $done, true) || !preg_match('/^[a-z0-9-]+$/', (string)$slug)) {
            continue;
        }
        $from = SEED_DIR . "/projects/$slug.json";
        $to = DATA_DIR . "/projects/$slug.json";
        if (is_file($from) && !is_file($to)) {
            @copy($from, $to);
        }
        $done[] = $key;
        $changed = true;
    }
    $want = array_values(array_filter((array)($list['notes'] ?? []), static fn($n) => !in_array("note:$n", $done, true)));
    if ($want) {
        $notes = read_json_file(DATA_DIR . '/notes.json', []);
        $have = array_column($notes, 'slug');
        foreach (read_json_file(SEED_DIR . '/notes.json', []) as $n) {
            if (in_array($n['slug'] ?? '', $want, true) && !in_array($n['slug'], $have, true)) {
                $notes[] = $n;
            }
        }
        @file_put_contents(DATA_DIR . '/notes.json', json_encode($notes, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
        foreach ($want as $n) {
            $done[] = "note:$n";
        }
        $changed = true;
    }
    // Photographs added to a project that already exists: appended once, after the artist's own order.
    foreach ($list['photos'] ?? [] as $slug => $ids) {
        if (!preg_match('/^[a-z0-9-]+$/', (string)$slug)) {
            continue;
        }
        $want = array_values(array_filter((array)$ids, static fn($i) => !in_array("photo:$i", $done, true)));
        if (!$want) {
            continue;
        }
        $to = DATA_DIR . "/projects/$slug.json";
        $p = read_json_file($to, null);
        $seed = read_json_file(SEED_DIR . "/projects/$slug.json", []);
        if (is_array($p)) {
            $have = array_column($p['images'] ?? [], 'id');
            $add = array_filter($seed['images'] ?? [], static fn($im) => in_array($im['id'], $want, true) && !in_array($im['id'], $have, true));
            if ($add) {
                $p['images'] = array_merge($p['images'] ?? [], array_values($add));
                @file_put_contents($to, json_encode($p, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
            }
        }
        foreach ($want as $i) {
            $done[] = "photo:$i";
        }
        $changed = true;
    }
    if ($changed) {
        @file_put_contents($doneFile, json_encode($done, JSON_UNESCAPED_SLASHES) . "\n", LOCK_EX);
    }
}

function site_data(): array
{
    static $s = null;
    if ($s === null) {
        ensure_data();
        $s = read_json_file(DATA_DIR . '/site.json', []);
    }
    return $s;
}

/** Every project (drafts included), in the artist's order. */
function all_projects(): array
{
    static $all = null;
    if ($all === null) {
        ensure_data();
        $all = [];
        foreach (glob(DATA_DIR . '/projects/*.json') ?: [] as $f) {
            $p = read_json_file($f);
            if (is_array($p) && !empty($p['slug'])) {
                $p['images'] = array_values($p['images'] ?? []);
                $all[] = $p;
            }
        }
        usort($all, static fn($a, $b) => [(int)($a['order'] ?? 99), $a['slug']] <=> [(int)($b['order'] ?? 99), $b['slug']]);
    }
    return $all;
}

/** Published projects that have at least one photograph. */
function projects(): array
{
    return array_values(array_filter(all_projects(), static fn($p) => !empty($p['published']) && stills($p['images'])));
}

function project(string $slug): ?array
{
    foreach (projects() as $p) {
        if ($p['slug'] === $slug) {
            return $p;
        }
    }
    return null;
}

function featured_project(): ?array
{
    $ps = projects();
    foreach ($ps as $p) {
        if (!empty($p['featured'])) {
            return $p;
        }
    }
    return $ps[0] ?? null;
}

function is_video(array $im): bool
{
    return ($im['type'] ?? '') === 'video';
}

/** Photographs only (films are left out), keeping their positions in the sequence as keys. */
function stills(array $items): array
{
    return array_filter($items, static fn($im) => !is_video($im));
}

/** The cover photograph of a project (falls back to its first photograph; never a film). */
function cover(array $p): ?array
{
    $i = cover_index($p);
    return $p['images'][$i] ?? null;
}

function cover_index(array $p): int
{
    $first = null;
    foreach ($p['images'] as $i => $im) {
        if (is_video($im)) {
            continue;
        }
        $first ??= $i;
        if (($im['src'] ?? '') === ($p['cover'] ?? '')) {
            return $i;
        }
    }
    return $first ?? 0;
}

/** Published journal notes, newest first. */
function notes(): array
{
    ensure_data();
    if (empty(site_data()['texts_enabled'])) {
        return [];
    }
    $all = read_json_file(DATA_DIR . '/notes.json', []);
    $out = array_values(array_filter(is_array($all) ? $all : [], static fn($n) => !empty($n['published']) && !empty($n['slug'])));
    usort($out, static fn($a, $b) => strcmp((string)($b['date'] ?? ''), (string)($a['date'] ?? '')));
    return $out;
}

function note(string $slug): ?array
{
    foreach (notes() as $n) {
        if ($n['slug'] === $slug) {
            return $n;
        }
    }
    return null;
}

function instagram_handle(): string
{
    return ltrim((string)(site_data()['instagram'] ?? ''), '@');
}

function instagram_url(): string
{
    $h = instagram_handle();
    return $h === '' ? '' : 'https://instagram.com/' . rawurlencode($h);
}

// ------------------------------------------------------------------ dates

/** "March 2026" / "اسفند ۱۴۰۴" style date. Persian uses the Solar Hijri calendar when intl is present. */
function fmt_date(string $iso, string $l, bool $day = false): string
{
    $ts = strtotime($iso);
    if ($ts === false) {
        return '';
    }
    if (class_exists('IntlDateFormatter')) {
        $f = new IntlDateFormatter($l === 'fa' ? 'fa_IR@calendar=persian' : 'en_GB', IntlDateFormatter::NONE, IntlDateFormatter::NONE,
            'Asia/Tehran', $l === 'fa' ? IntlDateFormatter::TRADITIONAL : IntlDateFormatter::GREGORIAN, $day ? 'd MMMM y' : 'MMMM y');
        $s = $f->format($ts);
        if ($s !== false) {
            return $s;
        }
    }
    $s = date($day ? 'j F Y' : 'F Y', $ts);
    return $l === 'fa' ? fa_digits($s) : $s;
}

// ------------------------------------------------------------------ images

/**
 * <img> for a stored photograph. Never cropped and never enlarged past its own pixel width:
 * the browser chooses between the full file and the small (640px) copy when there is one.
 */
function img(array $im, string $alt, string $sizes, string $class = 'h-auto w-full', bool $priority = false): string
{
    $w = (int)($im['w'] ?? 0);
    $h = (int)($im['h'] ?? 0);
    $srcset = '';
    if (!empty($im['sm']) && $w > 640) {
        $set = [e(asset($im['sm'])) . ' 640w'];
        if (!empty($im['md']) && $w > 1280) {
            $set[] = e(asset($im['md'])) . ' 1280w';
        }
        $set[] = e(asset($im['src'])) . ' ' . $w . 'w';
        $srcset = ' srcset="' . implode(', ', $set) . '" sizes="' . e($sizes) . '"';
    }
    return '<img src="' . e(asset($im['src'])) . '"' . $srcset . ' alt="' . e($alt) . '"'
        . ($w ? ' width="' . $w . '" height="' . $h . '"' : '')
        . ($priority ? ' fetchpriority="high"' : ' loading="lazy"') . ' decoding="async" class="' . e($class) . '">';
}

// ------------------------------------------------------------------ rendering

/** Render a view file with variables and return the HTML. */
function view(string $name, array $vars = []): string
{
    extract($vars, EXTR_SKIP);
    ob_start();
    require __DIR__ . '/views/' . $name . '.php';
    return (string)ob_get_clean();
}

function nav_items(string $l, array $d): array
{
    $items = [[$d['nav']['works'], "/$l/works", []]];
    if (texts($l)) {
        $items[] = [$d['nav']['journal'], "/$l/journal", []];
    }
    $items[] = [$d['nav']['info'], "/$l/about", ["/$l/cv", "/$l/contact"]];
    return $items;
}

/** Texts that can be read in this language. The section stays hidden until it is switched on in the admin. */
function texts(string $l): array
{
    return array_values(array_filter(notes(), static fn($n) => t($n['title'] ?? null, $l) !== '' && tl($n['body'] ?? null, $l)));
}

/** The artist's own accent colour from the admin, or null for plain black and white. */
function accent(): ?string
{
    $c = strtolower((string)(site_data()['accent'] ?? ''));
    return preg_match('/^#[0-9a-f]{6}$/', $c) ? $c : null;
}

/** A project's works, without the photographs marked as installation views. */
function artworks(array $p): array
{
    return array_values(array_filter($p['images'] ?? [], static fn($im) => empty($im['install'])));
}

/** Photographs of the work as exhibited. */
function installation_views(array $p): array
{
    return array_values(array_filter($p['images'] ?? [], static fn($im) => !empty($im['install']) && !is_video($im)));
}

/** A downloadable PDF uploaded in the admin, or null when there is none. */
function pdf_url(?string $rel): ?string
{
    return $rel && is_file(ROOT . '/' . $rel) ? asset($rel) : null;
}

/** Data for the photograph viewer, embedded once per page. */
function lightbox_json(array $images, string $l): string
{
    $out = [];
    foreach ($images as $im) {
        $out[] = ['type' => is_video($im) ? 'video' : 'image', 'src' => asset($im['src']), 'w' => (int)(($im['w'] ?? 0) ?: 1600), 'h' => (int)(($im['h'] ?? 0) ?: 900), 'alt' => t($im['alt'] ?? null, $l),
                  'caption' => t($im['caption'] ?? null, $l)];
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
}

/** Attributes for a text block that fades in once, as it enters the viewport (see assets/site.js). */
function rv(float $delay = 0): string
{
    return ''; // Photographs and text are simply there.
}

define('ASSET_VERSION', (string)(@filemtime(ROOT . '/assets/site.css') ?: '1'));
