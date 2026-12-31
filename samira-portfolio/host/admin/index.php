<?php
declare(strict_types=1);

define('SAMIRA_ADMIN', true);
require __DIR__ . '/lib.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; media-src 'self' blob:; style-src 'self'; script-src 'self'; font-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

try {
    ensure_private();
    route();
} catch (Throwable $ex) {
    error_log('[samira-admin] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    $msg = $ex instanceof RuntimeException ? $ex->getMessage() : 'خطای غیرمنتظره. جزئیات در لاگ خطای هاست ثبت شد.';
    page('خطا', '<h1>مشکلی پیش آمد</h1><div class="flash error">' . e($msg) . '</div><p><a href="?">بازگشت به داشبورد</a></p>');
}

// ===========================================================================

function url(string $r, array $q = []): string
{
    return '?' . http_build_query(['r' => $r] + $q);
}

function redirect(string $to, ?string $flash = null, string $type = 'ok'): never
{
    if ($flash !== null) {
        start_session();
        $_SESSION['flash'] = [$flash, $type];
    }
    header('Location: ' . $to);
    exit;
}

function page(string $title, string $body, bool $nav = true): void
{
    start_session();
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $navHtml = '';
    if ($nav && logged_in()) {
        $unread = count(array_filter(read_json(PRIVATE_DIR . '/messages.php', []), static fn($m) => empty($m['read'])));
        $items = [
            ['dashboard', 'داشبورد', ['dashboard']], ['projects', 'مجموعه‌ها و عکس‌ها', ['projects', 'project', 'photos', 'photo']],
            ['site', 'درباره و متن‌های سایت', ['site']], ['cv', 'رزومه', ['cv']], ['notes', 'مقاله و ترجمه', ['notes', 'note']],
            ['messages', 'پیام‌ها' . ($unread ? ' <span class="badge">' . fa_digits((string)$unread) . '</span>' : ''), ['messages']],
            ['backups', 'نسخه‌های پشتیبان', ['backups']], ['password', 'تغییر رمز', ['password']],
        ];
        $cur = (string)($_GET['r'] ?? 'dashboard');
        foreach ($items as [$r, $label, $group]) {
            $navHtml .= '<a href="' . e(url($r)) . '"' . (in_array($cur, $group, true) ? ' class="on" aria-current="page"' : '') . '>' . $label . '</a>';
        }
        $navHtml .= '<a class="view" href="../fa" target="_blank" rel="noopener">↗ دیدن سایت</a>';
        $navHtml .= '<form method="post" action="' . e(url('logout')) . '">' . csrf_field() . '<button class="link">خروج</button></form>';
    }
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' — پنل سایت</title>'
        . '<link rel="stylesheet" href="style.css?v=' . e((string)@filemtime(__DIR__ . '/style.css')) . '"></head><body>'
        . ($navHtml ? '<aside class="side"><div class="brand">پنل سایت سمیرا</div><nav>' . $navHtml . '</nav></aside>' : '')
        . '<main class="' . ($navHtml ? 'main' : 'main solo') . '">'
        . ($flash ? '<div class="flash ' . e($flash[1]) . '" role="status">' . e($flash[0]) . '</div>' : '')
        . $body . '</main><script src="admin.js?v=' . e((string)@filemtime(__DIR__ . '/admin.js')) . '"></script></body></html>';
}

/** Two inputs (Persian, English) for one bilingual field. kind: text | area | lines | paras */
function field_pair(string $name, string $label, mixed $value, string $kind = 'text', int $rows = 4, string $help = ''): string
{
    $in = static function (string $lang) use ($name, $value, $kind, $rows): string {
        $n = e($name . '_' . $lang);
        $dir = $lang === 'fa' ? 'rtl' : 'ltr';
        if ($kind === 'text') {
            return '<input type="text" name="' . $n . '" value="' . e(pair_text($value, $lang)) . '" dir="' . $dir . '">';
        }
        $v = match ($kind) {
            'lines' => lines_text($value, $lang),
            'paras' => lines_text($value, $lang, "\n\n"),
            default => pair_text($value, $lang),
        };
        return '<textarea name="' . $n . '" rows="' . $rows . '" dir="' . $dir . '">' . e($v) . '</textarea>';
    };
    $auto = match ($kind) {
        'lines' => 'هر مورد در یک خط.',
        'paras' => 'بین پاراگراف‌ها یک خط خالی بگذارید.',
        default => '',
    };
    $help = trim($auto . ' ' . $help);
    return '<div class="field"><span class="lbl">' . e($label) . '</span><div class="pair">'
        . '<label><span class="lang">فارسی</span>' . $in('fa') . '</label>'
        . '<label><span class="lang">English</span>' . $in('en') . '</label></div>'
        . ($help ? '<div class="help">' . e($help) . '</div>' : '') . '</div>';
}

/** Upload / replace / remove one PDF. $field is the key in the site or project record. */
function pdf_box(string $action, string $field, string $label, ?string $current): string
{
    return '<div class="field" id="' . e($field) . '"><span class="lbl">' . e($label) . '</span>'
        . ($current ? '<p><a href="../' . e($current) . '" target="_blank" rel="noopener">↗ دیدن فایل فعلی</a></p>' : '<p class="muted">فایلی آپلود نشده؛ دکمه‌ی دانلود روی سایت دیده نمی‌شود.</p>')
        . '<form method="post" enctype="multipart/form-data" action="' . e($action) . '" class="upload">' . csrf_field() . '<input type="hidden" name="do" value="pdf"><input type="hidden" name="field" value="' . e($field) . '">'
        . '<input type="file" name="file" accept="application/pdf" aria-label="' . e($label) . '" required> <button class="btn">آپلود PDF</button></form>'
        . ($current ? post_button($action, 'برداشتن فایل', ['do' => 'pdf_remove', 'field' => $field], 'btn danger small', 'فایل از سایت برداشته شود؟') : '') . '</div>';
}

function field_text(string $name, string $label, string $value, string $help = '', string $dir = 'ltr', string $type = 'text'): string
{
    return '<div class="field"><label class="lbl" for="f-' . e($name) . '">' . e($label) . '</label><input id="f-' . e($name) . '" type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" dir="' . e($dir) . '">'
        . ($help ? '<div class="help">' . e($help) . '</div>' : '') . '</div>';
}

function post_button(string $action, string $label, array $hidden = [], string $class = 'btn ghost small', string $confirm = ''): string
{
    $h = '';
    foreach ($hidden as $k => $v) {
        $h .= '<input type="hidden" name="' . e($k) . '" value="' . e((string)$v) . '">';
    }
    return '<form method="post" action="' . e($action) . '" class="inline"' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>'
        . csrf_field() . $h . '<button class="' . e($class) . '">' . e($label) . '</button></form>';
}

function thumb(?array $im): string
{
    if (empty($im['src'])) {
        return '<span class="noimg">بدون عکس</span>';
    }
    if (($im['type'] ?? '') === 'video') {
        return '<video src="../' . e($im['src']) . '#t=0.001" muted playsinline preload="metadata"></video>';
    }
    return '<img src="../' . e($im['sm'] ?? $im['src']) . '" alt="" loading="lazy">';
}

function project_or_404(): array
{
    $p = load_project((string)($_GET['slug'] ?? ''));
    if (!$p) {
        redirect(url('projects'), 'این مجموعه پیدا نشد.', 'error');
    }
    return $p;
}

// ===========================================================================

function route(): void
{
    $r = (string)($_GET['r'] ?? 'dashboard');
    $isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

    if (!is_file(auth_file())) {
        page_setup($isPost);
        return;
    }
    if ($r === 'login') {
        page_login($isPost);
        return;
    }
    if (!logged_in()) {
        redirect(url('login'));
    }
    if ($isPost) {
        // An upload bigger than post_max_size arrives with an empty body (and no CSRF token): say so.
        if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            redirect(url($r, array_intersect_key($_GET, ['slug' => 1, 'id' => 1])),
                'حجم فایل‌هایی که با هم فرستادید از سقف هاست (' . ini_get('post_max_size') . ') بیشتر است. تعداد کمتری عکس را با هم آپلود کنید.', 'error');
        }
        check_csrf();
    }

    match ($r) {
        'logout'    => do_logout(),
        'dashboard' => page_dashboard(),
        'projects'  => page_projects($isPost),
        'project'   => page_project($isPost),
        'photos'    => page_photos($isPost),
        'photo'     => page_photo($isPost),
        'site'      => page_site($isPost),
        'cv'        => page_cv($isPost),
        'notes'     => page_notes($isPost),
        'note'      => page_note($isPost),
        'messages'  => page_messages($isPost),
        'backups'   => page_backups($isPost),
        'password'  => page_password($isPost),
        default     => page('پیدا نشد', '<h1>این صفحه پیدا نشد</h1>'),
    };
}

// ------------------------------------------------------------------ setup, login, password

function page_setup(bool $isPost): void
{
    $error = '';
    if ($isPost) {
        check_csrf();
        $p1 = (string)($_POST['p1'] ?? '');
        $p2 = (string)($_POST['p2'] ?? '');
        try {
            ensure_data();
        } catch (Throwable) {
        }
        if (mb_strlen($p1) < 10) {
            $error = 'رمز باید حداقل ۱۰ حرف باشد.';
        } elseif ($p1 !== $p2) {
            $error = 'دو رمز یکسان نیستند.';
        } elseif (!is_dir(DATA_DIR) || !is_writable(DATA_DIR) || !is_writable(DATA_DIR . '/site.json')) {
            $error = 'پوشه‌ی data قابل نوشتن نیست. در File Manager دسترسی پوشه‌ها را روی 755 و فایل‌ها را روی 644 بگذارید.';
        } else {
            write_json(auth_file(), ['hash' => password_hash($p1, PASSWORD_DEFAULT), 'created' => date('c')]);
            start_session();
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            redirect(url('dashboard'), 'رمز ذخیره شد. خوش آمدید!');
        }
    }
    page('راه‌اندازی', '<div class="card-box"><h1>راه‌اندازی پنل</h1>'
        . '<p>اولین بار است که پنل باز می‌شود. یک رمز برای ورود انتخاب کنید (حداقل ۱۰ حرف). این صفحه فقط همین یک بار نمایش داده می‌شود.</p>'
        . ($error ? '<div class="flash error">' . e($error) . '</div>' : '')
        . '<form method="post" action="' . e(url('setup')) . '">' . csrf_field()
        . '<div class="field"><label class="lbl" for="p1">رمز</label><input id="p1" type="password" name="p1" autocomplete="new-password" required></div>'
        . '<div class="field"><label class="lbl" for="p2">تکرار رمز</label><input id="p2" type="password" name="p2" autocomplete="new-password" required></div>'
        . '<button class="btn">ذخیره و ورود</button></form></div>', false);
}

function page_login(bool $isPost): void
{
    $error = '';
    if ($isPost) {
        check_csrf();
        $key = 'login:' . client_ip();
        if (!rate_hit($key, 8, 900, false)) {
            $error = 'تعداد تلاش‌های ناموفق زیاد بود. ۱۵ دقیقه‌ی دیگر دوباره امتحان کنید.';
        } else {
            $auth = read_json(auth_file(), []);
            if (password_verify((string)($_POST['password'] ?? ''), (string)($auth['hash'] ?? ''))) {
                rate_clear($key);
                start_session();
                session_regenerate_id(true);
                $_SESSION['admin'] = true;
                redirect(url('dashboard'));
            }
            rate_hit($key, 8, 900);
            $error = 'رمز درست نیست.';
        }
    }
    page('ورود', '<div class="card-box"><h1>ورود به پنل</h1>' . ($error ? '<div class="flash error">' . e($error) . '</div>' : '')
        . '<form method="post" action="' . e(url('login')) . '">' . csrf_field()
        . '<div class="field"><label class="lbl" for="pw">رمز</label><input id="pw" type="password" name="password" autocomplete="current-password" required autofocus></div>'
        . '<button class="btn">ورود</button></form>'
        . '<p class="help">رمز را فراموش کرده‌اید؟ در File Manager فایل <code>admin/_private/auth.php</code> را پاک کنید؛ دفعه‌ی بعد صفحه‌ی انتخاب رمز تازه باز می‌شود.</p></div>', false);
}

function do_logout(): void
{
    start_session();
    $_SESSION = [];
    session_destroy();
    redirect(url('login'));
}

function page_password(bool $isPost): void
{
    $error = '';
    if ($isPost) {
        $auth = read_json(auth_file(), []);
        $new = (string)($_POST['p1'] ?? '');
        if (!password_verify((string)($_POST['current'] ?? ''), (string)($auth['hash'] ?? ''))) {
            $error = 'رمز فعلی درست نیست.';
        } elseif (mb_strlen($new) < 10) {
            $error = 'رمز تازه باید حداقل ۱۰ حرف باشد.';
        } elseif ($new !== (string)($_POST['p2'] ?? '')) {
            $error = 'دو رمز تازه یکسان نیستند.';
        } else {
            write_json(auth_file(), ['hash' => password_hash($new, PASSWORD_DEFAULT), 'created' => date('c')]);
            session_regenerate_id(true);
            redirect(url('dashboard'), 'رمز عوض شد.');
        }
    }
    page('تغییر رمز', '<h1>تغییر رمز</h1>' . ($error ? '<div class="flash error">' . e($error) . '</div>' : '')
        . '<form method="post" action="' . e(url('password')) . '" class="narrow">' . csrf_field()
        . '<div class="field"><label class="lbl" for="cur">رمز فعلی</label><input id="cur" type="password" name="current" autocomplete="current-password" required></div>'
        . '<div class="field"><label class="lbl" for="p1">رمز تازه (حداقل ۱۰ حرف)</label><input id="p1" type="password" name="p1" autocomplete="new-password" required></div>'
        . '<div class="field"><label class="lbl" for="p2">تکرار رمز تازه</label><input id="p2" type="password" name="p2" autocomplete="new-password" required></div>'
        . '<button class="btn">ذخیره</button></form>');
}

// ------------------------------------------------------------------ dashboard

function page_dashboard(): void
{
    $ps = admin_projects();
    $published = array_filter($ps, static fn($p) => !empty($p['published']));
    $photos = array_sum(array_map(static fn($p) => count($p['images']), $ps));
    $unread = count(array_filter(read_json(PRIVATE_DIR . '/messages.php', []), static fn($m) => empty($m['read'])));
    $notes = count(load_notes());
    $cards = [['مجموعه‌ی منتشرشده', count($published), url('projects')], ['عکس', $photos, url('projects')],
              ['مقاله و ترجمه', $notes, url('notes')], ['پیام تازه', $unread, url('messages')]];
    $html = '<h1>داشبورد</h1><div class="cards">';
    foreach ($cards as [$label, $n, $href]) {
        $html .= '<a class="card" href="' . e($href) . '"><b>' . fa_digits((string)$n) . '</b><span>' . e($label) . '</span></a>';
    }
    $html .= '</div><div class="note"><b>راهنما</b><ul>'
        . '<li>هر تغییری که ذخیره کنید، همان لحظه روی سایت دیده می‌شود. اگر نشد، صفحه‌ی سایت را یک بار Refresh کنید.</li>'
        . '<li>هر متن دو خانه دارد: فارسی و English. اگر خانه‌ی فارسی خالی بماند، سایت فارسی متن انگلیسی را نشان می‌دهد.</li>'
        . '<li>عکس‌ها هیچ‌وقت بریده (crop) نمی‌شوند و بزرگ‌تر از اندازه‌ی واقعی‌شان نمایش داده نمی‌شوند. موقع آپلود، اطلاعات GPS و EXIF از روی عکس پاک می‌شود.</li>'
        . '<li>قبل از هر ذخیره یک نسخه‌ی پشتیبان ساخته می‌شود. اگر اشتباهی شد، از «نسخه‌های پشتیبان» برگردانید.</li></ul></div>';
    page('داشبورد', $html);
}

// ------------------------------------------------------------------ projects

function page_projects(bool $isPost): void
{
    $ps = admin_projects();
    if ($isPost) {
        $do = post('do');
        if ($do === 'create') {
            $title = post_pair('title');
            if ($title['en'] === '' && $title['fa'] === '') {
                redirect(url('projects'), 'یک عنوان بنویسید.', 'error');
            }
            $slug = unique_slug(post('slug') ?: $title['en'], array_column($ps, 'slug'), 'series-' . (count($ps) + 1));
            save_project(['slug' => $slug, 'published' => false, 'featured' => false, 'order' => count($ps) + 1, 
                'status' => 'complete', 'title' => $title, 'kicker' => ['en' => '', 'fa' => ''], 'year' => ['en' => '', 'fa' => ''],
                'medium' => ['en' => 'Photography', 'fa' => 'عکاسی'], 'intro' => ['en' => [], 'fa' => []], 'cover' => '', 'images' => [],
                'seo' => ['title' => ['en' => '', 'fa' => ''], 'description' => ['en' => '', 'fa' => '']]]);
            redirect(url('photos', ['slug' => $slug]), 'مجموعه ساخته شد. حالا عکس‌ها را آپلود کنید. تا وقتی «منتشر شود» را نزنید، روی سایت دیده نمی‌شود.');
        }
        if ($do === 'order') {
            $order = array_values(array_filter(explode(',', post('order'))));
            foreach ($ps as $p) {
                $pos = array_search($p['slug'], $order, true);
                $p['order'] = $pos === false ? 99 : $pos + 1;
                save_project($p);
            }
            redirect(url('projects'), 'ترتیب مجموعه‌ها ذخیره شد.');
        }
        if ($do === 'move') {
            $i = array_search(post('slug'), array_column($ps, 'slug'), true);
            $j = $i === false ? false : $i + (post('dir') === 'up' ? -1 : 1);
            if ($i !== false && isset($ps[$j])) {
                [$ps[$i], $ps[$j]] = [$ps[$j], $ps[$i]];
                foreach ($ps as $k => $p) {
                    $p['order'] = $k + 1;
                    save_project($p);
                }
            }
            redirect(url('projects'));
        }
        if ($do === 'publish' || $do === 'unpublish') {
            $p = load_project(post('slug'));
            if ($p) {
                if ($do === 'publish' && !artworks($p)) {
                    redirect(url('projects'), 'مجموعه‌ی بدون عکس منتشر نمی‌شود. اول عکس آپلود کنید.', 'error');
                }
                $p['published'] = $do === 'publish';
                save_project($p);
            }
            redirect(url('projects'), $do === 'publish' ? 'مجموعه منتشر شد و روی سایت دیده می‌شود.' : 'مجموعه از سایت برداشته شد (پیش‌نویس).');
        }
        if ($do === 'feature') {
            foreach ($ps as $p) {
                $p['featured'] = $p['slug'] === post('slug');
                save_project($p);
            }
            redirect(url('projects'), 'این مجموعه در صفحه‌ی اول نمایش داده می‌شود.');
        }
        if ($do === 'delete') {
            $p = load_project(post('slug'));
            if ($p) {
                backup(project_file($p['slug']));
                @unlink(project_file($p['slug']));
            }
            redirect(url('projects'), 'مجموعه حذف شد. عکس‌هایش روی هاست باقی ماندند تا از «نسخه‌های پشتیبان» قابل برگرداندن باشد.');
        }
    }

    $html = '<div class="bar"><h1>مجموعه‌ها و عکس‌ها</h1></div>'
        . '<p class="muted">ترتیب این فهرست، ترتیب صفحه‌ی «آثار» است. برای جابه‌جایی، ردیف را با موس بکشید یا از دکمه‌های ↑ ↓ استفاده کنید. '
        . 'مجموعه‌ای که «صفحه‌ی اول» دارد، در صفحه‌ی اول سایت نمایش داده می‌شود.</p>'
        . '<div class="list" data-sortable>';
    if (!$ps) {
        $html .= '<p class="muted">هنوز مجموعه‌ای نیست.</p>';
    }
    $u = url('projects');
    foreach ($ps as $k => $p) {
        $c = null;
        foreach ($p['images'] as $im) {
            if ($im['src'] === ($p['cover'] ?? '')) {
                $c = $im;
            }
        }
        $c ??= $p['images'][0] ?? null;
        $html .= '<div class="row" draggable="true" data-sort-id="' . e($p['slug']) . '"><span class="grip" title="بکشید" aria-hidden="true">⋮⋮</span>'
            . '<div class="thumb">' . thumb($c) . '</div><div class="grow"><b>' . e(t($p['title'], 'fa')) . '</b> <span class="muted" dir="ltr">' . e(t($p['title'], 'en')) . '</span><br>'
            . '<span class="muted">' . fa_digits((string)count($p['images'])) . ' عکس</span> '
            . (!empty($p['published']) ? '<span class="tag ok">منتشرشده</span>' : '<span class="tag">پیش‌نویس — روی سایت دیده نمی‌شود</span>')
            . (!empty($p['featured']) ? ' <span class="tag home">صفحه‌ی اول</span>' : '') . '</div>'
            . '<div class="actions">'
            . '<a class="btn small" href="' . e(url('photos', ['slug' => $p['slug']])) . '">عکس‌ها</a>'
            . '<a class="btn ghost small" href="' . e(url('project', ['slug' => $p['slug']])) . '">متن و تنظیمات</a>'
            . (!empty($p['published']) ? post_button($u, 'برداشتن از سایت', ['do' => 'unpublish', 'slug' => $p['slug']]) : post_button($u, 'منتشر شود', ['do' => 'publish', 'slug' => $p['slug']], 'btn small'))
            . (empty($p['featured']) ? post_button($u, 'صفحه‌ی اول', ['do' => 'feature', 'slug' => $p['slug']]) : '')
            . ($k > 0 ? post_button($u, '↑', ['do' => 'move', 'dir' => 'up', 'slug' => $p['slug']], 'btn ghost small arrow') : '')
            . ($k < count($ps) - 1 ? post_button($u, '↓', ['do' => 'move', 'dir' => 'down', 'slug' => $p['slug']], 'btn ghost small arrow') : '')
            . post_button($u, 'حذف', ['do' => 'delete', 'slug' => $p['slug']], 'btn danger small', 'مجموعه‌ی «' . t($p['title'], 'fa') . '» حذف شود؟')
            . '</div></div>';
    }
    $html .= '</div><form method="post" action="' . e($u) . '" data-sort-form hidden>' . csrf_field()
        . '<input type="hidden" name="do" value="order"><input type="hidden" name="order" value="' . e(implode(',', array_column($ps, 'slug'))) . '" data-sort-output>'
        . '<button class="btn">ذخیره‌ی ترتیب تازه</button></form>';

    $html .= '<h2>مجموعه‌ی تازه</h2><form method="post" action="' . e(url('projects')) . '">' . csrf_field() . '<input type="hidden" name="do" value="create">'
        . field_pair('title', 'عنوان مجموعه', null)
        . field_text('slug', 'نشانی در سایت (اختیاری)', '', 'فقط حروف انگلیسی، عدد و خط تیره؛ مثلاً street-notes. اگر خالی بماند از عنوان انگلیسی ساخته می‌شود. بعداً قابل تغییر نیست.')
        . '<button class="btn">ساختن مجموعه</button></form>';
    page('مجموعه‌ها', $html);
}

function page_project(bool $isPost): void
{
    $p = project_or_404();
    if ($isPost && in_array(post('do'), ['pdf', 'pdf_remove'], true)) {
        $back = url('project', ['slug' => $p['slug']]) . '#pdf';
        try {
            $p['pdf'] = post('do') === 'pdf' ? store_pdf($_FILES['file'] ?? null, $p['slug']) : null;
        } catch (RuntimeException $e) {
            redirect($back, $e->getMessage(), 'error');
        }
        save_project($p);
        redirect($back, 'ذخیره شد.');
    }
    if ($isPost) {
        $p['title'] = post_pair('title');
        if ($p['title']['en'] === '' && $p['title']['fa'] === '') {
            redirect(url('project', ['slug' => $p['slug']]), 'عنوان نمی‌تواند خالی باشد.', 'error');
        }
        $p['kicker'] = post_pair('kicker');
        $p['year'] = post_pair('year');
        $p['medium'] = post_pair('medium');
        $p['intro'] = post_paras('intro');
        $p['statement'] = post_paras('statement');
        $p['technical'] = post_paras('technical');
        $p['status'] = post('status') === 'ongoing' ? 'ongoing' : 'complete';
        $p['seo'] = ['title' => post_pair('seo_title'), 'description' => post_pair('seo_description')];
        save_project($p);
        redirect(url('project', ['slug' => $p['slug']]), 'ذخیره شد.');
    }
    $html = '<p class="crumb"><a href="' . e(url('projects')) . '">مجموعه‌ها</a> ←</p>'
        . '<div class="bar"><h1>' . e(t($p['title'], 'fa')) . ' — متن و تنظیمات</h1><div class="row-btns"><a class="btn ghost small" href="' . e(url('photos', ['slug' => $p['slug']])) . '">عکس‌ها</a>'
        . (!empty($p['published']) ? '<a class="btn ghost small" href="../fa/works/' . e($p['slug']) . '" target="_blank" rel="noopener">↗ دیدن روی سایت</a>' : '') . '</div></div>'
        . '<p class="muted">نشانی در سایت: <code>/works/' . e($p['slug']) . '</code></p>'
        . '<form method="post" action="' . e(url('project', ['slug' => $p['slug']])) . '">' . csrf_field()
        . field_pair('title', 'عنوان', $p['title'])
        . field_pair('kicker', 'زیرعنوان کوتاه (بالای عنوان)', $p['kicker'] ?? null, 'text', 4, 'مثلاً «عکاسیِ مستند و خیابانی».')
        . field_pair('year', 'سال', $p['year'] ?? null, 'text', 4, 'اگر خالی بماند نمایش داده نمی‌شود.')
        . field_pair('medium', 'مدیوم', $p['medium'] ?? null)
        . field_pair('intro', 'معرفی مجموعه', $p['intro'] ?? null, 'paras', 7, 'زیر گالریِ مجموعه نمایش داده می‌شود.')
        . field_pair('statement', 'بیانیه‌ی هنرمند (اختیاری)', $p['statement'] ?? null, 'paras', 6, 'متن خود هنرمند درباره‌ی این مجموعه؛ بعد از عکس‌ها نمایش داده می‌شود. اگر خالی بماند، نمایش داده نمی‌شود.')
        . field_pair('technical', 'اطلاعات فنی (اختیاری)', $p['technical'] ?? null, 'paras', 4, 'ابعاد، تکنیک، متریال، اطلاعات نسخه (مثلاً تک‌نسخه). فقط اطلاعات واقعی.')
        . '<div class="field"><span class="lbl">وضعیت</span><label class="choice inline-choice"><input type="radio" name="status" value="complete"' . (($p['status'] ?? '') !== 'ongoing' ? ' checked' : '') . '> تمام‌شده</label>'
        . '<label class="choice inline-choice"><input type="radio" name="status" value="ongoing"' . (($p['status'] ?? '') === 'ongoing' ? ' checked' : '') . '> در حال انجام</label></div>'
        . '<h2>برای گوگل و اشتراک‌گذاری (اختیاری)</h2>'
        . field_pair('seo_title', 'عنوان صفحه در گوگل', $p['seo']['title'] ?? null, 'text', 4, 'اگر خالی بماند: «عنوان — سمیرا داداشی».')
        . field_pair('seo_description', 'توضیح کوتاه در گوگل', $p['seo']['description'] ?? null, 'area', 3, 'حدود ۱۵۰ حرف. اگر خالی بماند پاراگراف اول معرفی استفاده می‌شود.')
        . '<button class="btn">ذخیره</button></form>'
        . pdf_box(url('project', ['slug' => $p['slug']]), 'pdf', 'PDF مجموعه (اختیاری)', $p['pdf'] ?? null);
    page('تنظیمات مجموعه', $html);
}

// ------------------------------------------------------------------ photos

function find_photo(array $p, string $id): ?int
{
    foreach ($p['images'] as $i => $im) {
        if (($im['id'] ?? '') === $id) {
            return $i;
        }
    }
    return null;
}

function page_photos(bool $isPost): void
{
    $p = project_or_404();
    $back = url('photos', ['slug' => $p['slug']]);
    if ($isPost) {
        $do = post('do');
        if ($do === 'upload') {
            $files = files_list($_FILES['photos'] ?? null);
            if (!$files) {
                redirect($back, 'هیچ عکسی انتخاب نشده بود.', 'error');
            }
            $added = 0;
            $errors = [];
            foreach ($files as $f) {
                try {
                    $im = store_upload($f, $p['slug']);
                    $im += ['hint' => 'auto', 'alt' => ['en' => '', 'fa' => ''], 'caption' => ['en' => '', 'fa' => '']];
                    $p['images'][] = $im;
                    $added++;
                } catch (RuntimeException $ex) {
                    $errors[] = $ex->getMessage();
                }
            }
            if ($added) {
                save_project($p);
            }
            redirect($back, ($added ? fa_digits((string)$added) . ' عکس اضافه شد. برای هر عکس «توضیح برای نابینایان» را بنویسید. ' : '') . implode(' ', $errors), $errors ? 'error' : 'ok');
        }
        if ($do === 'order') {
            $order = array_values(array_filter(explode(',', post('order'))));
            usort($p['images'], static function ($a, $b) use ($order) {
                $ia = array_search($a['id'] ?? '', $order, true);
                $ib = array_search($b['id'] ?? '', $order, true);
                return ($ia === false ? 999 : $ia) <=> ($ib === false ? 999 : $ib);
            });
            save_project($p);
            redirect($back, 'ترتیب عکس‌ها ذخیره شد.');
        }
        $i = find_photo($p, post('id'));
        if ($i === null) {
            redirect($back, 'این عکس پیدا نشد.', 'error');
        }
        if ($do === 'move') {
            $j = $i + (post('dir') === 'up' ? -1 : 1);
            if (isset($p['images'][$j])) {
                [$p['images'][$i], $p['images'][$j]] = [$p['images'][$j], $p['images'][$i]];
                save_project($p);
            }
            redirect($back . '#ph-' . post('id'));
        }
        if ($do === 'cover') {
            if (($p['images'][$i]['type'] ?? '') === 'video') {
                redirect($back, 'کاور باید عکس باشد، نه ویدیو.', 'error');
            }
            $p['cover'] = $p['images'][$i]['src'];
            save_project($p);
            redirect($back, 'کاور مجموعه عوض شد.');
        }
        if ($do === 'delete') {
            $im = $p['images'][$i];
            array_splice($p['images'], $i, 1);
            if (!$p['images'] && !empty($p['published'])) {
                $p['published'] = false;
            }
            save_project($p);
            redirect($back, 'عکس از مجموعه برداشته شد.' . (!$p['images'] ? ' مجموعه دیگر عکسی ندارد و پیش‌نویس شد.' : ''));
        }
    }

    $n = count($p['images']);
    $html = '<p class="crumb"><a href="' . e(url('projects')) . '">مجموعه‌ها</a> ←</p>'
        . '<div class="bar"><h1>' . e(t($p['title'], 'fa')) . ' — عکس‌ها</h1><div class="row-btns"><a class="btn ghost small" href="' . e(url('project', ['slug' => $p['slug']])) . '">متن و تنظیمات</a>'
        . (!empty($p['published']) ? '<a class="btn ghost small" href="../fa/works/' . e($p['slug']) . '" target="_blank" rel="noopener">↗ دیدن روی سایت</a>' : '<span class="tag">پیش‌نویس</span>') . '</div></div>'
        . '<form method="post" enctype="multipart/form-data" action="' . e($back) . '" class="upload">' . csrf_field() . '<input type="hidden" name="do" value="upload">'
        . '<label class="lbl" for="photos">افزودن عکس</label><input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" multiple required data-video-dims> '
        . '<input type="hidden" name="dims" value="">'
        . '<button class="btn">آپلود</button>'
        . '<div class="help">می‌توانید چند عکس را با هم انتخاب کنید (JPEG، PNG یا WebP، هرکدام تا ' . fa_digits((string)MAX_IMAGE_MB) . ' مگابایت). سقف هر بار ارسال روی این هاست: '
        . e((string)ini_get('post_max_size')) . '. عکس‌ها به ترتیب نام فایل به آخر مجموعه اضافه می‌شوند. هیچ عکسی بریده نمی‌شود. ویدیو (MP4 یا WebM، تا ' . fa_digits((string)MAX_VIDEO_MB) . ' مگابایت و در حد سقف هاست) همان‌طور که هست ذخیره می‌شود؛ بهتر است کم‌حجم و H.264 باشد.</div></form>'
        . ($n ? '<p class="muted">ترتیب این صفحه همان ترتیب صفحه‌ی مجموعه در سایت است. عکس‌ها را با موس بکشید و «ذخیره‌ی ترتیب تازه» را بزنید، یا از ↑ ↓ استفاده کنید.</p>' : '')
        . '<div class="grid" data-sortable>';
    foreach ($p['images'] as $i => $im) {
        $isCover = $im['src'] === ($p['cover'] ?? '');
        $missing = trim((string)($im['alt']['fa'] ?? '')) === '' && trim((string)($im['alt']['en'] ?? '')) === '';
        $html .= '<div class="ph" id="ph-' . e($im['id']) . '" draggable="true" data-sort-id="' . e($im['id']) . '">'
            . '<div class="img">' . thumb($im) . '</div><div class="meta"><b>' . fa_digits(str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT)) . '</b> '
            . ($isCover ? '<span class="tag home">کاور</span> ' : '') . ($missing ? '<span class="tag warn">بدون توضیح</span> ' : '')
            . '<span class="muted" dir="ltr">' . (int)$im['w'] . '×' . (int)$im['h'] . '</span>'
            . (t($im['caption'] ?? null, 'fa') !== '' ? '<div class="cap">' . e(t($im['caption'], 'fa')) . '</div>' : '') . '</div>'
            . '<div class="row-btns">'
            . '<a class="btn small" href="' . e(url('photo', ['slug' => $p['slug'], 'id' => $im['id']])) . '">توضیح و کپشن</a>'
            . (!$isCover && ($im['type'] ?? '') !== 'video' ? post_button($back, 'کاور شود', ['do' => 'cover', 'id' => $im['id']]) : '')
            . ($i > 0 ? post_button($back, '↑', ['do' => 'move', 'dir' => 'up', 'id' => $im['id']], 'btn ghost small arrow') : '')
            . ($i < $n - 1 ? post_button($back, '↓', ['do' => 'move', 'dir' => 'down', 'id' => $im['id']], 'btn ghost small arrow') : '')
            . post_button($back, 'حذف', ['do' => 'delete', 'id' => $im['id']], 'btn danger small', 'این عکس از مجموعه برداشته شود؟')
            . '</div></div>';
    }
    $html .= '</div>';
    if (!$n) {
        $html .= '<p class="muted">هنوز عکسی در این مجموعه نیست.</p>';
    }
    $html .= '<form method="post" action="' . e($back) . '" data-sort-form hidden>' . csrf_field() . '<input type="hidden" name="do" value="order">'
        . '<input type="hidden" name="order" value="' . e(implode(',', array_column($p['images'], 'id'))) . '" data-sort-output>'
        . '<button class="btn">ذخیره‌ی ترتیب تازه</button></form>';
    page('عکس‌ها', $html);
}

function page_photo(bool $isPost): void
{
    $p = project_or_404();
    $i = find_photo($p, (string)($_GET['id'] ?? ''));
    if ($i === null) {
        redirect(url('photos', ['slug' => $p['slug']]), 'این عکس پیدا نشد.', 'error');
    }
    $im = $p['images'][$i];
    if ($isPost) {
        $im['alt'] = post_pair('alt');
        $im['caption'] = post_pair('caption');
        $im['text'] = post_paras('text');
        $im['install'] = post('install') === '1' && ($im['type'] ?? '') !== 'video';
        $p['images'][$i] = $im;
        if (post('cover') === '1' && ($im['type'] ?? '') !== 'video') {
            $p['cover'] = $im['src'];
        }
        save_project($p);
        $next = $p['images'][$i + 1]['id'] ?? null;
        redirect(post('then') === 'next' && $next ? url('photo', ['slug' => $p['slug'], 'id' => $next]) : url('photos', ['slug' => $p['slug']]) . '#ph-' . $im['id'], 'ذخیره شد.');
    }
    $hasNext = isset($p['images'][$i + 1]);
    $html = '<p class="crumb"><a href="' . e(url('projects')) . '">مجموعه‌ها</a> ← <a href="' . e(url('photos', ['slug' => $p['slug']])) . '">' . e(t($p['title'], 'fa')) . '</a> ←</p>'
        . '<h1>عکس ' . fa_digits(str_pad((string)($i + 1), 2, '0', STR_PAD_LEFT)) . '</h1>'
        . '<div class="photo-edit"><div class="preview">' . (($im['type'] ?? '') === 'video' ? '<video src="../' . e($im['src']) . '" controls playsinline preload="metadata"></video>' : '<img src="../' . e($im['sm'] ?? $im['src']) . '" alt="">') . '<div class="help" dir="ltr">' . (int)$im['w'] . ' × ' . (int)$im['h'] . ' px</div></div>'
        . '<form method="post" action="' . e(url('photo', ['slug' => $p['slug'], 'id' => $im['id']])) . '">' . csrf_field()
        . field_pair('alt', 'توضیح برای نابینایان و گوگل', $im['alt'] ?? null, 'area', 2, 'آن‌چه در عکس دیده می‌شود، در یک جمله. روی سایت نمایش داده نمی‌شود؛ صفحه‌خوان‌ها و گوگل آن را می‌خوانند.')
        . field_pair('caption', 'کپشن (زیر عکس)', $im['caption'] ?? null, 'text', 4, 'اختیاری. اگر خالی بماند فقط شماره‌ی عکس نمایش داده می‌شود.')
        . field_pair('text', 'یادداشت کنار عکس', $im['text'] ?? null, 'paras', 4, 'اختیاری. زیر گالری نمایش داده می‌شود، از همین عکس تا یادداشت بعدی.')
        . (($im['type'] ?? '') === 'video' ? '' : '<div class="field"><label class="choice inline-choice"><input type="checkbox" name="install" value="1"' . (!empty($im['install']) ? ' checked' : '') . '> این عکس «نمای چیدمان» است (جدا از گالری نمایش داده می‌شود)</label></div>')
        . '<div class="field"><label class="choice inline-choice"><input type="checkbox" name="cover" value="1"' . ($im['src'] === ($p['cover'] ?? '') ? ' checked disabled' : '') . '> کاور مجموعه باشد</label></div>'
        . '<button class="btn" name="then" value="list">ذخیره</button> '
        . ($hasNext ? '<button class="btn ghost" name="then" value="next">ذخیره و عکس بعدی ←</button>' : '')
        . '</form></div>';
    page('عکس', $html);
}

// ------------------------------------------------------------------ site texts

function page_site(bool $isPost): void
{
    $s = load_site_data();
    if ($isPost) {
        if (post('do') === 'portrait') {
            $files = files_list($_FILES['portrait'] ?? null);
            if (!$files) {
                redirect(url('site'), 'عکسی انتخاب نشده بود.', 'error');
            }
            $im = store_upload($files[0], 'about');
            $s['portrait'] = ['src' => $im['src'], 'sm' => $im['sm'], 'w' => $im['w'], 'h' => $im['h'], 'alt' => $s['portrait']['alt'] ?? ['en' => '', 'fa' => '']];
            save_data(DATA_DIR . '/site.json', $s);
            redirect(url('site') . '#portrait', 'پرتره عوض شد.');
        }
        if (post('do') === 'portrait_remove') {
            $s['portrait'] = null;
            save_data(DATA_DIR . '/site.json', $s);
            redirect(url('site') . '#portrait', 'پرتره از صفحه‌ی «درباره» برداشته شد.');
        }
        if (in_array(post('do'), ['pdf', 'pdf_remove'], true)) {
            $field = post('field') === 'portfolio_pdf' ? 'portfolio_pdf' : 'cv_pdf';
            try {
                $s[$field] = post('do') === 'pdf' ? store_pdf($_FILES['file'] ?? null, $field === 'cv_pdf' ? 'samira-dadashi-cv' : 'samira-dadashi-portfolio') : null;
            } catch (RuntimeException $e) {
                redirect(url('site') . '#' . $field, $e->getMessage(), 'error');
            }
            save_data(DATA_DIR . '/site.json', $s);
            redirect(url('site') . '#' . $field, 'ذخیره شد.');
        }
        $email = post('email');
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            redirect(url('site'), 'ایمیل درست نیست.', 'error');
        }
        foreach (['name', 'role', 'location', 'works_intro', 'contact_intro', 'footer_tagline', 'meta_description'] as $k) {
            $s[$k] = post_pair($k);
        }
        if ($s['name']['en'] === '' && $s['name']['fa'] === '') {
            redirect(url('site'), 'نام نمی‌تواند خالی باشد.', 'error');
        }
        $s['announcement'] = ['enabled' => post('ann_enabled') === '1', 'label' => post_pair('ann_label'), 'title' => post_pair('ann_title'),
                              'detail' => post_pair('ann_detail'), 'link' => post('ann_link')];
        if ($s['announcement']['link'] !== '' && !preg_match('#^(https?://|/)#', $s['announcement']['link'])) {
            redirect(url('site') . '#announce', 'پیوند باید با https:// شروع شود.', 'error');
        }
        if ($s['announcement']['enabled'] && $s['announcement']['title']['en'] === '' && $s['announcement']['title']['fa'] === '') {
            redirect(url('site') . '#announce', 'برای روشن کردن کادر خبر، عنوان را بنویسید.', 'error');
        }
        $color = strtolower(post('accent'));
        if (post('accent_on') !== '1' || !preg_match('/^#[0-9a-f]{6}$/', $color)) {
            $s['accent'] = '';
        } elseif (contrast_on_paper($color) < 4.5) {
            redirect(url('site') . '#accent', 'این رنگ روی زمینه‌ی روشن سایت خوانا نیست؛ رنگ تیره‌تری انتخاب کنید. بقیه‌ی تغییرات هم ذخیره نشد.', 'error');
        } else {
            $s['accent'] = $color;
        }
        $s['biography'] = post_paras('biography');
        $s['statement'] = post_paras('statement');
        $s['bio_short'] = post_paras('bio_short');
        $s['email'] = $email;
        $s['instagram'] = ltrim(preg_replace('#^https?://(www\.)?instagram\.com/#i', '', trim(post('instagram'), '/ ')), '@');
        if (!empty($s['portrait'])) {
            $s['portrait']['alt'] = post_pair('portrait_alt');
        }
        save_data(DATA_DIR . '/site.json', $s);
        redirect(url('site'), 'ذخیره شد.');
    }
    $portrait = $s['portrait'] ?? null;
    $html = '<h1>درباره و متن‌های سایت</h1>'
        . '<form method="post" action="' . e(url('site')) . '">' . csrf_field()
        . '<h2>نام و معرفی</h2>'
        . field_pair('name', 'نام', $s['name'] ?? null)
        . field_pair('role', 'عنوان', $s['role'] ?? null, 'text', 4, 'زیر نام در بالای صفحه.')
        . field_pair('location', 'شهر', $s['location'] ?? null)
        . '<div class="field" id="accent"><span class="lbl">رنگ تأکیدی سایت</span>'
        . '<label class="choice inline-choice"><input type="checkbox" name="accent_on" value="1"' . (accent() ? ' checked' : '') . '> رنگ داشته باشد</label> '
        . '<input type="color" name="accent" aria-label="انتخاب رنگ" value="' . e(accent() ?? '#101010') . '">'
        . '<div class="help">اگر تیک نخورد، سایت سیاه‌وسفید می‌ماند. رنگ فقط روی نام، منو و پیوندها می‌آید. رنگ‌های روشن (ناخوانا) پذیرفته نمی‌شوند.</div></div>'
        . '<h2>صفحه‌ی «درباره»</h2>'
        . field_pair('biography', 'بیوگرافی', $s['biography'] ?? null, 'paras', 10, 'در صفحه‌ی «درباره» نمایش داده می‌شود.')
        . field_pair('bio_short', 'بیوگرافی کوتاه (۸۰ تا ۱۲۰ کلمه، اختیاری)', $s['bio_short'] ?? null, 'paras', 6, 'در صفحه‌ی اول (زیر عکس) هم می‌آید؛ اگر خالی باشد پاراگراف اول بیوگرافی نشان داده می‌شود. اگر پر شود، در «درباره» به‌جای بیوگرافی بلند می‌آید؛ بیوگرافی بلند در رزومه می‌ماند.')
        . field_pair('statement', 'بیانیه‌ی هنرمند', $s['statement'] ?? null, 'paras', 6, 'متن خود هنرمند درباره‌ی کارش؛ در صفحه‌ی «درباره» می‌آید. اگر خالی بماند نمایش داده نمی‌شود.')
        . ($portrait ? field_pair('portrait_alt', 'توضیح پرتره (برای نابینایان)', $portrait['alt'] ?? null, 'text') : '')
        . '<h2>متن‌های کوتاه صفحه‌ها</h2>'
        . field_pair('works_intro', 'مقدمه‌ی صفحه‌ی «آثار»', $s['works_intro'] ?? null, 'area', 2)
        . field_pair('contact_intro', 'مقدمه‌ی صفحه‌ی «تماس»', $s['contact_intro'] ?? null, 'area', 2)
        . field_pair('footer_tagline', 'جمله‌ی پایین صفحه‌ها (جز صفحه‌ی اول)', $s['footer_tagline'] ?? null)
        . field_pair('meta_description', 'توضیح سایت در گوگل', $s['meta_description'] ?? null, 'area', 2, 'حدود ۱۵۰ حرف.')
        . '<h2 id="announce">کادر «خبر» (نمایشگاه یا رویداد جاری)</h2>'
        . '<p class="muted">کادر کوچکی در گوشه‌ی پایین همه‌ی صفحه‌ها، برای خبر یک نمایشگاه یا رویداد. بازدیدکننده می‌تواند آن را ببندد. فقط وقتی دیده می‌شود که تیک زیر را بزنید.</p>'
        . '<div class="field"><label class="choice inline-choice"><input type="checkbox" name="ann_enabled" value="1"' . (!empty($s['announcement']['enabled']) ? ' checked' : '') . '> نمایش داده شود</label></div>'
        . field_pair('ann_label', 'برچسب کوتاه', $s['announcement']['label'] ?? null, 'text', 4, 'مثلاً «نمایشگاه جاری» / Now exhibiting')
        . field_pair('ann_title', 'عنوان', $s['announcement']['title'] ?? null, 'text', 4, 'نام نمایشگاه یا رویداد.')
        . field_pair('ann_detail', 'جزئیات', $s['announcement']['detail'] ?? null, 'text', 4, 'مثلاً نام گالری، شهر و تاریخ.')
        . field_text('ann_link', 'پیوند (اختیاری)', (string)($s['announcement']['link'] ?? ''), 'نشانی کامل صفحه‌ی نمایشگاه، با https://')
        . '<h2>تماس</h2>'
        . field_text('email', 'ایمیل', (string)($s['email'] ?? ''), 'پیام‌های فرم تماس به این نشانی فرستاده می‌شوند.', 'ltr', 'email')
        . field_text('instagram', 'اینستاگرام', (string)($s['instagram'] ?? ''), 'فقط نام کاربری، بدون @؛ مثلاً samiradadashi')
        . '<button class="btn">ذخیره‌ی متن‌ها</button></form>'
        . '<h2 id="portrait">پرتره</h2><div class="portrait">' . ($portrait ? '<img src="../' . e($portrait['sm'] ?? $portrait['src']) . '" alt="">' : '<p class="muted">پرتره‌ای نیست.</p>') . '</div>'
        . '<form method="post" enctype="multipart/form-data" action="' . e(url('site')) . '" class="upload">' . csrf_field() . '<input type="hidden" name="do" value="portrait">'
        . '<label class="lbl" for="portrait-file">عکس تازه</label><input id="portrait-file" type="file" name="portrait" accept="image/jpeg,image/png,image/webp" required> <button class="btn">جایگزین شود</button></form>'
        . ($portrait ? post_button(url('site'), 'برداشتن پرتره', ['do' => 'portrait_remove'], 'btn danger small', 'پرتره از صفحه‌ی «درباره» برداشته شود؟') : '')
        . '<h2>فایل‌های دانلودی</h2>'
        . pdf_box(url('site'), 'cv_pdf', 'رزومه (PDF)', $s['cv_pdf'] ?? null)
        . pdf_box(url('site'), 'portfolio_pdf', 'منتخب آثار (PDF)', $s['portfolio_pdf'] ?? null);
    page('متن‌های سایت', $html);
}

function page_cv(bool $isPost): void
{
    $s = load_site_data();
    if ($isPost) {
        $s['education'] = post_lines('education');
        $s['cv'] = ['projects' => post_lines('projects'), 'exhibitions' => post_lines('exhibitions'),
                    'publications' => post_lines('publications'), 'awards' => post_lines('awards')];
        save_data(DATA_DIR . '/site.json', $s);
        redirect(url('cv'), 'ذخیره شد.');
    }
    $cv = $s['cv'] ?? [];
    $html = '<h1>رزومه</h1><p class="muted">بخش «معرفی» رزومه همان بیوگرافی است. هر بخشی که خالی بماند، روی سایت نمایش داده نمی‌شود. '
        . 'هر مورد را در یک خط بنویسید؛ مثلاً «۱۴۰۳ — نمایشگاه گروهی …، گالری …، تهران».</p>'
        . '<form method="post" action="' . e(url('cv')) . '">' . csrf_field()
        . field_pair('education', 'تحصیلات', $s['education'] ?? null, 'lines')
        . field_pair('projects', 'پروژه‌های منتخب', $cv['projects'] ?? null, 'lines')
        . field_pair('exhibitions', 'نمایشگاه‌ها', $cv['exhibitions'] ?? null, 'lines', 6)
        . field_pair('publications', 'انتشارات', $cv['publications'] ?? null, 'lines')
        . field_pair('awards', 'جوایز و گرنت‌ها', $cv['awards'] ?? null, 'lines')
        . '<button class="btn">ذخیره</button></form>';
    page('رزومه', $html);
}

// ------------------------------------------------------------------ journal

function page_notes(bool $isPost): void
{
    $notes = load_notes();
    if ($isPost) {
        if (post('do') === 'toggle') {
            $s = load_site_data();
            $s['texts_enabled'] = post('enabled') === '1';
            save_data(DATA_DIR . '/site.json', $s);
            redirect(url('notes'), $s['texts_enabled'] ? 'بخش «متن‌ها» روی سایت فعال شد.' : 'بخش «متن‌ها» از سایت برداشته شد.');
        }
        if (post('do') === 'create') {
            $title = post_pair('title');
            if ($title['en'] === '' && $title['fa'] === '') {
                redirect(url('notes'), 'یک عنوان بنویسید.', 'error');
            }
            $slug = unique_slug($title['en'], array_column($notes, 'slug'), 'note-' . (count($notes) + 1));
            $notes[] = ['slug' => $slug, 'published' => false, 'date' => date('Y-m-d'), 'title' => $title, 'kicker' => ['en' => '', 'fa' => ''],
                        'pull' => ['en' => '', 'fa' => ''], 'body' => ['en' => [], 'fa' => []]];
            save_data(DATA_DIR . '/notes.json', $notes);
            redirect(url('note', ['slug' => $slug]), 'ساخته شد. متن را بنویسید و «منتشر شود» را تیک بزنید.');
        }
        if (post('do') === 'delete') {
            $notes = array_values(array_filter($notes, static fn($n) => $n['slug'] !== post('slug')));
            save_data(DATA_DIR . '/notes.json', $notes);
            redirect(url('notes'), 'متن حذف شد.');
        }
    }
    usort($notes, static fn($a, $b) => strcmp((string)$b['date'], (string)$a['date']));
    $on = !empty(load_site_data()['texts_enabled']);
    $html = '<h1>مقاله و ترجمه</h1>'
        . '<p class="muted">بخش «متن‌ها» ' . ($on ? '<span class="tag ok">فعال است</span> و وقتی دست‌کم یک متن منتشرشده باشد در منوی سایت دیده می‌شود.' : '<span class="tag">خاموش است</span> و در سایت دیده نمی‌شود.') . '</p>'
        . post_button(url('notes'), $on ? 'خاموش کردن بخش' : 'فعال کردن بخش روی سایت', ['do' => 'toggle', 'enabled' => $on ? '0' : '1'], $on ? 'btn ghost' : 'btn')
        . '<p class="muted">برای ترجمه، اجازه‌ی نویسنده یا ناشر متن اصلی را بگیرید. متنی که فقط فارسی نوشته شود فقط در سایت فارسی می‌آید.</p><div class="list">';
    if (!$notes) {
        $html .= '<p class="muted">هنوز متنی نیست.</p>';
    }
    foreach ($notes as $n) {
        $html .= '<div class="row"><div class="grow"><b>' . e(t($n['title'], 'fa')) . '</b> <span class="muted">' . e(fa_digits((string)$n['date'])) . '</span> '
            . (!empty($n['published']) ? '<span class="tag ok">منتشرشده</span>' : '<span class="tag">پیش‌نویس</span>') . '</div><div class="actions">'
            . '<a class="btn small" href="' . e(url('note', ['slug' => $n['slug']])) . '">ویرایش</a>'
            . post_button(url('notes'), 'حذف', ['do' => 'delete', 'slug' => $n['slug']], 'btn danger small', 'این متن حذف شود؟') . '</div></div>';
    }
    $html .= '</div><h2>متن تازه</h2><form method="post" action="' . e(url('notes')) . '">' . csrf_field() . '<input type="hidden" name="do" value="create">'
        . field_pair('title', 'عنوان', null) . '<button class="btn">ساختن</button></form>';
    page('مقاله و ترجمه', $html);
}

function page_note(bool $isPost): void
{
    $notes = load_notes();
    $k = array_search((string)($_GET['slug'] ?? ''), array_column($notes, 'slug'), true);
    if ($k === false) {
        redirect(url('notes'), 'این متن پیدا نشد.', 'error');
    }
    $n = $notes[$k];
    if ($isPost) {
        $date = post('date');
        $n['title'] = post_pair('title');
        $n['kicker'] = post_pair('kicker');
        $n['pull'] = post_pair('pull');
        $n['body'] = post_paras('body');
        $n['author'] = post_pair('author');
        $n['source'] = trim(post('source'));
        $n['date'] = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : $n['date'];
        $n['published'] = post('published') === '1';
        $notes[$k] = $n;
        save_data(DATA_DIR . '/notes.json', $notes);
        redirect(url('note', ['slug' => $n['slug']]), 'ذخیره شد.');
    }
    $html = '<p class="crumb"><a href="' . e(url('notes')) . '">مقاله و ترجمه</a> ←</p><h1>' . e(t($n['title'], 'fa')) . '</h1>'
        . '<form method="post" action="' . e(url('note', ['slug' => $n['slug']])) . '">' . csrf_field()
        . field_pair('title', 'عنوان', $n['title'])
        . field_pair('kicker', 'برچسب کوتاه (بالای عنوان)', $n['kicker'] ?? null)
        . field_text('date', 'تاریخ (میلادی)', (string)$n['date'], 'به شکل 2026-03-01. روی سایت فارسی به تاریخ شمسی نمایش داده می‌شود.', 'ltr', 'date')
        . field_pair('author', 'نویسنده‌ی متن اصلی (فقط برای ترجمه)', $n['author'] ?? null, 'text', 4, 'اگر پر شود، نام شما به‌عنوان مترجم کنارش می‌آید.')
        . field_text('source', 'منبع (اختیاری)', (string)($n['source'] ?? ''), 'نشانی کامل یا عنوان کتاب و نشریه‌ی اصلی.')
        . field_pair('pull', 'جمله‌ی برجسته (اختیاری)', $n['pull'] ?? null, 'area', 2)
        . field_pair('body', 'متن', $n['body'] ?? null, 'paras', 14)
        . '<div class="field"><label class="choice inline-choice"><input type="checkbox" name="published" value="1"' . (!empty($n['published']) ? ' checked' : '') . '> منتشر شود</label></div>'
        . '<button class="btn">ذخیره</button></form>';
    page('متن', $html);
}

// ------------------------------------------------------------------ messages

function page_messages(bool $isPost): void
{
    $file = PRIVATE_DIR . '/messages.php';
    if ($isPost) {
        $fh = fopen($file, 'c+');
        flock($fh, LOCK_EX);
        $msgs = read_json($file, []);
        foreach ($msgs as $k => $m) {
            if (($m['id'] ?? '') === post('id')) {
                if (post('do') === 'delete') {
                    unset($msgs[$k]);
                } else {
                    $msgs[$k]['read'] = post('do') === 'read';
                }
            }
        }
        write_json($file, array_values($msgs));
        flock($fh, LOCK_UN);
        fclose($fh);
        redirect(url('messages'));
    }
    $msgs = read_json($file, []);
    $html = '<h1>پیام‌ها</h1><p class="muted">پیام‌های فرم تماس سایت. هر پیام به ایمیل سایت هم فرستاده می‌شود؛ اگر به ایمیل نرسید، پوشه‌ی Spam را نگاه کنید.</p>';
    if (!$msgs) {
        $html .= '<p class="muted">هنوز پیامی نرسیده است.</p>';
    }
    foreach (array_reverse($msgs) as $m) {
        $reply = $m['email'] !== '' ? '<a class="btn small" href="mailto:' . e($m['email']) . '?subject=' . e(rawurlencode('Re: your message')) . '">پاسخ با ایمیل</a>' : '';
        $html .= '<div class="msg' . (empty($m['read']) ? ' unread' : '') . '"><div class="msg-head"><b dir="auto">' . e($m['name']) . '</b>'
            . ($m['email'] !== '' ? ' · <a href="mailto:' . e($m['email']) . '" dir="ltr">' . e($m['email']) . '</a>' : ' · <span class="muted">بدون ایمیل</span>')
            . (!empty($m['topic']) ? ' · <span class="tag">' . e($m['topic']) . '</span>' : '')
            . ' · <span class="muted">' . e(fa_digits((string)$m['date'])) . '</span></div>'
            . '<div class="msg-body" dir="auto">' . nl2br(e($m['message'])) . '</div><div class="row-btns">' . $reply
            . post_button(url('messages'), empty($m['read']) ? 'خوانده شد' : 'نخوانده', ['id' => $m['id'], 'do' => empty($m['read']) ? 'read' : 'unread'])
            . post_button(url('messages'), 'حذف', ['id' => $m['id'], 'do' => 'delete'], 'btn danger small', 'این پیام حذف شود؟') . '</div></div>';
    }
    page('پیام‌ها', $html);
}

// ------------------------------------------------------------------ backups

function page_backups(bool $isPost): void
{
    $files = glob(BACKUP_DIR . '/*--*.php') ?: [];
    usort($files, static fn($a, $b) => (substr(basename($b), strpos(basename($b), '--')) <=> substr(basename($a), strpos(basename($a), '--'))));
    if ($isPost && post('do') === 'restore') {
        $name = basename(post('file'));
        $path = BACKUP_DIR . '/' . $name;
        $b = preg_match('/^[a-z0-9-]+--\d{8}-\d{6}-[0-9a-f]+\.php$/', $name) && is_file($path) ? read_json($path) : null;
        $rel = (string)($b['file'] ?? '');
        if (!is_array($b) || !preg_match('#^(site|notes|projects/[a-z0-9-]+)\.json$#', $rel) || !is_array($b['data'] ?? null)) {
            redirect(url('backups'), 'این نسخه پیدا نشد یا خراب است.', 'error');
        }
        save_data(DATA_DIR . '/' . $rel, $b['data']);
        redirect(url('backups'), 'نسخه‌ی پشتیبان برگردانده شد.');
    }
    $labels = static function (string $key): string {
        if ($key === 'site') {
            return 'متن‌های سایت و رزومه';
        }
        if ($key === 'notes') {
            return 'مقاله و ترجمه';
        }
        return 'مجموعه‌ی ' . substr($key, 8);
    };
    $html = '<h1>نسخه‌های پشتیبان</h1><p class="muted">قبل از هر ذخیره، یک نسخه از همان بخش نگه داشته می‌شود (۸۰ نسخه‌ی آخر). '
        . 'برگرداندن یک نسخه، خودش هم قبلش یک نسخه‌ی پشتیبان می‌سازد. مجموعه‌ی حذف‌شده هم از همین‌جا برمی‌گردد.</p><div class="list">';
    if (!$files) {
        $html .= '<p class="muted">هنوز نسخه‌ای نیست؛ با اولین ذخیره ساخته می‌شود.</p>';
    }
    foreach (array_slice($files, 0, 80) as $f) {
        $name = basename($f);
        if (!preg_match('/^([a-z0-9-]+)--(\d{8})-(\d{6})/', $name, $m)) {
            continue;
        }
        $when = substr($m[2], 0, 4) . '/' . substr($m[2], 4, 2) . '/' . substr($m[2], 6, 2) . ' ' . substr($m[3], 0, 2) . ':' . substr($m[3], 2, 2);
        $html .= '<div class="row"><div class="grow"><b>' . e($labels($m[1])) . '</b> <span class="muted">' . e(fa_digits($when)) . '</span></div><div class="actions">'
            . post_button(url('backups'), 'برگرداندن', ['file' => $name, 'do' => 'restore'], 'btn ghost small', 'این بخش به این نسخه برگردد؟') . '</div></div>';
    }
    page('نسخه‌های پشتیبان', $html . '</div>');
}
