<?php
/** @var string $l @var array $d */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$portrait = $s['portrait'] ?? null;
?>
<div class="mx-auto max-w-wide px-6 pt-16 sm:px-10 sm:pt-24">
  <div <?= rv() ?>><p class="eyebrow"><?= e($d['about']['title']) ?></p></div>

  <div class="mt-8 grid gap-12 <?= !empty($portrait['src']) ? 'lg:grid-cols-[1.4fr_1fr]' : '' ?> lg:gap-20">
    <div>
      <div <?= rv() ?>>
        <h1 class="<?= $fontTitle ?> text-display-md font-light text-ink"><?= e(t($s['name'] ?? null, $l)) ?></h1>
        <p class="mt-3 font-serif text-body text-stone"><?= e(t($s['role'] ?? null, $l)) ?> · <?= e(t($s['location'] ?? null, $l)) ?></p>
      </div>

      <div <?= rv(0.08) ?> class="prose-quiet mt-10 max-w-reading">
        <?php foreach (tl($s['bio_short'] ?? null, $l) ?: tl($s['biography'] ?? null, $l) as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
      </div>

      <?php if ($st = tl($s['statement'] ?? null, $l)): ?>
      <section class="mt-12 max-w-reading border-t border-line pt-5">
        <h2 class="eyebrow mb-4"><?= e($d['statement']) ?></h2>
        <div class="prose-quiet"><?php foreach ($st as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
      </section>
      <?php endif; ?>

      <?php $cv = $s['cv'] ?? []; foreach ([['education', $s['education'] ?? null], ['exhibitions', $cv['exhibitions'] ?? null], ['publications', $cv['publications'] ?? null], ['awards', $cv['awards'] ?? null]] as [$key, $val]):
          $list = tl($val, $l); if (!$list) { continue; } ?>
      <section class="mt-12 max-w-reading border-t border-line pt-5">
        <h2 class="eyebrow mb-4"><?= e($d['cv'][$key]) ?></h2>
        <ul class="flex flex-col gap-2"><?php foreach ($list as $item): ?><li class="<?= $fontTitle ?> text-body text-ink"><?= e($item) ?></li><?php endforeach; ?></ul>
      </section>
      <?php endforeach; ?>

      <div class="mt-12 max-w-reading border-t border-line pt-5">
        <h2 class="eyebrow mb-2"><?= e($d['files']['downloads']) ?></h2>
        <?= downloads($l) ?>
        <a href="<?= e(href("/$l/contact")) ?>" class="action-quiet link-quiet mt-2"><?= e($d['contact']['title']) ?></a>
      </div>
    </div>

    <?php if (!empty($portrait['src'])): ?>
    <div <?= rv(0.12) ?>>
      <div class="relative bg-paper-deep lg:sticky lg:top-28" style="max-width:<?= (int)$portrait['w'] ?>px">
        <?= img($portrait, t($portrait['alt'] ?? null, $l), '(max-width:1024px) 100vw, 40vw') ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
