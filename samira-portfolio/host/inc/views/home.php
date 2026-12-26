<?php
/** @var string $l @var array $d @var array $f */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
$plates = home_plates(3);
$all = projects();
// The artist's own words when given, otherwise the first line of the biography.
$words = tl($s['statement'] ?? null, $l) ?: tl($s['biography'] ?? null, $l);
$lede = t($s['home_lede'] ?? null, $l);

$plate = static function (array $entry, string $sizes, bool $priority, string $l): string {
    [$im, $p, $i] = $entry;
    return '<figure class="group" style="max-width:' . (int)$im['w'] . 'px">'
        . '<a href="' . e(href("/$l/works/" . $p['slug'])) . '#plate-' . ($i + 1) . '" class="block bg-paper-deep" data-reveal="mask" data-state="visible"' . ($priority ? ' data-priority' : '') . '>'
        . img($im, t($im['alt'] ?? null, $l), $sizes, 'h-auto w-full transition-opacity duration-500 group-hover:opacity-85', $priority) . '</a>'
        . '<figcaption class="caption mt-3 flex items-baseline gap-3"><span class="tabular-nums text-stone-light">' . plate_no($i, $l) . '</span>'
        . '<span class="transition-colors duration-300 group-hover:text-ink">' . e(t($p['title'], $l)) . '</span></figcaption></figure>';
};
?>
<section class="mx-auto max-w-wide px-6 pt-8 sm:px-10 sm:pt-12">
  <div class="grid gap-y-12 lg:grid-cols-12 lg:gap-x-10">
    <!-- Identity: who, what, where — set small; the photographs carry the page. -->
    <div class="flex flex-col justify-between gap-10 lg:col-span-4 lg:min-h-[min(80vh,760px)] lg:pb-2">
      <div>
        <h1 class="<?= $fontTitle ?> text-display-md font-light text-ink"><?= e(t($s['name'] ?? null, $l)) ?></h1>
        <p class="mt-3 font-sans text-ui text-stone"><?= e(t($s['role'] ?? null, $l)) ?><span class="text-stone-light"> · <?= e(t($s['location'] ?? null, $l)) ?></span></p>
      </div>
      <div class="max-w-sm">
        <?php if ($lede !== ''): ?><p class="font-serif text-lede text-ink"><?= e($lede) ?></p><?php endif; ?>
        <nav class="mt-8 hidden flex-col border-t border-line lg:flex" aria-label="<?= e($d['home']['works']) ?>">
          <?php foreach ($all as $k => $p): ?>
            <a href="<?= e(href("/$l/works/" . $p['slug'])) ?>" class="group flex min-h-12 items-baseline gap-4 border-b border-line py-3">
              <span class="caption tabular-nums text-stone-light"><?= plate_no($k, $l) ?></span>
              <span class="<?= $fontTitle ?> text-body text-ink"><?= e(t($p['title'], $l)) ?></span>
              <span class="ms-auto font-sans text-ui text-stone transition-transform duration-500 ease-quiet group-hover:translate-x-1 rtl:group-hover:-translate-x-1" aria-hidden="true"><?= $arrow ?></span>
            </a>
          <?php endforeach; ?>
        </nav>
      </div>
    </div>

    <!-- A small, asymmetric hang: one large plate, two smaller ones offset in their own column. -->
    <div class="lg:col-span-8">
      <div class="grid grid-cols-2 gap-x-5 gap-y-10 sm:gap-x-8 lg:grid-cols-8 lg:gap-x-8">
        <?php if (isset($plates[0])): ?>
          <div class="col-span-2 lg:col-span-5 lg:row-span-2"><?= $plate($plates[0], '(max-width: 1024px) 100vw, 40vw', true, $l) ?></div>
        <?php endif; ?>
        <?php if (isset($plates[1])): ?>
          <div class="lg:col-span-3 lg:mt-[22%]"><?= $plate($plates[1], '(max-width: 1024px) 50vw, 24vw', false, $l) ?></div>
        <?php endif; ?>
        <?php if (isset($plates[2])): ?>
          <div class="mt-16 lg:col-span-3 lg:mt-0 lg:self-end lg:ps-[18%]"><?= $plate($plates[2], '(max-width: 1024px) 50vw, 20vw', false, $l) ?></div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- Works: the way in, stated plainly. -->
<section class="mx-auto mt-20 max-w-wide px-6 sm:mt-28 sm:px-10">
  <div <?= rv() ?> class="flex items-baseline justify-between border-b border-ink pb-4">
    <h2 class="eyebrow !text-ink"><?= e($d['home']['works']) ?></h2>
    <a href="<?= e(href("/$l/works")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-stone link-quiet"><?= e($d['home']['all']) ?> <?= $arrow ?></a>
  </div>
  <ul>
    <?php foreach ($all as $k => $p): $c = cover($p); $year = t($p['year'] ?? null, $l); $medium = t($p['medium'] ?? null, $l); ?>
      <li class="border-b border-line">
        <a <?= rv() ?> href="<?= e(href("/$l/works/" . $p['slug'])) ?>" class="group grid grid-cols-[2.5rem_1fr] items-center gap-x-4 gap-y-4 py-8 sm:grid-cols-[3rem_1fr_auto] sm:gap-x-8">
          <span class="caption tabular-nums text-stone-light"><?= plate_no($k, $l) ?></span>
          <span>
            <span class="<?= $fontTitle ?> block text-display-md font-light text-ink"><?= e(t($p['title'], $l)) ?></span>
            <span class="caption mt-2 block"><?= e(implode(' · ', array_filter([$year, $medium, sprintf($d['home']['photos'], num(count(stills($p['images'])), $l))]))) ?></span>
          </span>
          <span class="col-start-2 block w-28 sm:col-start-auto sm:w-44" style="max-width:<?= (int)$c['w'] ?>px">
            <?= img($c, '', '176px', 'h-auto w-full bg-paper-deep transition-opacity duration-500 group-hover:opacity-85') ?>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</section>

<?php if ($words): ?>
<section class="mx-auto mt-28 max-w-wide px-6 sm:mt-40 sm:px-10">
  <div class="grid gap-8 lg:grid-cols-12 lg:gap-10">
    <h2 <?= rv() ?> class="eyebrow lg:col-span-4"><?= e(tl($s['statement'] ?? null, $l) ? $d['statement'] : $d['home']['practice']) ?></h2>
    <div <?= rv(0.08) ?> class="lg:col-span-7 lg:col-start-6">
      <p class="<?= $fontTitle ?> text-lede font-light text-ink"><?= e($words[0]) ?></p>
      <div class="mt-8 flex flex-wrap gap-x-8 gap-y-2">
        <a href="<?= e(href("/$l/about")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-ink link-quiet"><?= e($d['home']['more']) ?> <?= $arrow ?></a>
        <a href="<?= e(href("/$l/cv")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-stone link-quiet"><?= e($d['about']['cv']) ?></a>
        <a href="<?= e(href("/$l/contact")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-stone link-quiet"><?= e($d['contact']['title']) ?></a>
      </div>
    </div>
  </div>
</section>
<?php endif; ?>
