<?php
/** @var string $l @var array $d */
$s = site_data();
// The home page is a title wall: the featured project's cover (both chosen in the admin), then the other series.
$all = projects();
$lead = featured_project();
$rest = array_values(array_filter($all, static fn($p) => !$lead || $p['slug'] !== $lead['slug']));
$font = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
$ig = instagram_handle();
?>
<h1 class="sr-only"><?= e(t($s['name'] ?? null, $l)) ?> — <?= e(t($s['role'] ?? null, $l)) ?></h1>
<div class="page-wide home">
  <?php if ($lead): ?><p class="ghost <?= $font ?>" aria-hidden="true"><?= e(t($lead['title'], $l)) ?></p><?php endif; ?>
  <?php if ($lead): $c = cover($lead); ?>
    <a href="<?= e(href("/$l/works/" . $lead['slug'])) ?>" class="home-lead">
      <span class="home-lead-image" style="<?= ratio($c) ?>"><?= img($c, t($c['alt'] ?? null, $l), '(max-width: 900px) 100vw, 70vw', '', true) ?></span>
      <span class="home-lead-title">
        <span class="<?= $font ?> title-xl"><?= e(t($lead['title'], $l)) ?></span>
        <span class="caption block"><?= e(t($lead['year'] ?? null, $l)) ?></span>
      </span>
    </a>
  <?php endif; ?>

  <p class="home-who">
    <span><?= e(t($s['name'] ?? null, $l)) ?> · <?= e(t($s['role'] ?? null, $l)) ?> · <?= e(t($s['location'] ?? null, $l)) ?></span>
    <a href="<?= e(href("/$l/about")) ?>" class="action link-quiet"><?= e($d['home']['bio']) ?></a>
    <?php if ($ig !== ''): ?><a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer" class="action-quiet link-quiet"><?= e($d['contact']['instagram']) ?></a><?php endif; ?>
  </p>

  <?php if ($rest): ?>
    <ul class="home-more">
      <?php foreach ($rest as $p): $c = cover($p); ?>
        <li><a href="<?= e(href("/$l/works/" . $p['slug'])) ?>">
          <span class="fit" style="<?= ratio($c) ?>"><?= img($c, t($c['alt'] ?? null, $l), '(max-width: 900px) 100vw, 45vw') ?></span>
          <span class="<?= $font ?> title-m"><?= e(t($p['title'], $l)) ?> <span aria-hidden="true"><?= $arrow ?></span></span>
        </a></li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>
