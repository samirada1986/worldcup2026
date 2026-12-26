<?php
declare(strict_types=1);

if (!defined('SAMIRA')) {
    http_response_code(403);
    exit;
}

/**
 * A quiet index of plates, like the contact page of a photobook. Every photograph keeps its own
 * proportion; each plate links to its place in the sequence.
 */
function index_strip(array $images, string $base, string $l): string
{
    $h = '<ul class="group/strip no-scrollbar -mx-6 flex snap-x snap-mandatory gap-3 overflow-x-auto px-6 pb-2 sm:-mx-10 sm:gap-4 sm:px-10">';
    foreach ($images as $i => $im) {
        if (is_video($im)) {
            $h .= '<li class="shrink-0 snap-start"><a href="' . e($base) . '#plate-' . ($i + 1) . '" aria-label="' . e(plate_no($i, $l) . ' — ' . dict($l)['video']['film']) . '"'
                . ' class="block opacity-100 transition-opacity duration-500 group-hover/strip:opacity-45 hover:!opacity-100 focus-visible:!opacity-100">'
                . '<span class="flex h-[72px] w-[128px] items-center justify-center border border-line font-sans text-caption uppercase tracking-[0.18em] text-stone sm:h-[96px] sm:w-[170px]">' . e(dict($l)['video']['film']) . '</span>'
                . '<span class="caption mt-2 block tabular-nums text-stone-light">' . plate_no($i, $l) . '</span></a></li>';
            continue;
        }
        $thumb = !empty($im['sm']) ? ['src' => $im['sm']] + $im : $im;
        unset($thumb['sm']);
        $h .= '<li class="shrink-0 snap-start"><a href="' . e($base) . '#plate-' . ($i + 1) . '" aria-label="' . e(plate_no($i, $l) . ' — ' . t($im['alt'] ?? null, $l)) . '"'
            . ' class="block opacity-100 transition-opacity duration-500 group-hover/strip:opacity-45 hover:!opacity-100 focus-visible:!opacity-100">'
            . img($thumb, '', '160px', 'h-[72px] w-auto bg-paper-deep sm:h-[96px]')
            . '<span class="caption mt-2 block tabular-nums text-stone-light">' . plate_no($i, $l) . '</span></a></li>';
    }
    return $h . '</ul>';
}

/**
 * One photograph, treated as an object: never cropped, never enlarged past its own pixel width,
 * unveiled once with a slow mask, opens the viewer on click.
 */
function figure(array $images, int $i, string $l, string $sizes = '', string $class = '', bool $priority = false, float $delay = 0): string
{
    $im = $images[$i];
    $w = (int)($im['w'] ?? 0);
    $alt = t($im['alt'] ?? null, $l);
    $cap = t($im['caption'] ?? null, $l);
    if (is_video($im)) {
        return film($im, $i, $l, $class, $delay);
    }
    $sizes = $sizes ?: "(max-width: {$w}px) 100vw, {$w}px";
    return '<figure id="plate-' . ($i + 1) . '" class="group scroll-mt-24 ' . e($class) . '" style="max-width:' . $w . 'px">'
        . '<button type="button" data-lb-open="' . $i . '" data-reveal="mask" data-state="visible"' . ($priority ? ' data-priority' : '')
        . ($delay ? ' style="--d:' . $delay . 's"' : '')
        . ' class="relative block w-full cursor-zoom-in overflow-hidden bg-paper-deep" aria-label="' . e($alt) . '">'
        . img($im, $alt, $sizes, 'h-auto w-full', $priority) . '</button>'
        . '<figcaption class="caption mt-3 flex items-baseline gap-3">'
        . '<span class="tabular-nums text-stone-light transition-colors duration-500 group-hover:text-ink">' . plate_no($i, $l) . '</span>'
        . ($cap !== '' ? '<span>' . e($cap) . '</span>' : '') . '</figcaption></figure>';
}

/**
 * A film in the sequence: silent and looping while it is on screen (unless motion is reduced),
 * always with a visible Play/Pause control and a full-screen view with sound and controls.
 */
function film(array $im, int $i, string $l, string $class = '', float $delay = 0): string
{
    $d = dict($l)['video'];
    $w = (int)(($im['w'] ?? 0) ?: 1600);
    $h = (int)(($im['h'] ?? 0) ?: 900);
    $alt = t($im['alt'] ?? null, $l);
    $cap = t($im['caption'] ?? null, $l);
    $btn = 'inline-flex min-h-11 items-center font-sans text-caption uppercase tracking-[0.18em] text-stone transition-colors hover:text-ink';
    return '<figure id="plate-' . ($i + 1) . '" class="group scroll-mt-24 ' . e($class) . '" style="max-width:' . $w . 'px">'
        . '<div data-reveal="mask" data-state="visible"' . ($delay ? ' style="--d:' . $delay . 's"' : '') . ' class="relative bg-paper-deep">'
        . '<video data-film muted loop playsinline preload="metadata" width="' . $w . '" height="' . $h . '" src="' . e(asset($im['src'])) . '#t=0.001"'
        . ' class="block h-auto w-full"' . ($alt !== '' ? ' aria-label="' . e($alt) . '"' : '') . '></video></div>'
        . '<figcaption class="caption mt-1 flex flex-wrap items-baseline gap-x-3">'
        . '<span class="tabular-nums text-stone-light">' . plate_no($i, $l) . '</span>'
        . ($cap !== '' ? '<span>' . e($cap) . '</span>' : '')
        . '<span class="ms-auto flex gap-5"><button type="button" data-film-toggle class="' . $btn . '">' . e($d['play']) . '</button>'
        . '<button type="button" data-lb-open="' . $i . '" class="' . $btn . '">' . e($d['full']) . '</button></span>'
        . '</figcaption></figure>';
}

/**
 * The artist controls the ORDER and may give any photograph a hint: large / pair / left / right / auto.
 * "auto" lets the rhythm fall out of the order: a large opening plate, then pairs, singles alternating sides.
 */
function compose_editorial(array $images): array
{
    $rows = [];
    $side = 'left';
    $n = count($images);
    for ($i = 0; $i < $n;) {
        $h = $images[$i]['hint'] ?? 'auto';
        $next = $images[$i + 1] ?? null;
        $nextSolo = $next && in_array($next['hint'] ?? '', ['large', 'left', 'right'], true);
        if ($h === 'large' || ($i === 0 && $h === 'auto')) {
            $rows[] = ['large', $i];
            $i++;
        } elseif ($h === 'left' || $h === 'right') {
            $rows[] = [$h, $i];
            $side = $h === 'left' ? 'right' : 'left';
            $i++;
        } elseif (($h === 'pair' || $h === 'auto') && $next && !$nextSolo) {
            $rows[] = ['pair', $i, $i + 1];
            $i += 2;
        } else {
            $rows[] = [$side, $i];
            $side = $side === 'left' ? 'right' : 'left';
            $i++;
        }
    }
    return $rows;
}

function sequence(array $images, string $mode, string $l): string
{
    if ($mode === 'essay') {
        $h = '<div class="flex flex-col items-center gap-24 sm:gap-40">';
        foreach ($images as $i => $_) {
            $h .= '<div class="w-full">' . figure($images, $i, $l, '', 'mx-auto', $i === 0) . '</div>';
        }
        return $h . '</div>';
    }
    if ($mode === 'archive') {
        $h = '<div class="flex flex-col gap-20 sm:gap-32">';
        foreach ($images as $i => $im) {
            $flip = $i % 2 === 1;
            $note = tl($im['text'] ?? null, $l);
            $h .= '<div class="grid gap-6 lg:grid-cols-12 lg:items-end lg:gap-10">'
                . '<div class="lg:col-span-7' . ($flip ? ' lg:order-2' : '') . '">' . figure($images, $i, $l, '', '', $i === 0) . '</div>'
                . '<div ' . rv() . ' class="lg:col-span-4 ' . ($flip ? 'lg:order-1 lg:col-start-2' : 'lg:col-start-9') . '">';
            if ($note) {
                $h .= '<div class="prose-quiet">';
                foreach ($note as $p) {
                    $h .= '<p class="!text-ui">' . e($p) . '</p>';
                }
                $h .= '</div>';
            }
            $h .= '</div></div>';
        }
        return $h . '</div>';
    }

    $h = '<div class="flex flex-col gap-20 sm:gap-32 lg:gap-40">';
    foreach (compose_editorial($images) as $r => $row) {
        if ($row[0] === 'pair') {
            // Reading order is never swapped; only which plate drops lower alternates.
            $rev = $r % 2 === 1;
            $h .= '<div class="grid gap-12 sm:grid-cols-2 sm:gap-10 lg:gap-16">'
                . '<div class="' . ($rev ? 'sm:mt-24' : '') . '">' . figure($images, $row[1], $l, '(max-width: 640px) 100vw, 46vw') . '</div>'
                . '<div class="ms-auto w-[84%] sm:w-full' . (!$rev ? ' sm:mt-24' : '') . '">' . figure($images, $row[2], $l, '(max-width: 640px) 84vw, 46vw', '', false, 0.12) . '</div>'
                . '</div>';
        } elseif ($row[0] === 'large') {
            $h .= '<div class="w-full lg:w-[88%]">' . figure($images, $row[1], $l, '(max-width: 1024px) 100vw, 88vw', '', $row[1] === 0) . '</div>';
        } else {
            $h .= '<div class="w-full lg:w-[64%]' . ($row[0] === 'right' ? ' lg:ms-auto' : '') . '">' . figure($images, $row[1], $l, '(max-width: 1024px) 100vw, 64vw') . '</div>';
        }
    }
    return $h . '</div>';
}
