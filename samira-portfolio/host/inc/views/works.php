<?php
/** @var string $l @var array $d @var array $projects */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
?>
<div class="page-wide">
  <div <?= rv() ?> class="flex flex-wrap items-end justify-between gap-x-8 gap-y-3 pt-8">
    <h1 class="<?= $fontTitle ?> text-display-md font-light text-ink"><?= e($d['works']['title']) ?></h1>
    <?php if (t($s['works_intro'] ?? null, $l) !== ''): ?><p class="caption max-w-reading"><?= e(t($s['works_intro'], $l)) ?></p><?php endif; ?>
  </div>

  <ul class="mt-10 grid gap-x-8 gap-y-14 border-t border-line pt-10 sm:grid-cols-2 lg:grid-cols-3">
    <?php foreach ($projects as $k => $p): $c = cover($p); $year = t($p['year'] ?? null, $l); ?>
      <li>
        <a href="<?= e(href("/$l/works/" . $p['slug'])) ?>" class="group block">
          <span class="work-cell">
            <?= img($c, t($c['alt'] ?? null, $l), '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 32vw', 'transition-opacity duration-500 group-hover:opacity-85', $k === 0) ?>
          </span>
          <span class="mt-4 flex items-baseline gap-4 border-t border-line pt-3">
            <span class="caption tabular-nums text-stone-light"><?= plate_no($k, $l) ?></span>
            <span>
              <span class="<?= $fontTitle ?> block text-lede text-ink"><?= e(t($p['title'], $l)) ?></span>
              <span class="caption block"><?= e(implode(' · ', array_filter([$year, sprintf($d['home']['photos'], num(count($p['images']), $l))]))) ?></span>
            </span>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
