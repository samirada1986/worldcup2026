<?php
declare(strict_types=1);

/*
 * Front controller. .htaccess sends every request that is not a real file here.
 *   /            → /en or /fa (cookie, then browser language)
 *   /{en|fa}/…   → pages
 *   /sitemap.xml, /robots.txt
 */

define('SAMIRA', true);
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/i18n.php';
require __DIR__ . '/inc/parts.php';

const PRIVATE_DIR   = __DIR__ . '/admin/_private';
const PRIVATE_GUARD = "<?php http_response_code(404); exit; ?>\n";

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');

try {
    dispatch();
} catch (Throwable $ex) {
    error_log('[samira-site] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Error</title><p style="font:16px/1.6 sans-serif;margin:3rem">'
        . 'The site is temporarily unavailable. / سایت موقتاً در دسترس نیست.</p>';
}

function request_path(): string
{
    $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));
    $b = base();
    if ($b !== '' && str_starts_with($path, $b)) {
        $path = substr($path, strlen($b));
    }
    $path = '/' . trim($path, '/');
    return $path === '/index.php' ? '/' : $path;
}

function dispatch(): void
{
    $path = request_path();

    if ($path === '/robots.txt') {
        header('Content-Type: text/plain; charset=utf-8');
        echo "User-agent: *\nAllow: /\nDisallow: /admin/\n\nSitemap: " . site_url() . "/sitemap.xml\n";
        return;
    }
    if ($path === '/accent.css') {
        header('Content-Type: text/css; charset=utf-8');
        header('Cache-Control: public, max-age=604800');
        if ($c = accent()) {
            echo "body{--accent:$c}\n"
                . "body :is(header a>span:first-child,nav a[aria-current=page],a.action,summary.action,.eyebrow,.g-count){color:var(--accent)}\n"
                . "body nav a[aria-current=page]{border-color:var(--accent)}\n"
                . "body a:hover,body .g-bar button[aria-pressed=true]{color:var(--accent);border-color:var(--accent)}\n"
                . "body :focus-visible{outline-color:var(--accent)}\n";
        }
        return;
    }
    if ($path === '/sitemap.xml') {
        sitemap();
        return;
    }
    if ($path === '/') {
        header('Location: ' . href('/en'), true, 302);
        return;
    }

    $parts = explode('/', trim($path, '/'));
    $l = $parts[0];
    if ($l === 'fa') { // old Persian links land on the same page in English
        header('Location: ' . href('/en' . substr($path, 3)), true, 301);
        return;
    }
    if (!in_array($l, SITE_LOCALES, true)) {
        not_found('en');
        return;
    }
    $page = $parts[1] ?? '';
    $slug = $parts[2] ?? '';
    if (count($parts) > 3) {
        not_found($l);
        return;
    }

    switch ($page) {
        case '':
            $f = featured_project();
            $f ? render($l, 'home', ['f' => $f], ['canonical' => "/$l"]) : render($l, 'about', [], ['canonical' => "/$l"]);
            return;
        case 'works':
            if ($slug === '') {
                render($l, 'works', ['projects' => projects()], ['title' => dict($l)['works']['title'], 'description' => t(site_data()['works_intro'] ?? null, $l), 'canonical' => "/$l/works"]);
                return;
            }
            $p = project($slug);
            if (!$p) {
                not_found($l);
                return;
            }
            $c = cover($p);
            render($l, 'project', ['p' => $p], [
                'title' => t($p['seo']['title'] ?? null, $l) ?: t($p['title'], $l),
                'full_title' => (bool)t($p['seo']['title'] ?? null, $l),
                'description' => t($p['seo']['description'] ?? null, $l) ?: (tl($p['intro'] ?? null, $l)[0] ?? ''),
                'image' => $c ? $c['src'] : null, 'canonical' => "/$l/works/" . $p['slug'], 'type' => 'article',
            ]);
            return;
        case 'about':
            if ($slug !== '') {
                break;
            }
            render($l, 'about', [], ['title' => dict($l)['about']['title'], 'description' => tl(site_data()['biography'] ?? null, $l)[0] ?? '',
                                     'canonical' => "/$l/about"]);
            return;
        case 'cv':
            if ($slug !== '') {
                break;
            }
            render($l, 'cv', [], ['title' => dict($l)['cv']['title'], 'description' => dict($l)['cv']['title'] . ' — ' . t(site_data()['name'] ?? null, $l) . ', ' . t(site_data()['role'] ?? null, $l), 'canonical' => "/$l/cv"]);
            return;
        case 'contact':
            if ($slug !== '') {
                break;
            }
            $status = null;
            if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
                $status = handle_contact();
                // Post/redirect/get: a refresh never sends the message twice.
                header('Location: ' . href("/$l/contact") . '?sent=' . $status . '#form', true, 303);
                return;
            }
            $sent = (string)($_GET['sent'] ?? '');
            render($l, 'contact', ['status' => in_array($sent, ['ok', 'error', 'busy'], true) ? $sent : null],
                ['title' => dict($l)['contact']['title'], 'description' => dict($l)['contact']['title'] . ' — ' . t(site_data()['name'] ?? null, $l) . ', ' . t(site_data()['location'] ?? null, $l), 'canonical' => "/$l/contact", 'noindex' => $sent !== '']);
            return;
        case 'journal':
            if (!texts($l)) {
                break;
            }
            if ($slug === '') {
                render($l, 'journal', ['notes' => texts($l)], ['title' => dict($l)['journal']['title'], 'canonical' => "/$l/journal"]);
                return;
            }
            $n = array_column(texts($l), null, 'slug')[$slug] ?? null;
            if (!$n) {
                break;
            }
            render($l, 'note', ['n' => $n], ['title' => t($n['title'], $l), 'description' => t($n['pull'] ?? null, $l) ?: (tl($n['body'] ?? null, $l)[0] ?? ''),
                                             'canonical' => "/$l/journal/" . $n['slug'], 'type' => 'article']);
            return;
    }
    not_found($l);
}

/** Wrap a page in the layout and send it. */
function render(string $l, string $viewName, array $vars, array $meta, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: text/html; charset=utf-8');
    $d = dict($l);
    $body = view($viewName, $vars + ['l' => $l, 'd' => $d]);
    echo view('layout', ['l' => $l, 'd' => $d, 'body' => $body, 'meta' => $meta]);
}

function not_found(string $l): void
{
    render($l, 'notfound', [], ['title' => '404', 'noindex' => true, 'canonical' => null], 404);
}

function sitemap(): void
{
    header('Content-Type: application/xml; charset=utf-8');
    $paths = ['', '/works', '/about'];
    if (notes()) {
        $paths[] = '/journal';
    }
    $paths[] = '/cv';
    $paths[] = '/contact';
    foreach (projects() as $p) {
        $paths[] = '/works/' . $p['slug'];
    }
    foreach (notes() as $n) {
        $paths[] = '/journal/' . $n['slug'];
    }
    $u = site_url();
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    $pictures = [];
    foreach (projects() as $p) {
        $pictures['/works/' . $p['slug']] = array_column(array_values(stills($p['images'])), 'src');
    }
    foreach ($paths as $p) {
        echo '<url><loc>' . e("$u/en$p") . '</loc><priority>' . ($p === '' ? '1.0' : '0.7') . '</priority>';
        foreach ($pictures[$p] ?? [] as $src) {
            echo '<image:image><image:loc>' . e("$u/$src") . '</image:loc></image:image>';
        }
        echo "</url>\n";
    }
    echo '</urlset>';
}

// ------------------------------------------------------------------ contact form

/** Store the message for the admin panel and e-mail it to the artist. Returns ok / error / busy. */
function handle_contact(): string
{
    $name = trim((string)($_POST['name'] ?? ''));
    $from = trim((string)($_POST['email'] ?? ''));
    $msg = trim(str_replace("\r\n", "\n", (string)($_POST['message'] ?? '')));
    $topics = ['exhibition' => 'نمایشگاه', 'commission' => 'سفارش اثر', 'collaboration' => 'همکاری', 'other' => 'دیگر'];
    $topic = $topics[(string)($_POST['topic'] ?? '')] ?? 'دیگر';
    // Honeypot: people never see this field; simple bots fill it in.
    if (trim((string)($_POST['website'] ?? '')) !== '') {
        return 'ok';
    }
    if ($name === '' || $msg === '' || mb_strlen($name) > 120 || mb_strlen($msg) > 5000
        || ($from !== '' && !filter_var($from, FILTER_VALIDATE_EMAIL))) {
        return 'error';
    }
    if (!contact_rate_ok()) {
        return 'busy';
    }

    if (!is_dir(PRIVATE_DIR)) {
        @mkdir(PRIVATE_DIR, 0750, true);
        @file_put_contents(PRIVATE_DIR . '/.htaccess', "Require all denied\n");
    }
    $file = PRIVATE_DIR . '/messages.php';
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return 'error';
    }
    flock($fh, LOCK_EX);
    $raw = (string)stream_get_contents($fh);
    $all = json_decode(str_starts_with($raw, PRIVATE_GUARD) ? substr($raw, strlen(PRIVATE_GUARD)) : $raw, true) ?: [];
    $all[] = ['id' => bin2hex(random_bytes(6)), 'date' => date('Y-m-d H:i'), 'name' => $name, 'email' => $from, 'topic' => $topic, 'message' => $msg, 'read' => false];
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, PRIVATE_GUARD . json_encode(array_slice($all, -500), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    flock($fh, LOCK_UN);
    fclose($fh);

    $to = (string)(site_data()['email'] ?? '');
    if ($to !== '' && function_exists('mail')) {
        $host = preg_replace('/^www\./', '', preg_replace('/[^A-Za-z0-9.\-]/', '', (string)($_SERVER['HTTP_HOST'] ?? 'localhost')));
        $clean = static fn(string $s) => trim(preg_replace('/[\r\n]+/', ' ', $s));
        $headers = 'From: =?UTF-8?B?' . base64_encode('Website') . "?= <no-reply@$host>\r\n"
            . ($from !== '' ? 'Reply-To: ' . $clean($from) . "\r\n" : '')
            . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
        @mail($to, '=?UTF-8?B?' . base64_encode('پیام تازه از سایت (' . $topic . ') — ' . $clean($name)) . '?=',
            $msg . "\n\n— " . $clean($name) . ($from !== '' ? ' <' . $clean($from) . '>' : ''), $headers);
    }
    return 'ok';
}

/** At most 5 messages per visitor per hour. */
function contact_rate_ok(): bool
{
    if (!is_dir(PRIVATE_DIR)) {
        @mkdir(PRIVATE_DIR, 0750, true);
    }
    $file = PRIVATE_DIR . '/contact-rate.php';
    $fh = @fopen($file, 'c+');
    if (!$fh) {
        return true;
    }
    flock($fh, LOCK_EX);
    $raw = (string)stream_get_contents($fh);
    $all = json_decode(str_starts_with($raw, PRIVATE_GUARD) ? substr($raw, strlen(PRIVATE_GUARD)) : $raw, true) ?: [];
    $now = time();
    $key = hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? ''));
    $all = array_filter($all, static fn($v) => $v['t'] > $now - 3600);
    $e = $all[$key] ?? ['n' => 0, 't' => $now];
    $e['n']++;
    $all[$key] = $e;
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, PRIVATE_GUARD . json_encode($all));
    flock($fh, LOCK_UN);
    fclose($fh);
    return $e['n'] <= 5;
}
