<?php
/** @var string $l @var array $d @var array $projects */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
?>
<div class="page-wide">
  <?php $wi = t($s['works_intro'] ?? null, $l); echo page_head($d['works']['title'], $l, $wi !== '' ? '<p class="caption max-w-reading">' . e($wi) . '</p>' : ''); ?>

  <ul class="grid gap-x-8 gap-y-14 <?= count($projects) > 1 ? 'sm:grid-cols-2' : 'max-w-3xl' ?>">
    <?php foreach ($projects as $k => $p): $c = cover($p); $year = t($p['year'] ?? null, $l); $medium = t($p['medium'] ?? null, $l); $on = ($p['status'] ?? '') === 'ongoing' && !preg_match('/ongoing|تاکنون|ادامه/iu', $year) ? $d['works']['ongoing'] : ''; ?>
      <li>
        <a href="<?= e(href("/$l/works/" . $p['slug'])) ?>" class="group block">
          <span class="work-cell">
            <?= img($c, t($c['alt'] ?? null, $l), '(max-width: 640px) 100vw, 46vw', 'transition-opacity duration-500 group-hover:opacity-85', $k === 0) ?>
          </span>
          <span class="mt-4 flex items-baseline gap-4 border-t border-line pt-3">
            <span class="caption tabular-nums text-stone-light"><?= plate_no($k, $l) ?></span>
            <span>
              <span class="<?= $fontTitle ?> block text-lede text-ink"><?= e(t($p['title'], $l)) ?></span>
              <span class="caption block"><?= e(implode(' · ', array_filter([$on, $year, sprintf($d['home']['photos'], num(count(artworks($p)), $l))]))) ?></span>
              <?php if ($medium !== ''): ?><span class="caption block text-stone-light"><?= e($medium) ?></span><?php endif; ?>
            </span>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
