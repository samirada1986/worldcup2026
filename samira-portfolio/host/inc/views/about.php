<?php
/** @var string $l @var array $d */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$portrait = $s['portrait'] ?? null;
$themes = tl($s['themes'] ?? null, $l);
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
        <?php foreach (tl($s['biography'] ?? null, $l) as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
      </div>

      <?php $st = tl($s['statement'] ?? null, $l); if ($st): ?>
      <section <?= rv() ?> class="mt-16 max-w-reading border-s border-ink ps-6 sm:ps-8">
        <h2 class="eyebrow mb-5"><?= e($d['statement']) ?></h2>
        <div class="prose-quiet"><?php foreach ($st as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
      </section>
      <?php endif; ?>

      <?php if ($themes): ?>
      <div <?= rv() ?> class="mt-14">
        <div class="rule-clay mb-5"></div>
        <h2 class="eyebrow mb-5"><?= e($d['about']['themes']) ?></h2>
        <ul class="flex flex-col gap-2.5">
          <?php foreach ($themes as $th): ?><li class="<?= $fontTitle ?> text-lede font-light text-ink"><?= e($th) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>

      <div <?= rv() ?> class="mt-12 flex flex-wrap gap-x-8 gap-y-3">
        <a href="<?= e(href("/$l/cv")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-ink link-quiet"><?= e($d['about']['cv']) ?> <?= $l === 'fa' ? '←' : '→' ?></a>
        <a href="<?= e(href("/$l/contact")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-stone link-quiet"><?= e($d['contact']['title']) ?></a>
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
