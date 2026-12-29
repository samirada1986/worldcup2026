<?php
/** @var string $l @var array $d @var array $projects */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
?>
<div class="page-wide">
  <?php $wi = t($s['works_intro'] ?? null, $l); echo page_head($d['works']['title'], $l, $wi !== '' ? '<p class="caption max-w-reading">' . e($wi) . '</p>' : ''); ?>

  <ul class="works">
    <?php foreach ($projects as $k => $p): $c = cover($p); $year = t($p['year'] ?? null, $l); ?>
      <li>
        <a href="<?= e(href("/$l/works/" . $p['slug'])) ?>">
          <span class="fit" style="<?= ratio($c) ?>"><?= img($c, t($c['alt'] ?? null, $l), '(max-width: 900px) 100vw, 60vw', '', $k === 0) ?></span>
          <span class="works-name">
            <span class="<?= $fontTitle ?> title-m"><?= e(t($p['title'], $l)) ?></span>
            <?php if ($year !== ''): ?><span class="caption"><?= e($year) ?></span><?php endif; ?>
          </span>
        </a>
      </li>
    <?php endforeach; ?>
  </ul>
</div>
