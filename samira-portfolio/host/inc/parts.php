<?php
declare(strict_types=1);

if (!defined('SAMIRA')) {
    http_response_code(403);
    exit;
}

/** CV and portfolio downloads. Without an uploaded CV, the printable CV page stands in. */
function downloads(string $l): string
{
    $s = site_data();
    $f = dict($l)['files'];
    $cv = pdf_url($s['cv_pdf'] ?? null);
    $h = '<div class="flex flex-wrap gap-x-8 gap-y-1">';
    $h .= $cv ? '<a class="action link-quiet" href="' . e($cv) . '" download>' . e($f['cv']) . ' <span aria-hidden="true">↓</span></a>'
              : '<a class="action link-quiet" href="' . e(href("/$l/cv")) . '">' . e(dict($l)['cv']['title']) . '</a>';
    if ($pf = pdf_url($s['portfolio_pdf'] ?? null)) {
        $h .= '<a class="action link-quiet" href="' . e($pf) . '" download>' . e($f['portfolio']) . ' <span aria-hidden="true">↓</span></a>';
    }
    return $h . '</div>';
}

/**
 * A film in the sequence: silent and looping while it is on screen (unless motion is reduced),
 * always with a visible Play/Pause control and a full-screen view with sound and controls.
 */
function film(array $im, int $i, string $l): string
{
    $d = dict($l)['video'];
    $w = (int)(($im['w'] ?? 0) ?: 1600);
    $h = (int)(($im['h'] ?? 0) ?: 900);
    $alt = t($im['alt'] ?? null, $l);
    $cap = t($im['caption'] ?? null, $l);
    $btn = 'inline-flex min-h-11 items-center font-sans text-caption uppercase tracking-[0.18em] text-stone transition-colors hover:text-ink';
    return '<figure class="g-figure" style="--w:' . $w . 'px">'
        . '<div class="g-film">'
        . '<video data-film muted loop playsinline preload="metadata" width="' . $w . '" height="' . $h . '" src="' . e(asset($im['src'])) . '#t=0.001"'
        . ' class="g-media"' . ($alt !== '' ? ' aria-label="' . e($alt) . '"' : '') . '></video></div>'
        . '<figcaption class="g-caption">'
        . ($cap !== '' ? '<span>' . e($cap) . '</span>' : '')
        . '<span class="flex gap-5"><button type="button" data-film-toggle class="' . $btn . '">' . e($d['play']) . '</button>'
        . '<button type="button" data-lb-open="' . $i . '" class="' . $btn . '">' . e($d['full']) . '</button></span>'
        . '</figcaption></figure>';
}

/**
 * The one way photographs are shown: a single work at a time, centred and uncropped, or a uniform
 * index of all of them. The markup is a plain ordered list, so without JavaScript every photograph
 * (and its text) is simply shown one after another; assets/site.js adds the two views.
 */
/** The one page heading every inner page shares: same position, size and rule. */
function page_head(string $title, string $l, string $aside = ''): string
{
    return '<header class="page-head"><h1 class="' . ($l === 'fa' ? 'font-fa' : 'font-serif') . ' text-display-md font-light text-ink">' . e($title) . '</h1>' . $aside . '</header>';
}

/** The photograph's shape, so its space is held before it loads. */
function ratio(array $im): string
{
    return '--ar:' . round((int)($im['w'] ?? 3) / max(1, (int)($im['h'] ?? 2)), 4);
}

/** One photograph inside a chapter; opens full screen. */
function plate(array $im, int $i, string $l, string $sizes): string
{
    if (is_video($im)) {
        return film($im, $i, $l);
    }
    $alt = t($im['alt'] ?? null, $l);
    $cap = t($im['caption'] ?? null, $l);
    return '<figure class="plate" id="plate-' . ($i + 1) . '" style="--w:' . (int)($im['w'] ?? 0) . 'px;' . ratio($im) . '">'
        . '<button type="button" data-lb-open="' . $i . '" aria-label="' . e(plate_no($i, $l) . ($alt !== '' ? ' — ' . $alt : '')) . '">'
        . img($im, $alt, $sizes, '', $i === 0) . '</button>'
        . ($cap !== '' ? '<figcaption class="caption mt-2">' . e($cap) . '</figcaption>' : '') . '</figure>';
}

/**
 * A series told in chapters. A chapter begins at each photograph that carries a text (first paragraph
 * = its name). Inside a chapter, neighbouring upright works hang together as pairs or threes; wide
 * works get the full measure. Nothing is cropped, and without JavaScript it reads the same.
 */
function chapters(array $images, array $intro, string $l): string
{
    $parts = [['name' => '', 'body' => $intro, 'items' => []]];
    foreach ($images as $i => $im) {
        $text = tl($im['text'] ?? null, $l);
        if ($text) {
            $parts[] = ['name' => array_shift($text), 'body' => $text, 'items' => []];
        }
        $parts[count($parts) - 1]['items'][$i] = $im;
    }
    $font = $l === 'fa' ? 'font-fa' : 'font-serif';
    $nav = '';
    foreach ($parts as $k => $p) {
        if ($p['name'] !== '') {
            $nav .= '<a href="#part-' . $k . '">' . e($p['name']) . '</a>';
        }
    }
    $h = $nav !== '' ? '<nav class="parts" aria-label="' . e(dict($l)['project']['parts']) . '">' . $nav . '</nav>' : '';
    foreach ($parts as $k => $p) {
        $rows = [];
        $run = [];
        $flush = static function () use (&$run, &$rows): void {
            while ($run) {
                $n = count($run);
                $take = $n === 3 || ($n > 4 && $n % 2 === 1) ? 3 : min(2, $n);
                $rows[] = array_splice($run, 0, $take);
            }
        };
        foreach ($p['items'] as $i => $im) {
            if (!is_video($im) && (int)($im['w'] ?? 3) < 1.05 * (int)($im['h'] ?? 2)) {
                $run[] = [$i, $im];
                continue;
            }
            $flush();
            $rows[] = [[$i, $im, 'wide']];
        }
        $flush();
        $media = '';
        foreach ($rows as $row) {
            $wide = isset($row[0][2]);
            $class = $wide ? 'row-wide' : 'row-' . count($row);
            $media .= '<div class="' . $class . '">';
            foreach ($row as [$i, $im]) {
                $media .= plate($im, $i, $l, $wide ? '(max-width: 900px) 100vw, 80vw' : '(max-width: 640px) 100vw, 40vw');
            }
            $media .= '</div>';
        }
        $text = '';
        foreach ($p['body'] as $para) {
            $text .= '<p>' . e($para) . '</p>';
        }
        $head = ($p['name'] !== '' ? '<h2 class="' . $font . ' title-l">' . e($p['name']) . '</h2>' : '')
            . ($text !== '' ? '<div class="prose-quiet">' . $text . '</div>' : '');
        $h .= '<section class="part" id="part-' . $k . '">'
            . ($head !== '' ? '<header class="part-head">' . $head . '</header>' : '')
            . '<div class="part-works">' . $media . '</div></section>';
    }
    return $h;
}

function gallery(array $images, string $l, ?array $next = null): string
{
    $g = dict($l)['gallery'];
    $items = $notes = '';
    $n = count($images);
    foreach ($images as $i => $im) {
        $cap = t($im['caption'] ?? null, $l);
        $no = plate_no($i, $l);
        if (is_video($im)) {
            $media = film($im, $i, $l);
        } else {
            $alt = t($im['alt'] ?? null, $l);
            $media = '<figure class="g-figure" style="--w:' . (int)($im['w'] ?? 0) . 'px">'
                . '<button type="button" data-lb-open="' . $i . '" class="g-photo" aria-label="' . e($no . ($alt !== '' ? ' — ' . $alt : '')) . '">'
                . img($im, $alt, '(max-width: 760px) 100vw, 76vw', 'g-media', $i === 0) . '</button>'
                . ($cap !== '' ? '<figcaption class="g-caption">' . e($cap) . '</figcaption>' : '') . '</figure>';
        }
        $items .= '<li class="g-item' . ($i === 0 ? ' is-on' : '') . '" id="plate-' . ($i + 1) . '" data-i="' . $i . '">' . $media
            . '<span class="g-no" aria-hidden="true">' . $no . '</span></li>';
        $text = tl($im['text'] ?? null, $l);
        if ($text) {
            $notes .= '<div class="g-note prose-quiet" data-from="' . $i . '">';
            foreach ($text as $para) {
                $notes .= '<p>' . e($para) . '</p>';
            }
            $notes .= '</div>';
        }
    }
    $btn = static fn(string $attr, string $label) => '<button type="button" ' . $attr . '>' . e($label) . '</button>';
    // On phones the stage takes the shape of the photograph shown (site.js updates --r).
    $first = $images[0] ?? [];
    $ratio = min(1.5, (int)($first['h'] ?? 2) / max(1, (int)($first['w'] ?? 3)));
    $lb = dict($l)['lb'];
    $step = static fn(int $dir, string $label, string $glyph) => '<button type="button" data-g-step="' . $dir . '" aria-label="' . e($label) . '" title="' . e($label) . '"><span aria-hidden="true">' . $glyph . '</span></button>';
    return '<div class="gallery" data-gallery data-view="single" data-of="' . e($g['of']) . '" style="--r:' . round($ratio, 3) . '">'
        . '<div class="g-stage" data-g-stage><ol class="g-list">' . $items . '</ol></div>'
        . '<div class="g-bar" data-g-bar hidden>'
        . '<div class="g-steps">' . ($n > 1 ? $step(-1, $lb['prev'], $l === 'fa' ? '→' : '←') : '')
        . '<p class="g-count" data-g-count aria-live="polite"></p>'
        . ($n > 1 ? $step(1, $lb['next'], $l === 'fa' ? '←' : '→') : '') . '</div>'
        . ($next ? '<a class="action link-quiet g-next" data-g-next hidden href="' . e($next[1]) . '">' . e($next[0]) . ' <span aria-hidden="true">' . ($l === 'fa' ? '←' : '→') . '</span></a>' : '')
        . '<div class="g-views" role="group" aria-label="' . e($g['view']) . '">' . $btn('data-g-view="single" aria-pressed="true"', $g['single']) . $btn('data-g-view="index" aria-pressed="false"', $g['index']) . '</div>'
        . '</div>'
        . ($notes !== '' ? '<div class="g-notes">' . $notes . '</div>' : '')
        . '</div>';
}
