<?php
declare(strict_types=1);

define('BAHAR_ADMIN', true);
require __DIR__ . '/lib.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");

// PHP fatal errors (e.g. out of memory on a huge photo) are not exceptions: still show a readable page.
register_shutdown_function(static function (): void {
    $err = error_get_last();
    if (!$err || !in_array($err['type'], [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_RECOVERABLE_ERROR], true)) {
        return;
    }
    error_log('[bahar-admin] fatal: ' . $err['message']);
    $msg = str_contains($err['message'], 'memory') ? 'حافظهٔ هاست برای پردازش این عکس کافی نبود. عکس را کوچک‌تر کنید (مثلاً عرض ۲۵۰۰ پیکسل) و دوباره آپلود کنید.'
        : (str_contains($err['message'], 'Maximum execution time') ? 'پردازش بیش از حد طول کشید. تعداد کمتری عکس را با هم آپلود کنید.' : 'خطای سرور: ' . $err['message']);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><link rel="stylesheet" href="style.css?v=' . PANEL_VERSION . '"></head><body><main class="main solo">'
        . '<h1>ذخیره نشد</h1><div class="flash error">' . htmlspecialchars($msg) . '</div><p><a href="javascript:history.back()">بازگشت</a> · <a href="?r=health">وضعیت هاست</a></p></main></body></html>';
});

try {
    ensure_private();
    route();
} catch (Throwable $ex) {
    error_log('[bahar-admin] ' . $ex->getMessage() . ' @ ' . $ex->getFile() . ':' . $ex->getLine());
    $msg = $ex instanceof RuntimeException ? $ex->getMessage() : 'خطای غیرمنتظره: ' . $ex->getMessage();
    page('خطا', '<h1>مشکلی پیش آمد</h1><div class="flash error">' . e($msg) . '</div><p><a href="?">بازگشت به داشبورد</a> · <a href="?r=health">وضعیت هاست</a></p>');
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
    $unread = 0;
    if ($nav && logged_in()) {
        foreach (read_json(PRIVATE_DIR . '/messages.php', []) as $m) {
            $unread += empty($m['read']) ? 1 : 0;
        }
    }
    $items = [
        ['dashboard', 'داشبورد'], ['site', 'متن‌های سایت'], ['series', 'مجموعه‌ها و عکس‌ها'], ['slides', 'اسلایدشوی صفحهٔ اول'],
        ['articles', 'نوشته‌ها'], ['bio', 'تحصیلات و سوابق'], ['news', 'رویدادها'],
        ['messages', 'پیام‌ها' . ($unread ? ' <span class="badge">' . fa_digits((string)$unread) . '</span>' : '')],
        ['backups', 'نسخه‌های پشتیبان'], ['health', 'وضعیت هاست'], ['password', 'تغییر رمز'],
    ];
    $cur = (string)($_GET['r'] ?? 'dashboard');
    $navHtml = '';
    if ($nav && logged_in()) {
        foreach ($items as [$r, $label]) {
            $navHtml .= '<a href="' . e(url($r)) . '"' . (str_starts_with($cur, rtrim($r, 's')) || $cur === $r ? ' class="on"' : '') . '>' . $label . '</a>';
        }
        $navHtml .= '<form method="post" action="' . e(url('logout')) . '">' . csrf_field() . '<button class="link">خروج</button></form>';
        $navHtml .= '<a class="view" href="../" target="_blank" rel="noopener">↗ دیدن سایت</a>';
    }
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>' . e($title) . ' — پنل مدیریت</title>'
        . '<link rel="stylesheet" href="../fonts/fonts.css"><link rel="stylesheet" href="style.css?v=' . PANEL_VERSION . '"></head>'
        . '<body data-max-file="' . min(ini_bytes('upload_max_filesize'), MAX_IMAGE_MB << 20) . '" data-max-post="' . ini_bytes('post_max_size')
        . '" data-max-count="' . (int)ini_get('max_file_uploads') . '">'
        . ($navHtml ? '<aside class="side"><div class="brand">پنل سایت بهار</div><nav>' . $navHtml . '</nav></aside>' : '')
        . '<main class="' . ($navHtml ? 'main' : 'main solo') . '">'
        . ($flash ? '<div class="flash ' . e($flash[1]) . '">' . e($flash[0]) . '</div>' : '')
        . $body . '<footer class="ver">نسخهٔ پنل ' . e(fa_digits(PANEL_VERSION)) . '</footer></main><script src="admin.js?v=' . PANEL_VERSION . '"></script></body></html>';
}

/** Two inputs (Persian, English) for one bilingual field. */
function field_pair(string $name, string $label, ?array $value, bool $area = false, int $rows = 4, string $help = ''): string
{
    $in = static function (string $lang) use ($name, $value, $area, $rows): string {
        $n = e($name . '_' . $lang);
        $v = e(pair_text($value, $lang));
        $dir = $lang === 'fa' ? 'rtl' : 'ltr';
        return $area
            ? '<textarea name="' . $n . '" rows="' . $rows . '" dir="' . $dir . '">' . $v . '</textarea>'
            : '<input type="text" name="' . $n . '" value="' . $v . '" dir="' . $dir . '">';
    };
    return '<div class="field"><label class="lbl">' . e($label) . '</label><div class="pair">'
        . '<div><span class="lang">فارسی</span>' . $in('fa') . '</div>'
        . '<div><span class="lang">English</span>' . $in('en') . '</div></div>'
        . ($help ? '<div class="help">' . e($help) . '</div>' : '') . '</div>';
}

function field_text(string $name, string $label, string $value, string $help = '', string $dir = 'ltr', string $type = 'text'): string
{
    return '<div class="field"><label class="lbl">' . e($label) . '</label><input type="' . e($type) . '" name="' . e($name) . '" value="' . e($value) . '" dir="' . e($dir) . '">'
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

function thumb(?array $p): string
{
    return !empty($p['thumb_url']) ? '<img src="../' . e($p['thumb_url']) . '" alt="" loading="lazy">' : '<span class="noimg">بدون عکس</span>';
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
                'ذخیره نشد: حجم عکس(هایی) که فرستادید از سقف هاست (' . ini_get('post_max_size') . ') بیشتر است. عکس کوچک‌تر یا تعداد کمتری عکس را با هم بفرستید؛ یا در cPanel ← Select PHP Version ← Options مقدار post_max_size را 64M کنید.', 'error');
        }
        check_csrf();
    }
    $auth = read_json(auth_file(), []);
    if (!empty($auth['must_change']) && $r !== 'password' && $r !== 'logout') {
        redirect(url('password'), 'لطفاً اول یک رمز تازه انتخاب کنید.', 'error');
    }

    match ($r) {
        'logout'       => do_logout(),
        'dashboard'    => page_dashboard(),
        'site'         => page_site($isPost),
        'series'       => page_series($isPost),
        'series_edit'  => page_series_edit($isPost),
        'photos'       => page_photos($isPost),
        'photo_edit'   => page_photo_edit($isPost),
        'slides'       => page_slides($isPost),
        'articles'     => page_articles($isPost),
        'article_edit' => page_article_edit($isPost),
        'bio'          => page_bio($isPost),
        'news'         => page_news($isPost),
        'messages'     => page_messages($isPost),
        'backups'      => page_backups($isPost),
        'password'     => page_password($isPost),
        'health'       => page_health(),
        default        => page('پیدا نشد', '<h1>این صفحه پیدا نشد</h1>'),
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
        if (mb_strlen($p1) < 10) {
            $error = 'رمز باید حداقل ۱۰ حرف باشد.';
        } elseif ($p1 !== $p2) {
            $error = 'دو رمز یکسان نیستند.';
        } elseif (!is_writable(SITE_ROOT . '/data') || !is_writable(DATA_FILE)) {
            $error = 'پوشهٔ data قابل نوشتن نیست. در File Manager دسترسی آن را روی 755 و فایل‌هایش را روی 644 بگذارید.';
        } else {
            write_json(auth_file(), ['hash' => password_hash($p1, PASSWORD_DEFAULT), 'must_change' => false, 'created' => date('c')]);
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
        . '<div class="field"><label class="lbl">رمز</label><input type="password" name="p1" autocomplete="new-password" required></div>'
        . '<div class="field"><label class="lbl">تکرار رمز</label><input type="password" name="p2" autocomplete="new-password" required></div>'
        . '<button class="btn">ذخیره و ورود</button></form></div>', false);
}

function page_login(bool $isPost): void
{
    $error = '';
    if ($isPost) {
        check_csrf();
        $key = 'login:' . client_ip();
        if (!rate_hit($key, 8, 900, false)) {
            $error = 'تعداد تلاش‌های ناموفق زیاد بود. ۱۵ دقیقهٔ دیگر دوباره امتحان کنید.';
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
        . '<div class="field"><label class="lbl">رمز</label><input type="password" name="password" autocomplete="current-password" required autofocus></div>'
        . '<button class="btn">ورود</button></form>'
        . '<p class="help">رمز را فراموش کرده‌اید؟ در File Manager فایل <code>admin/_private/auth.php</code> را پاک کنید؛ دفعهٔ بعد صفحهٔ انتخاب رمز تازه باز می‌شود.</p></div>', false);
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
            write_json(auth_file(), ['hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change' => false, 'created' => date('c')]);
            session_regenerate_id(true);
            redirect(url('dashboard'), 'رمز عوض شد.');
        }
    }
    page('تغییر رمز', '<h1>تغییر رمز</h1>' . ($error ? '<div class="flash error">' . e($error) . '</div>' : '')
        . '<form method="post" action="' . e(url('password')) . '" class="narrow">' . csrf_field()
        . '<div class="field"><label class="lbl">رمز فعلی</label><input type="password" name="current" autocomplete="current-password" required></div>'
        . '<div class="field"><label class="lbl">رمز تازه (حداقل ۱۰ حرف)</label><input type="password" name="p1" autocomplete="new-password" required></div>'
        . '<div class="field"><label class="lbl">تکرار رمز تازه</label><input type="password" name="p2" autocomplete="new-password" required></div>'
        . '<button class="btn">ذخیره</button></form>');
}

// ------------------------------------------------------------------ dashboard

function page_dashboard(): void
{
    $d = load_site();
    $photos = count(all_photos($d));
    $msgs = read_json(PRIVATE_DIR . '/messages.php', []);
    $unread = count(array_filter($msgs, static fn($m) => empty($m['read'])));
    $cards = [
        ['مجموعه', count($d['series']), url('series')], ['عکس', $photos, url('series')], ['اسلاید', count($d['home']), url('slides')],
        ['نوشته', count($d['articles']), url('articles')], ['پیام تازه', $unread, url('messages')],
    ];
    $html = '<h1>داشبورد</h1>';
    foreach (host_problems() as $prob) {
        $html .= '<div class="flash error">' . e($prob) . '</div>';
    }
    $html .= '<div class="cards">';
    foreach ($cards as [$label, $n, $href]) {
        $html .= '<a class="card" href="' . e($href) . '"><b>' . fa_digits((string)$n) . '</b><span>' . e($label) . '</span></a>';
    }
    $html .= '</div><div class="note"><b>راهنما:</b> هر تغییری که ذخیره کنید، همان لحظه روی سایت دیده می‌شود (اگر نشد، صفحهٔ سایت را یک بار Refresh کنید). '
        . 'قبل از هر ذخیره یک نسخهٔ پشتیبان ساخته می‌شود؛ اگر اشتباهی شد از «نسخه‌های پشتیبان» برگردانید.</div>';
    page('داشبورد', $html);
}

// ------------------------------------------------------------------ site texts & portrait

function page_site(bool $isPost): void
{
    $d = load_site();
    $blocks = $d['contact']['blocks'];
    $blockIdx = static function (string $key) use (&$blocks): int {
        foreach ($blocks as $i => $b) {
            if ($b['key'] === $key) {
                return $i;
            }
        }
        $blocks[] = ['key' => $key, 'head' => $key === 'studio' ? ['en' => 'Studio', 'fa' => 'استودیو'] : ['en' => 'Gallery representation', 'fa' => 'نمایندگی گالری'], 'body' => ['en' => null, 'fa' => null]];
        return count($blocks) - 1;
    };
    $si = $blockIdx('studio');
    $ri = $blockIdx('representation');

    if ($isPost) {
        $d['site']['name'] = post_pair('name');
        if (!$d['site']['name']['fa'] && !$d['site']['name']['en']) {
            redirect(url('site'), 'نام سایت نمی‌تواند خالی باشد.', 'error');
        }
        $d['site']['description'] = post_pair('description');
        $d['site']['copyright'] = post_pair('copyright');
        $d['site']['default_lang'] = post('default_lang') === 'en' ? 'en' : 'fa';
        $insta = ltrim(post('instagram'), '@');
        if ($insta !== '' && !preg_match('/^[A-Za-z0-9._]{1,30}$/', $insta)) {
            redirect(url('site'), 'نام کاربری اینستاگرام فقط می‌تواند حروف انگلیسی، عدد، نقطه و _ داشته باشد.', 'error');
        }
        $d['site']['instagram'] = $insta;
        $d['bio']['headline'] = post_pair('headline');
        $d['bio']['body'] = post_pair('bio_body');
        $d['site']['texts']['portrait_caption'] = post_pair('portrait_caption');
        $d['site']['texts']['privacy_note'] = post_pair('privacy_note');
        $d['site']['texts']['reply_note'] = post_pair('reply_note');
        $blocks[$si]['body'] = post_pair('studio');
        $blocks[$ri]['body'] = post_pair('representation');
        $d['contact']['blocks'] = $blocks;
        $photoError = '';
        $files = files_list($_FILES['portrait'] ?? null);
        if ($files) {
            try {
                $img = store_upload($files[0], 'portrait');
                delete_image($d['bio']['portrait_url'] ?? null);
                delete_image(preg_replace('/\.jpg$/', '-thumb.jpg', (string)($d['bio']['portrait_url'] ?? '')));
                $d['bio']['portrait_url'] = $img['image_url'];
            } catch (RuntimeException $ex) {
                $photoError = $ex->getMessage();
            }
        }
        save_site($d);
        redirect(url('site'), $photoError ? 'متن‌ها ذخیره شد، ولی پرتره عوض نشد: ' . $photoError : 'متن‌های سایت ذخیره شد.' . ($files ? ' پرتره هم عوض شد.' : ''), $photoError ? 'error' : 'ok');
    }

    $t = $d['site']['texts'];
    $html = '<h1>متن‌های سایت</h1><form method="post" enctype="multipart/form-data" action="' . e(url('site')) . '">' . csrf_field()
        . '<h2>عمومی</h2>'
        . field_pair('name', 'نام سایت / هنرمند', $d['site']['name'])
        . field_pair('description', 'توضیح کوتاه سایت (برای گوگل و پیش‌نمایش لینک)', $d['site']['description'], true, 2)
        . field_pair('copyright', 'متن کپی‌رایت پایین صفحه', $d['site']['copyright'], false, 4, 'به‌جای سال بنویسید {year} تا همیشه سال جاری نمایش داده شود.')
        . '<div class="field"><label class="lbl">زبان پیش‌فرض سایت</label><select name="default_lang">'
        . '<option value="fa"' . (($d['site']['default_lang'] ?? 'fa') === 'fa' ? ' selected' : '') . '>فارسی</option>'
        . '<option value="en"' . (($d['site']['default_lang'] ?? '') === 'en' ? ' selected' : '') . '>English</option></select></div>'
        . field_text('instagram', 'اینستاگرام (فقط نام کاربری)', (string)($d['site']['instagram'] ?? ''), 'مثلاً @bahar.aflatounian — خالی بگذارید تا اینستاگرام در سایت نمایش داده نشود.')
        . '<h2>صفحهٔ درباره</h2>'
        . '<div class="field"><label class="lbl">پرتره</label><div class="portrait">' . (!empty($d['bio']['portrait_url']) ? '<img src="../' . e($d['bio']['portrait_url']) . '" alt="">' : '<span class="noimg">بدون عکس</span>')
        . '</div><input type="file" name="portrait" accept="image/jpeg,image/png,image/webp"><div class="help">برای عوض کردن پرتره یک عکس انتخاب کنید.</div></div>'
        . field_pair('portrait_caption', 'کپشن پرتره / نام عکاس', $t['portrait_caption'] ?? null)
        . field_pair('headline', 'عنوان (زیر «درباره»)', $d['bio']['headline'])
        . field_pair('bio_body', 'متن بیوگرافی', $d['bio']['body'], true, 10, 'برای پاراگراف تازه یک خط خالی بگذارید.')
        . '<h2>صفحهٔ تماس</h2>'
        . field_pair('studio', 'بلوک «استودیو» (ایمیل، آدرس…)', $blocks[$si]['body'], true, 4, 'هر مورد در یک خط. ایمیل‌ها و آدرس‌های وب در سایت قابل کلیک می‌شوند. فرم تماس به اولین ایمیلِ این بلوک ارسال می‌شود.')
        . field_pair('representation', 'بلوک «نمایندگی گالری» (اختیاری)', $blocks[$ri]['body'], true, 3)
        . field_pair('reply_note', 'یادداشت زیر فرم (مثلاً زمان پاسخ‌گویی)', $t['reply_note'] ?? null)
        . field_pair('privacy_note', 'متن حریم خصوصی زیر فرم', $t['privacy_note'] ?? null, true, 2)
        . '<button class="btn">ذخیره</button></form>';
    page('متن‌های سایت', $html);
}

// ------------------------------------------------------------------ series

function page_series(bool $isPost): void
{
    $d = load_site();
    if ($isPost) {
        $slug = post('slug');
        $i = find_series_index($d, $slug);
        if ($i === null) {
            redirect(url('series'), 'مجموعه پیدا نشد.', 'error');
        }
        $act = post('do');
        if ($act === 'up' || $act === 'down') {
            $j = $act === 'up' ? $i - 1 : $i + 1;
            if (isset($d['series'][$j])) {
                [$d['series'][$i], $d['series'][$j]] = [$d['series'][$j], $d['series'][$i]];
                save_site($d);
            }
            redirect(url('series'));
        }
        if ($act === 'delete') {
            foreach ($d['series'][$i]['photos'] as $p) {
                delete_image($p['image_url']);
                delete_image($p['thumb_url']);
            }
            array_splice($d['series'], $i, 1);
            save_site($d);
            redirect(url('series'), 'مجموعه حذف شد.');
        }
    }
    $html = '<div class="bar"><h1>مجموعه‌ها</h1><a class="btn" href="' . e(url('series_edit')) . '">+ مجموعهٔ تازه</a></div>';
    if (!$d['series']) {
        $html .= '<p class="muted">هنوز مجموعه‌ای نیست.</p>';
    }
    $html .= '<div class="list">';
    foreach ($d['series'] as $i => $s) {
        $html .= '<div class="row"><div class="thumb">' . thumb($s['photos'][0] ?? null) . '</div><div class="grow"><b>' . e(pair_text($s['title'], 'fa') ?: pair_text($s['title'], 'en')) . '</b>'
            . '<div class="muted">' . fa_digits((string)$s['year']) . ' · ' . fa_digits((string)count($s['photos'])) . ' عکس</div></div><div class="actions">'
            . '<a class="btn small" href="' . e(url('photos', ['slug' => $s['slug']])) . '">عکس‌ها</a>'
            . '<a class="btn ghost small" href="' . e(url('series_edit', ['slug' => $s['slug']])) . '">ویرایش متن</a>'
            . ($i > 0 ? post_button(url('series'), '↑', ['slug' => $s['slug'], 'do' => 'up']) : '')
            . ($i < count($d['series']) - 1 ? post_button(url('series'), '↓', ['slug' => $s['slug'], 'do' => 'down']) : '')
            . post_button(url('series'), 'حذف', ['slug' => $s['slug'], 'do' => 'delete'], 'btn danger small', 'این مجموعه و همهٔ عکس‌هایش حذف شود؟')
            . '</div></div>';
    }
    page('مجموعه‌ها', $html . '</div>');
}

function page_series_edit(bool $isPost): void
{
    $d = load_site();
    $slug = (string)($_GET['slug'] ?? '');
    $i = $slug !== '' ? find_series_index($d, $slug) : null;
    if ($slug !== '' && $i === null) {
        redirect(url('series'), 'مجموعه پیدا نشد.', 'error');
    }
    $s = $i !== null ? $d['series'][$i] : ['slug' => '', 'year' => (int)date('Y'), 'title' => null, 'blurb' => null, 'tags' => null, 'statement' => null, 'credits' => null, 'photos' => []];

    if ($isPost) {
        $title = post_pair('title');
        if (!$title['fa'] && !$title['en']) {
            redirect(url('series_edit', $slug ? ['slug' => $slug] : []), 'عنوان مجموعه لازم است.', 'error');
        }
        $year = (int)en_digits(post('year'));
        if ($year < 1900 || $year > 2100) {
            redirect(url('series_edit', $slug ? ['slug' => $slug] : []), 'سال را به میلادی بنویسید، مثلاً 2024.', 'error');
        }
        $s['title'] = $title;
        $s['year'] = $year;
        $s['blurb'] = post_pair('blurb');
        $s['tags'] = post_pair('tags');
        $s['statement'] = post_pair('statement');
        $s['credits'] = post_pair('credits');
        if ($i === null) {
            $new = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', (string)$title['en'] ?: 'series'), '-')) ?: 'series';
            $base = $new;
            for ($k = 2; find_series_index($d, $new) !== null; $k++) {
                $new = $base . '-' . $k;
            }
            $s['slug'] = $new;
            $s['id'] = next_id($d['series']);
            $s['palette'] = 'warm';
            $d['series'][] = $s;
        } else {
            $d['series'][$i] = $s;
        }
        save_site($d);
        redirect(url('photos', ['slug' => $s['slug']]), 'مجموعه ذخیره شد.' . ($i === null ? ' حالا عکس‌هایش را آپلود کنید.' : ''));
    }

    $html = '<div class="bar"><h1>' . ($i === null ? 'مجموعهٔ تازه' : 'ویرایش مجموعه') . '</h1><a href="' . e(url('series')) . '">→ همهٔ مجموعه‌ها</a></div>'
        . '<form method="post" action="' . e(url('series_edit', $slug ? ['slug' => $slug] : [])) . '">' . csrf_field()
        . field_pair('title', 'عنوان', $s['title'], false, 4, $i === null ? 'عنوان انگلیسی برای ساختن آدرس صفحه هم استفاده می‌شود.' : '')
        . field_text('year', 'سال (میلادی)', (string)$s['year'], 'مثلاً 2024')
        . field_pair('blurb', 'توضیح کوتاه (در فهرست مجموعه‌ها)', $s['blurb'], true, 2)
        . field_pair('tags', 'خط برچسب (اختیاری)', $s['tags'], false, 4, 'مثلاً «پروژه‌ی در جریان»')
        . field_pair('statement', 'متن مجموعه (استیتمنت)', $s['statement'], true, 10, 'برای پاراگراف تازه یک خط خالی بگذارید.')
        . field_pair('credits', 'اطلاعات انتشار / نمایش (اختیاری)', $s['credits'], true, 3)
        . '<button class="btn">ذخیره</button></form>';
    page('ویرایش مجموعه', $html);
}

// ------------------------------------------------------------------ photos

function page_photos(bool $isPost): void
{
    $d = load_site();
    $slug = (string)($_GET['slug'] ?? '');
    $i = find_series_index($d, $slug);
    if ($i === null) {
        redirect(url('series'), 'مجموعه پیدا نشد.', 'error');
    }
    $self = url('photos', ['slug' => $slug]);
    if ($isPost) {
        $act = post('do');
        if ($act === 'upload') {
            $files = files_list($_FILES['images'] ?? null);
            if (!$files) {
                redirect($self, 'هیچ عکسی انتخاب نشد.', 'error');
            }
            $ids = next_id(all_photos($d));
            $done = 0;
            $failed = [];
            foreach ($files as $f) {
                try {
                    $img = store_upload($f, $slug);
                } catch (RuntimeException $ex) {
                    $failed[] = $f['name'] . ': ' . $ex->getMessage();
                    continue;
                }
                $d['series'][$i]['photos'][] = ['id' => $ids++] + $img + ['place' => ['en' => null, 'fa' => null], 'caption' => ['en' => null, 'fa' => null]];
                $done++;
            }
            if ($done) {
                save_site($d);
            }
            redirect($self, fa_digits((string)$done) . ' عکس اضافه شد.' . ($failed ? ' رد شد: ' . implode(' | ', $failed) : ''), $done ? 'ok' : 'error');
        }
        $pid = (int)post('id');
        $photos = &$d['series'][$i]['photos'];
        $j = null;
        foreach ($photos as $k => $p) {
            if ((int)$p['id'] === $pid) {
                $j = $k;
            }
        }
        if ($j === null) {
            redirect($self, 'عکس پیدا نشد.', 'error');
        }
        if ($act === 'up' || $act === 'down') {
            $k = $act === 'up' ? $j - 1 : $j + 1;
            if (isset($photos[$k])) {
                [$photos[$j], $photos[$k]] = [$photos[$k], $photos[$j]];
            }
        } elseif ($act === 'first') {
            $p = $photos[$j];
            array_splice($photos, $j, 1);
            array_unshift($photos, $p);
        } elseif ($act === 'delete') {
            delete_image($photos[$j]['image_url']);
            delete_image($photos[$j]['thumb_url']);
            array_splice($photos, $j, 1);
        } elseif ($act === 'slide') {
            $in = array_filter($d['home'], static fn($sl) => (int)($sl['photo']['id'] ?? 0) === $pid);
            if ($in) {
                $d['home'] = array_values(array_filter($d['home'], static fn($sl) => (int)($sl['photo']['id'] ?? 0) !== $pid));
            } else {
                $d['home'][] = ['photo' => ['id' => $pid]];
            }
        }
        unset($photos);
        save_site($d);
        redirect($self, $act === 'delete' ? 'عکس حذف شد.' : null);
    }

    $s = $d['series'][$i];
    $inHome = array_map(static fn($sl) => (int)($sl['photo']['id'] ?? 0), $d['home']);
    $html = '<div class="bar"><h1>عکس‌های «' . e(pair_text($s['title'], 'fa') ?: pair_text($s['title'], 'en')) . '»</h1><a href="' . e(url('series')) . '">→ همهٔ مجموعه‌ها</a></div>'
        . '<form method="post" enctype="multipart/form-data" action="' . e($self) . '" class="note">' . csrf_field()
        . '<input type="hidden" name="do" value="upload"><b>آپلود عکس</b> — می‌توانید چند عکس را با هم انتخاب کنید (JPEG، PNG یا WebP). '
        . 'عکس‌ها به ترتیب نام فایل به آخر مجموعه اضافه می‌شوند و خودکار کوچک می‌شوند.<br><br>'
        . '<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required> <button class="btn small">آپلود</button></form>'
        . '<p class="muted">اولین عکس، کاور مجموعه است. شمارهٔ هر عکس همان «قاب» نمایش‌داده‌شده در سایت است.</p><div class="grid">';
    foreach ($s['photos'] as $j => $p) {
        $cap = pair_text($p['caption'] ?? null, 'fa') ?: pair_text($p['caption'] ?? null, 'en');
        $slide = in_array((int)$p['id'], $inHome, true);
        $html .= '<div class="ph"><div class="img">' . thumb($p) . '</div><div class="meta">قاب ' . fa_digits(str_pad((string)($j + 1), 2, '0', STR_PAD_LEFT))
            . ($slide ? ' · <span class="tag">در اسلایدشو</span>' : '') . '<br><span class="muted">' . e($cap ?: '— بدون کپشن —') . '</span></div><div class="row-btns">'
            . '<a class="btn ghost small" href="' . e(url('photo_edit', ['slug' => $slug, 'id' => $p['id']])) . '">کپشن</a>'
            . ($j > 0 ? post_button($self, '→', ['id' => $p['id'], 'do' => 'up']) . post_button($self, 'کاور', ['id' => $p['id'], 'do' => 'first']) : '')
            . ($j < count($s['photos']) - 1 ? post_button($self, '←', ['id' => $p['id'], 'do' => 'down']) : '')
            . post_button($self, $slide ? '− اسلاید' : '+ اسلاید', ['id' => $p['id'], 'do' => 'slide'])
            . post_button($self, 'حذف', ['id' => $p['id'], 'do' => 'delete'], 'btn danger small', 'این عکس حذف شود؟')
            . '</div></div>';
    }
    $html .= '</div><p><a class="btn ghost" href="' . e(url('series_edit', ['slug' => $slug])) . '">ویرایش متن مجموعه</a></p>';
    page('عکس‌ها', $html);
}

function page_photo_edit(bool $isPost): void
{
    $d = load_site();
    $slug = (string)($_GET['slug'] ?? '');
    $pid = (int)($_GET['id'] ?? 0);
    $i = find_series_index($d, $slug);
    $j = null;
    foreach ($i !== null ? $d['series'][$i]['photos'] : [] as $k => $p) {
        if ((int)$p['id'] === $pid) {
            $j = $k;
        }
    }
    if ($j === null) {
        redirect(url('series'), 'عکس پیدا نشد.', 'error');
    }
    if ($isPost) {
        $d['series'][$i]['photos'][$j]['caption'] = post_pair('caption');
        $d['series'][$i]['photos'][$j]['place'] = post_pair('place');
        save_site($d);
        redirect(url('photos', ['slug' => $slug]), 'کپشن ذخیره شد.');
    }
    $p = $d['series'][$i]['photos'][$j];
    page('کپشن عکس', '<div class="bar"><h1>کپشن قاب ' . fa_digits((string)($j + 1)) . '</h1><a href="' . e(url('photos', ['slug' => $slug])) . '">→ عکس‌های مجموعه</a></div>'
        . '<div class="portrait wide">' . (!empty($p['image_url']) ? '<img src="../' . e($p['thumb_url']) . '" alt="">' : '') . '</div>'
        . '<form method="post" action="' . e(url('photo_edit', ['slug' => $slug, 'id' => $pid])) . '">' . csrf_field()
        . field_pair('caption', 'کپشن (زیر عکس در نمای تمام‌صفحه)', $p['caption'] ?? null, false, 4, 'این متن برای افراد نابینا هم خوانده می‌شود؛ بهتر است توصیف کوتاهی از عکس باشد.')
        . field_pair('place', 'محل و تاریخ (اختیاری)', $p['place'] ?? null, false, 4, 'مثلاً «تهران · ۱۴۰۳»')
        . '<button class="btn">ذخیره</button></form>');
}

function select_html(string $name, array $opts, string $cur, string $class = ''): string
{
    $h = '<select name="' . e($name) . '"' . ($class ? ' class="' . e($class) . '"' : '') . '>';
    foreach ($opts as $k => $label) {
        $h .= '<option value="' . e((string)$k) . '"' . ((string)$k === $cur ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    return $h . '</select>';
}

function page_slides(bool $isPost): void
{
    $d = load_site();
    if ($isPost) {
        $act = post('do');
        if ($act === 'settings') {
            $ratio = post('ratio');
            $fit = post('fit');
            $d['site']['slideshow'] = ['ratio' => array_key_exists($ratio, SLIDE_RATIOS) ? $ratio : 'full', 'fit' => array_key_exists($fit, SLIDE_FITS) ? $fit : 'contain'];
            foreach ($d['home'] as $k => &$sl) {
                $f = (string)($_POST['slide_fit'][$k] ?? '');
                $c = (string)($_POST['slide_focus'][$k] ?? '');
                $sl['fit'] = array_key_exists($f, SLIDE_FITS) ? $f : null;
                $sl['focus'] = array_key_exists($c, SLIDE_FOCUS) && $c !== '' ? $c : null;
            }
            unset($sl);
            save_site($d);
            redirect(url('slides'), 'تنظیمات اسلایدشو ذخیره شد.');
        }
        $k = (int)post('k');
        if (isset($d['home'][$k])) {
            if ($act === 'remove') {
                array_splice($d['home'], $k, 1);
            } elseif ($act === 'up' && $k > 0) {
                [$d['home'][$k - 1], $d['home'][$k]] = [$d['home'][$k], $d['home'][$k - 1]];
            } elseif ($act === 'down' && isset($d['home'][$k + 1])) {
                [$d['home'][$k + 1], $d['home'][$k]] = [$d['home'][$k], $d['home'][$k + 1]];
            }
            save_site($d);
        }
        redirect(url('slides'));
    }
    $cfg = $d['site']['slideshow'] ?? [];
    $defFit = ($cfg['fit'] ?? 'contain') === 'cover' ? 'cover' : 'contain';
    $html = '<h1>اسلایدشوی صفحهٔ اول</h1>'
        . '<form method="post" action="' . e(url('slides')) . '" id="slideform">' . csrf_field() . '<input type="hidden" name="do" value="settings">'
        . '<div class="note"><div class="pair">'
        . '<div class="field"><label class="lbl">نسبت قاب اسلایدشو</label>' . select_html('ratio', SLIDE_RATIOS, (string)($cfg['ratio'] ?? 'full'))
        . '<div class="help">قاب در وسط صفحه با این نسبت نمایش داده می‌شود.</div></div>'
        . '<div class="field"><label class="lbl">نحوهٔ نمایش عکس‌ها (پیش‌فرض)</label>' . select_html('fit', SLIDE_FITS, $defFit)
        . '<div class="help">اگر عکس‌ها نصفه دیده می‌شوند، «کامل» را انتخاب کنید.</div></div>'
        . '</div></div>'
        . '<p class="muted">برای اضافه کردن عکس به اسلایدشو، در صفحهٔ عکس‌های یک مجموعه دکمهٔ «+ اسلاید» را بزنید. اگر اسلایدشو خالی باشد، اولین عکس هر مجموعه نمایش داده می‌شود. '
        . 'برای هر اسلاید می‌توانید نحوهٔ نمایش جداگانه بگذارید؛ «نقطهٔ تمرکز» مشخص می‌کند در حالت «پرکردن قاب» کدام قسمت عکس حتماً دیده شود.</p><div class="list">';
    $fitOpts = ['' => 'مثل پیش‌فرض'] + ['contain' => 'کامل', 'cover' => 'پرکردن قاب'];
    foreach ($d['home'] as $k => $sl) {
        $html .= '<div class="row"><div class="thumb">' . thumb($sl['photo']) . '</div><div class="grow"><b>' . fa_digits((string)($k + 1)) . '.</b> '
            . e(pair_text($sl['series_title'] ?? null, 'fa')) . ' · ' . e(pair_text($sl['photo']['plate'] ?? null, 'fa'))
            . '<div class="slide-opts"><label>نمایش ' . select_html('slide_fit[' . $k . ']', $fitOpts, (string)($sl['fit'] ?? '')) . '</label>'
            . '<label>نقطهٔ تمرکز ' . select_html('slide_focus[' . $k . ']', SLIDE_FOCUS, (string)($sl['focus'] ?? '')) . '</label></div></div><div class="actions">'
            . ($k > 0 ? '<button class="btn ghost small" form="mv' . $k . 'u">↑</button>' : '')
            . ($k < count($d['home']) - 1 ? '<button class="btn ghost small" form="mv' . $k . 'd">↓</button>' : '')
            . '<button class="btn danger small" form="rm' . $k . '">برداشتن</button></div></div>';
    }
    $html .= '</div><button class="btn">ذخیرهٔ تنظیمات اسلایدشو</button></form>';
    // Move/remove buttons post separate small forms (forms cannot nest).
    foreach ($d['home'] as $k => $sl) {
        foreach (['u' => 'up', 'd' => 'down', 'rm' => 'remove'] as $id => $act) {
            $fid = $id === 'rm' ? 'rm' . $k : 'mv' . $k . $id;
            $html .= '<form method="post" action="' . e(url('slides')) . '" id="' . $fid . '" hidden' . ($act === 'remove' ? ' data-confirm="این عکس از اسلایدشو برداشته شود؟"' : '') . '>'
                . csrf_field() . '<input type="hidden" name="k" value="' . $k . '"><input type="hidden" name="do" value="' . $act . '"></form>';
        }
    }
    page('اسلایدشو', $html);
}

// ------------------------------------------------------------------ articles


function page_articles(bool $isPost): void
{
    $d = load_site();
    if ($isPost && post('do') === 'delete') {
        $id = (int)post('id');
        $d['articles'] = array_values(array_filter($d['articles'], static fn($a) => (int)$a['id'] !== $id));
        @unlink(ARTICLE_DIR . '/' . $id . '.json');
        save_site($d);
        redirect(url('articles'), 'نوشته حذف شد.');
    }
    $html = '<div class="bar"><h1>نوشته‌ها</h1><a class="btn" href="' . e(url('article_edit')) . '">+ نوشتهٔ تازه</a></div><div class="list">';
    foreach ($d['articles'] as $a) {
        $html .= '<div class="row"><div class="grow"><b>' . e(pair_text($a['title'], 'fa') ?: pair_text($a['title'], 'en')) . '</b><div class="muted">'
            . e(KINDS[$a['kind']] ?? $a['kind']) . ($a['readable'] ? ' · متن کامل در سایت' : ($a['external_url'] ? ' · لینک بیرونی' : '')) . '</div></div><div class="actions">'
            . '<a class="btn ghost small" href="' . e(url('article_edit', ['id' => $a['id']])) . '">ویرایش</a>'
            . post_button(url('articles'), 'حذف', ['id' => $a['id'], 'do' => 'delete'], 'btn danger small', 'این نوشته حذف شود؟') . '</div></div>';
    }
    page('نوشته‌ها', $html . '</div>');
}

function page_article_edit(bool $isPost): void
{
    $d = load_site();
    $id = (int)($_GET['id'] ?? 0);
    $k = null;
    foreach ($d['articles'] as $i => $a) {
        if ((int)$a['id'] === $id) {
            $k = $i;
        }
    }
    if ($id && $k === null) {
        redirect(url('articles'), 'نوشته پیدا نشد.', 'error');
    }
    $a = $k !== null ? $d['articles'][$k] : ['kind' => 'essay', 'title' => null, 'source' => null, 'excerpt' => null, 'external_url' => null, 'read_minutes' => null];
    $body = $k !== null ? (read_json(ARTICLE_DIR . '/' . $id . '.json', [])['body'] ?? null) : null;

    if ($isPost) {
        $a['title'] = post_pair('title');
        $a['kind'] = array_key_exists(post('kind'), KINDS) ? post('kind') : 'essay';
        $a['source'] = post_pair('source');
        $a['excerpt'] = post_pair('excerpt');
        $body = post_pair('body');
        $ext = post('external_url');
        if ($ext !== '' && !preg_match('#^https?://\S+$#i', $ext)) {
            redirect(url('article_edit', $id ? ['id' => $id] : []), 'لینک بیرونی باید با http:// یا https:// شروع شود.', 'error');
        }
        $a['external_url'] = $ext !== '' ? $ext : null;
        if (!$a['title']['fa'] && !$a['title']['en']) {
            redirect(url('article_edit', $id ? ['id' => $id] : []), 'عنوان لازم است.', 'error');
        }
        if (!$body['fa'] && !$body['en'] && !$a['external_url']) {
            redirect(url('article_edit', $id ? ['id' => $id] : []), 'یا متن کامل را بنویسید یا لینک بیرونی بدهید.', 'error');
        }
        $words = str_word_count((string)$body['en']) + count(preg_split('/\s+/u', trim((string)$body['fa'])) ?: []);
        $a['read_minutes'] = ($body['fa'] || $body['en']) ? max(1, (int)round($words / 400)) : null;
        if ($k === null) {
            $id = next_id($d['articles']);
            $a['id'] = $id;
            $d['articles'][] = $a + ['readable' => false];
        } else {
            $d['articles'][$k] = $a;
        }
        if (!is_dir(ARTICLE_DIR)) {
            @mkdir(ARTICLE_DIR, 0755, true);
        }
        write_json(ARTICLE_DIR . '/' . $id . '.json', ['id' => $id, 'kind' => $a['kind'], 'title' => $a['title'], 'source' => $a['source'],
            'excerpt' => $a['excerpt'], 'body' => $body, 'external_url' => $a['external_url'], 'read_minutes' => $a['read_minutes']]);
        save_site($d);
        redirect(url('articles'), 'نوشته ذخیره شد.');
    }
    $opts = '';
    foreach (KINDS as $kk => $label) {
        $opts .= '<option value="' . e($kk) . '"' . ($a['kind'] === $kk ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    page('ویرایش نوشته', '<div class="bar"><h1>' . ($k === null ? 'نوشتهٔ تازه' : 'ویرایش نوشته') . '</h1><a href="' . e(url('articles')) . '">→ همهٔ نوشته‌ها</a></div>'
        . '<form method="post" action="' . e(url('article_edit', $id ? ['id' => $id] : [])) . '">' . csrf_field()
        . '<div class="field"><label class="lbl">نوع</label><select name="kind">' . $opts . '</select></div>'
        . field_pair('title', 'عنوان', $a['title'])
        . field_pair('source', 'منبع / نویسنده / سال', $a['source'])
        . field_pair('excerpt', 'خلاصهٔ کوتاه (در فهرست نوشته‌ها)', $a['excerpt'], true, 2)
        . field_pair('body', 'متن کامل (اختیاری)', $body, true, 14, 'برای پاراگراف تازه یک خط خالی بگذارید. اگر خالی باشد، لینک بیرونی باز می‌شود.')
        . field_text('external_url', 'لینک بیرونی (اختیاری)', (string)($a['external_url'] ?? ''), 'مثلاً https://…')
        . '<button class="btn">ذخیره</button></form>');
}

// ------------------------------------------------------------------ bio lists


function page_bio(bool $isPost): void
{
    $d = load_site();
    $cols = [];
    foreach ($d['bio']['columns'] as $c) {
        $cols[$c['section']] = $c;
    }
    if ($isPost) {
        $out = [];
        foreach (BIO_SECTIONS as $key => [$label, $en, $fa]) {
            $rows = [];
            $ks_fa = $_POST[$key . '_k_fa'] ?? [];
            $ks_en = $_POST[$key . '_k_en'] ?? [];
            $vs_fa = $_POST[$key . '_v_fa'] ?? [];
            $vs_en = $_POST[$key . '_v_en'] ?? [];
            foreach ((array)$vs_fa as $n => $vf) {
                $vf = trim((string)$vf);
                $ve = trim((string)($vs_en[$n] ?? ''));
                if ($vf === '' && $ve === '') {
                    continue;
                }
                $kf = trim((string)($ks_fa[$n] ?? ''));
                $ke = trim((string)($ks_en[$n] ?? ''));
                $rows[] = ['k' => ['en' => $ke ?: null, 'fa' => $kf ?: null], 'v' => ['en' => $ve ?: null, 'fa' => $vf ?: null]];
            }
            $out[] = ['section' => $key, 'head' => $cols[$key]['head'] ?? ['en' => $en, 'fa' => $fa], 'rows' => $rows];
        }
        $d['bio']['columns'] = $out;
        save_site($d);
        redirect(url('bio'), 'ذخیره شد.');
    }
    $html = '<h1>تحصیلات و سوابق</h1><p class="muted">این فهرست‌ها پایین صفحهٔ «درباره» نمایش داده می‌شوند. ردیف خالی ذخیره نمی‌شود؛ برای حذف یک ردیف متنش را پاک کنید. بخش بدون ردیف در سایت نمایش داده نمی‌شود.</p>'
        . '<form method="post" action="' . e(url('bio')) . '">' . csrf_field();
    foreach (BIO_SECTIONS as $key => [$label]) {
        $rows = $cols[$key]['rows'] ?? [];
        $rows[] = ['k' => null, 'v' => null];
        $rows[] = ['k' => null, 'v' => null];
        $html .= '<h2>' . e($label) . '</h2><table class="rows"><tr><th>سال (فارسی)</th><th>مورد (فارسی)</th><th>Year</th><th>Entry (English)</th></tr>';
        foreach ($rows as $r) {
            $html .= '<tr><td><input name="' . $key . '_k_fa[]" value="' . e(pair_text($r['k'], 'fa')) . '" class="short"></td>'
                . '<td><input name="' . $key . '_v_fa[]" value="' . e(pair_text($r['v'], 'fa')) . '"></td>'
                . '<td><input name="' . $key . '_k_en[]" value="' . e(pair_text($r['k'], 'en')) . '" class="short" dir="ltr"></td>'
                . '<td><input name="' . $key . '_v_en[]" value="' . e(pair_text($r['v'], 'en')) . '" dir="ltr"></td></tr>';
        }
        $html .= '</table>';
    }
    page('تحصیلات و سوابق', $html . '<button class="btn">ذخیره</button></form>');
}

// ------------------------------------------------------------------ news & upcoming

function page_news(bool $isPost): void
{
    $d = load_site();
    $items = [];
    foreach ($d['news']['years'] as $y) {
        foreach ($y['items'] as $it) {
            $items[] = ['year' => $y['year'], 'year_fa' => pair_text($y['label'], 'fa'), 'when' => $it['when'], 'what' => $it['what']];
        }
    }
    if ($isPost) {
        $years = [];
        foreach ((array)($_POST['year'] ?? []) as $n => $yr) {
            $yr = (int)en_digits(trim((string)$yr));
            $what = ['en' => trim((string)($_POST['what_en'][$n] ?? '')) ?: null, 'fa' => trim((string)($_POST['what_fa'][$n] ?? '')) ?: null];
            if (!$yr || (!$what['en'] && !$what['fa'])) {
                continue;
            }
            $yfa = trim((string)($_POST['year_fa'][$n] ?? '')) ?: fa_digits((string)($yr - 621));
            $years[$yr] ??= ['year' => $yr, 'label' => ['en' => (string)$yr, 'fa' => $yfa], 'items' => []];
            $years[$yr]['items'][] = ['when' => ['en' => trim((string)($_POST['when_en'][$n] ?? '')) ?: null, 'fa' => trim((string)($_POST['when_fa'][$n] ?? '')) ?: null], 'what' => $what];
        }
        $d['news']['years'] = array_values($years);
        $up = ['label' => post_pair('up_label'), 'title' => post_pair('up_title'), 'body' => post_pair('up_body'), 'until' => en_digits(post('up_until'))];
        if ($up['until'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $up['until'])) {
            redirect(url('news'), 'تاریخ پایان را این‌طور بنویسید: 2026-12-31', 'error');
        }
        $d['news']['upcoming'] = ($up['title']['fa'] || $up['title']['en']) ? $up : null;
        save_site($d);
        redirect(url('news'), 'رویدادها ذخیره شد.');
    }
    $up = $d['news']['upcoming'] ?? null;
    $items[] = ['year' => '', 'year_fa' => '', 'when' => null, 'what' => null];
    $items[] = ['year' => '', 'year_fa' => '', 'when' => null, 'what' => null];
    $html = '<h1>رویدادها</h1><form method="post" action="' . e(url('news')) . '">' . csrf_field()
        . '<h2>رویداد پیش‌رو (کادر بالای صفحه)</h2><p class="muted">برای پنهان کردن، عنوان را در هر دو زبان خالی کنید.</p>'
        . field_pair('up_label', 'برچسب کوچک (مثلاً «افتتاح آذر ۱۴۰۵»)', $up['label'] ?? null)
        . field_pair('up_title', 'عنوان', $up['title'] ?? null)
        . field_pair('up_body', 'توضیحات (محل، تاریخ…)', $up['body'] ?? null, true, 3)
        . field_text('up_until', 'بعد از این تاریخ خودکار پنهان شود (میلادی، اختیاری)', (string)($up['until'] ?? ''), 'مثلاً 2026-12-31')
        . '<h2>فهرست رویدادها</h2><p class="muted">برای حذف یک ردیف، متن «رویداد» را پاک کنید.</p>'
        . '<table class="rows"><tr><th>سال میلادی</th><th>سال شمسی</th><th>ماه (فارسی)</th><th>رویداد (فارسی)</th><th>Month</th><th>Event (English)</th></tr>';
    foreach ($items as $it) {
        $html .= '<tr><td><input name="year[]" value="' . e((string)$it['year']) . '" class="short" dir="ltr"></td><td><input name="year_fa[]" value="' . e($it['year_fa']) . '" class="short"></td>'
            . '<td><input name="when_fa[]" value="' . e(pair_text($it['when'], 'fa')) . '" class="short"></td><td><input name="what_fa[]" value="' . e(pair_text($it['what'], 'fa')) . '"></td>'
            . '<td><input name="when_en[]" value="' . e(pair_text($it['when'], 'en')) . '" class="short" dir="ltr"></td><td><input name="what_en[]" value="' . e(pair_text($it['what'], 'en')) . '" dir="ltr"></td></tr>';
    }
    page('رویدادها', $html . '</table><button class="btn">ذخیره</button></form>');
}

// ------------------------------------------------------------------ messages

function page_messages(bool $isPost): void
{
    $file = PRIVATE_DIR . '/messages.php';
    $msgs = read_json($file, []);
    if ($isPost) {
        $id = post('id');
        foreach ($msgs as $k => $m) {
            if ($m['id'] === $id) {
                if (post('do') === 'delete') {
                    unset($msgs[$k]);
                } else {
                    $msgs[$k]['read'] = post('do') === 'read';
                }
            }
        }
        write_json($file, array_values($msgs));
        redirect(url('messages'));
    }
    $html = '<h1>پیام‌ها</h1><p class="muted">پیام‌های فرم تماس سایت. هر پیام به ایمیل هم فرستاده می‌شود (ستون «ایمیل»).</p>';
    if (!$msgs) {
        $html .= '<p class="muted">هنوز پیامی نرسیده است.</p>';
    }
    foreach (array_reverse($msgs) as $m) {
        $html .= '<div class="msg' . (empty($m['read']) ? ' unread' : '') . '"><div class="msg-head"><b>' . e($m['name']) . '</b> · <a href="mailto:' . e($m['email']) . '" dir="ltr">' . e($m['email']) . '</a>'
            . ' · ' . e($m['subject']) . ' · <span class="muted">' . e(fa_digits(date('Y/m/d H:i', (int)$m['time']))) . ' · ایمیل ' . (!empty($m['mailed']) ? 'ارسال شد' : 'ارسال نشد') . '</span></div>'
            . '<div class="msg-body" dir="auto">' . nl2br(e($m['message'])) . '</div><div class="row-btns">'
            . '<a class="btn small" href="mailto:' . e($m['email']) . '?subject=' . e(rawurlencode('Re: ' . $m['subject'])) . '">پاسخ با ایمیل</a>'
            . post_button(url('messages'), empty($m['read']) ? 'خوانده شد' : 'نخوانده', ['id' => $m['id'], 'do' => empty($m['read']) ? 'read' : 'unread'])
            . post_button(url('messages'), 'حذف', ['id' => $m['id'], 'do' => 'delete'], 'btn danger small', 'این پیام حذف شود؟') . '</div></div>';
    }
    page('پیام‌ها', $html);
}

// ------------------------------------------------------------------ backups

function page_backups(bool $isPost): void
{
    $files = glob(BACKUP_DIR . '/bootstrap-*.php') ?: [];
    rsort($files);
    if ($isPost && post('do') === 'restore') {
        $name = basename(post('file'));
        $path = BACKUP_DIR . '/' . $name;
        if (!preg_match('/^bootstrap-[0-9-]+-[0-9a-f]+\.php$/', $name) || !is_file($path) || !is_array(read_json($path))) {
            redirect(url('backups'), 'این نسخه پیدا نشد یا خراب است.', 'error');
        }
        save_site(read_json($path));
        redirect(url('backups'), 'نسخهٔ پشتیبان برگردانده شد.');
    }
    $html = '<h1>نسخه‌های پشتیبان</h1><p class="muted">قبل از هر ذخیره، یک نسخه از محتوای سایت نگه داشته می‌شود (۴۰ نسخهٔ آخر). برگرداندن یک نسخه، خودش هم قبلش یک نسخهٔ پشتیبان می‌سازد. '
        . 'عکس‌های حذف‌شده با برگرداندن برنمی‌گردند.</p><div class="list">';
    if (!$files) {
        $html .= '<p class="muted">هنوز نسخه‌ای نیست؛ با اولین ذخیره ساخته می‌شود.</p>';
    }
    foreach (array_slice($files, 0, 40) as $f) {
        $name = basename($f);
        preg_match('/bootstrap-(\d{8})-(\d{6})/', $name, $m);
        $when = $m ? substr($m[1], 0, 4) . '/' . substr($m[1], 4, 2) . '/' . substr($m[1], 6, 2) . ' ' . substr($m[2], 0, 2) . ':' . substr($m[2], 2, 2) : $name;
        $html .= '<div class="row"><div class="grow">' . e(fa_digits($when)) . '</div><div class="actions">'
            . post_button(url('backups'), 'برگرداندن', ['file' => $name, 'do' => 'restore'], 'btn ghost small', 'محتوای سایت به این نسخه برگردد؟') . '</div></div>';
    }
    page('نسخه‌های پشتیبان', $html . '</div>');
}

// ------------------------------------------------------------------ host status

function page_health(): void
{
    $yes = '<span class="tag">درست</span>';
    $rows = [];
    foreach (['data/bootstrap.json' => DATA_FILE, 'data/articles' => ARTICLE_DIR, 'images' => IMAGE_DIR, 'admin/_private' => PRIVATE_DIR] as $label => $path) {
        $ok = file_exists($path) && is_writable($path);
        $rows[] = ['اجازهٔ نوشتن در ' . $label, $ok ? $yes : '<b class="bad">ندارد</b> (دسترسی: ' . e(file_exists($path) ? substr(sprintf('%o', fileperms($path)), -3) : 'وجود ندارد') . ')'];
    }
    $rows[] = ['نسخهٔ PHP', e(PHP_VERSION)];
    $rows[] = ['افزونهٔ GD (پردازش عکس)', function_exists('imagecreatefromjpeg') ? $yes : '<b class="bad">فعال نیست</b>'];
    $rows[] = ['پشتیبانی WebP', function_exists('imagecreatefromwebp') ? $yes : 'ندارد (فقط JPEG و PNG)'];
    $rows[] = ['سقف حجم هر فایل (upload_max_filesize)', e((string)ini_get('upload_max_filesize'))];
    $rows[] = ['سقف حجم کل فرم (post_max_size)', e((string)ini_get('post_max_size'))];
    $rows[] = ['حافظه (memory_limit)', e((string)ini_get('memory_limit'))];
    @ini_set('memory_limit', '512M');
    $rows[] = ['امکان افزایش حافظه برای عکس', memory_bytes() >= 512 << 20 ? $yes : '<b class="bad">ندارد</b> — عکس‌های خیلی بزرگ را قبل از آپلود کوچک کنید'];
    $rows[] = ['تابع ارسال ایمیل (mail)', function_exists('mail') ? $yes : '<b class="bad">غیرفعال</b>'];
    $html = '<h1>وضعیت هاست</h1>';
    $probs = host_problems();
    $html .= $probs ? '' : '<div class="flash">همه‌چیز برای ذخیره و آپلود آماده است.</div>';
    foreach ($probs as $prob) {
        $html .= '<div class="flash error">' . e($prob) . '</div>';
    }
    $html .= '<table class="rows status">';
    foreach ($rows as [$k, $v]) {
        $html .= '<tr><td>' . e($k) . '</td><td dir="auto">' . $v . '</td></tr>';
    }
    page('وضعیت هاست', $html . '</table><p class="muted">اگر پنل چیزی را ذخیره نمی‌کند، از این صفحه عکس بگیرید و بفرستید.</p>');
}
