<?php
/** @var string $l @var array $d @var array $projects */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
?>
<div class="mx-auto max-w-[96rem] px-6 pt-14 sm:px-10 sm:pt-20">
  <div <?= rv() ?> class="grid gap-6 lg:grid-cols-12 lg:gap-12">
    <div class="lg:col-span-5">
      <p class="eyebrow"><?= e($d['works']['title']) ?></p>
      <h1 class="<?= $fontTitle ?> mt-4 text-display-lg font-light text-ink"><?= e($d['works']['title']) ?></h1>
    </div>
    <?php if (t($s['works_intro'] ?? null, $l) !== ''): ?>
      <p class="font-serif text-lede text-stone lg:col-span-6 lg:col-start-7 lg:self-end"><?= e(t($s['works_intro'], $l)) ?></p>
    <?php endif; ?>
  </div>

  <ul class="mt-14 border-t border-line sm:mt-20">
    <?php foreach ($projects as $k => $p): $c = cover($p); $year = t($p['year'] ?? null, $l); $medium = t($p['medium'] ?? null, $l); ?>
      <li class="border-b border-line">
        <div <?= rv() ?>>
          <a href="<?= e(href("/$l/works/" . $p['slug'])) ?>" class="group grid gap-6 py-10 sm:py-14 lg:grid-cols-12 lg:items-end lg:gap-12">
            <div class="lg:col-span-7">
              <div class="bg-paper-deep" style="max-width:<?= (int)$c['w'] ?>px">
                <?= img($c, t($c['alt'] ?? null, $l), '(max-width: 1024px) 100vw, min(52vw, ' . (int)$c['w'] . 'px)', 'h-auto w-full transition-opacity duration-500 group-hover:opacity-90') ?>
              </div>
            </div>
            <div class="lg:col-span-4 lg:col-start-9">
              <p class="eyebrow"><span class="tabular-nums"><?= plate_no($k, $l) ?></span> — <?= e(($p['status'] ?? '') === 'ongoing' ? $d['works']['ongoing'] : t($p['kicker'] ?? null, $l)) ?></p>
              <h2 class="<?= $fontTitle ?> mt-3 text-display-md font-light text-ink"><?= e(t($p['title'], $l)) ?></h2>
              <dl class="mt-6 grid grid-cols-[auto_1fr] gap-x-8 gap-y-2 font-sans text-meta text-stone">
                <?php if ($year !== ''): ?><dt class="text-stone-light"><?= e($d['works']['year']) ?></dt><dd><?= e($year) ?></dd><?php endif; ?>
                <?php if ($medium !== ''): ?><dt class="text-stone-light"><?= e($d['works']['medium']) ?></dt><dd><?= e($medium) ?></dd><?php endif; ?>
                <dt class="text-stone-light"><?= e($d['works']['plates']) ?></dt><dd class="tabular-nums"><?= num(count($p['images']), $l) ?></dd>
              </dl>
              <span class="mt-8 inline-block font-sans text-ui text-ink link-quiet"><?= e($d['works']['view']) ?> <?= $arrow ?></span>
            </div>
          </a>
        </div>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
