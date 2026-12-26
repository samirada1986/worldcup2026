<?php
/** @var string $l @var array $d @var array $notes */
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
?>
<div class="mx-auto max-w-wide px-6 pt-16 sm:px-10 sm:pt-24">
  <div <?= rv() ?> class="max-w-3xl">
    <p class="eyebrow"><?= e($d['journal']['title']) ?></p>
    <h1 class="<?= $fontTitle ?> mt-4 text-display-lg font-light text-ink"><?= e($d['journal']['title']) ?></h1>
    <p class="prose-quiet mt-6 max-w-reading"><span class="font-serif text-stone"><?= e($d['journal']['intro']) ?></span></p>
  </div>
  <div class="mt-14 sm:mt-20">
    <?php foreach ($notes as $n): ?>
      <div <?= rv() ?>>
        <a href="<?= e(href("/$l/journal/" . $n['slug'])) ?>" class="group grid gap-4 border-t border-line py-10 sm:grid-cols-[0.5fr_1.5fr] sm:gap-10">
          <div>
            <p class="eyebrow"><?= e(t($n['kicker'] ?? null, $l)) ?></p>
            <p class="mt-2 font-sans text-ui text-stone-light"><?= e(fmt_date((string)($n['date'] ?? ''), $l)) ?></p>
          </div>
          <div>
            <h2 class="<?= $fontTitle ?> text-display-md font-light text-ink transition-colors group-hover:text-clay"><?= e(t($n['title'], $l)) ?></h2>
            <?php if (t($n['pull'] ?? null, $l) !== ''): ?><p class="mt-4 max-w-reading font-serif text-body leading-relaxed text-stone"><?= e(t($n['pull'], $l)) ?></p><?php endif; ?>
            <span class="mt-5 inline-block font-sans text-ui text-ink link-quiet"><?= e($d['journal']['read']) ?> <?= $l === 'fa' ? '←' : '→' ?></span>
          </div>
        </a>
      </div>
    <?php endforeach; ?>
  </div>
</div>
