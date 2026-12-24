<?php
/** @var string $l @var array $d @var array $f */
$s = site_data();
$base = href("/$l/works/" . $f['slug']);
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
$cover = cover($f);
$ci = cover_index($f);
$count = count($f['images']);
$bio = tl($s['biography'] ?? null, $l);
?>
<section class="mx-auto max-w-[96rem] px-6 pt-8 sm:px-10 sm:pt-12">
  <div class="grid gap-10 lg:grid-cols-12 lg:gap-12">
    <div class="order-2 flex flex-col justify-between gap-12 lg:order-1 lg:col-span-5 lg:min-h-[min(68vh,620px)]">
      <p class="eyebrow"><?= e(t($s['location'] ?? null, $l)) ?></p>
      <div>
        <h1 class="<?= $fontTitle ?> text-display-xl font-light text-ink"><?= e(t($s['name'] ?? null, $l)) ?></h1>
        <p class="rule-clay mt-8"></p>
        <?php if (t($s['home_lede'] ?? null, $l) !== ''): ?>
          <p class="mt-6 max-w-sm font-serif text-lede text-stone"><?= e(t($s['home_lede'], $l)) ?></p>
        <?php endif; ?>
      </div>
      <a href="<?= e($base) ?>" class="group inline-flex min-h-11 w-fit items-center gap-3 font-sans text-ui text-ink">
        <span class="link-quiet"><?= e($d['home']['enter']) ?></span>
        <span class="transition-transform duration-500 ease-quiet group-hover:translate-x-1 rtl:group-hover:-translate-x-1"><?= $arrow ?></span>
        <span class="caption text-stone-light"><?= e(sprintf($d['home']['photos'], num($count, $l))) ?></span>
      </a>
    </div>

    <figure class="order-1 lg:order-2 lg:col-span-7" style="max-width:<?= (int)$cover['w'] ?>px">
      <a href="<?= e($base) ?>#plate-<?= $ci + 1 ?>" class="block overflow-hidden bg-paper-deep">
        <?= img($cover, t($cover['alt'] ?? null, $l), '(max-width: 1024px) 100vw, min(58vw, ' . (int)$cover['w'] . 'px)', 'h-auto w-full', true) ?>
      </a>
      <figcaption class="caption mt-3 flex items-baseline gap-3">
        <span class="tabular-nums text-stone-light"><?= plate_no($ci, $l) ?></span>
        <span><?= e(t($f['title'], $l)) ?></span>
      </figcaption>
    </figure>
  </div>
</section>

<section class="mx-auto mt-24 max-w-[96rem] px-6 sm:mt-36 sm:px-10">
  <div <?= rv() ?> class="mb-6 flex items-baseline justify-between border-b border-line pb-4">
    <h2 class="eyebrow"><?= e($d['home']['plates']) ?></h2>
    <a href="<?= e($base) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-stone link-quiet"><?= e(t($f['title'], $l)) ?> <?= $arrow ?></a>
  </div>
  <div <?= rv() ?>><?= index_strip($f['images'], $base, $l) ?></div>
</section>

<?php if ($bio): ?>
<section class="mx-auto mt-28 max-w-[96rem] px-6 sm:mt-40 sm:px-10">
  <div class="grid gap-8 border-t border-line pt-12 lg:grid-cols-12 lg:gap-12">
    <div <?= rv() ?> class="lg:col-span-5"><h2 class="eyebrow"><?= e($d['home']['practice']) ?></h2></div>
    <div <?= rv(0.08) ?> class="lg:col-span-6 lg:col-start-7">
      <p class="<?= $fontTitle ?> text-lede font-light text-ink"><?= e($bio[0]) ?></p>
      <a href="<?= e(href("/$l/about")) ?>" class="mt-6 inline-flex min-h-11 items-center font-sans text-ui text-ink link-quiet"><?= e($d['about']['title']) ?> <?= $arrow ?></a>
    </div>
  </div>
</section>
<?php endif; ?>
