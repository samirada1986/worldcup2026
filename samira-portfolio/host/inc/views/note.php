<?php
/** @var string $l @var array $d @var array $n */
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$back = ($l === 'fa' ? '→ ' : '← ') . $d['journal']['back'];
?>
<article class="mx-auto max-w-3xl px-6 pt-16 sm:px-10 sm:pt-28">
  <div <?= rv() ?>>
    <a href="<?= e(href("/$l/journal")) ?>" class="eyebrow link-quiet"><?= e($back) ?></a>
    <p class="eyebrow mt-10"><?= e(t($n['kicker'] ?? null, $l)) ?></p>
    <h1 class="<?= $fontTitle ?> mt-4 text-display-md font-light text-ink"><?= e(t($n['title'], $l)) ?></h1>
    <p class="mt-4 font-sans text-ui text-stone-light"><?= e(fmt_date((string)($n['date'] ?? ''), $l, true)) ?></p>
    <div class="rule-clay mt-8"></div>
  </div>
  <?php if (t($n['pull'] ?? null, $l) !== ''): ?>
    <div <?= rv(0.06) ?>><p class="<?= $fontTitle ?> my-10 text-lede font-light leading-snug text-ink sm:text-display-md"><?= e(t($n['pull'], $l)) ?></p></div>
  <?php endif; ?>
  <div <?= rv(0.08) ?> class="prose-quiet mt-8">
    <?php foreach (tl($n['body'] ?? null, $l) as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
  </div>
  <div <?= rv() ?> class="mt-16 border-t border-line pt-8">
    <a href="<?= e(href("/$l/journal")) ?>" class="font-sans text-ui text-stone link-quiet"><?= e($back) ?></a>
  </div>
</article>
