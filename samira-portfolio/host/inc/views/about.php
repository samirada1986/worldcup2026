<?php
/** @var string $l @var array $d */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$portrait = $s['portrait'] ?? null;
?>
<div class="page-wide">
  <?= page_head($d['about']['title'], $l) ?>

  <div class="grid gap-10 <?= !empty($portrait['src']) ? 'lg:grid-cols-[1.4fr_1fr]' : '' ?> lg:gap-20">
    <div>
      <p class="<?= $fontTitle ?> text-lede text-ink"><?= e(t($s['name'] ?? null, $l)) ?></p>
      <p class="caption mt-1"><?= e(t($s['role'] ?? null, $l)) ?> · <?= e(t($s['location'] ?? null, $l)) ?></p>

      <div <?= rv(0.08) ?> class="prose-quiet mt-6 max-w-reading">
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
    <div <?= rv(0.12) ?> class="order-first w-full max-w-[16rem] lg:order-none lg:max-w-none">
      <div class="relative bg-paper-deep lg:sticky lg:top-28" style="max-width:<?= (int)$portrait['w'] ?>px">
        <?= img($portrait, t($portrait['alt'] ?? null, $l), '(max-width:1024px) 100vw, 40vw') ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
