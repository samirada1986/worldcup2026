<?php
/** @var string $l @var array $d */
$s = site_data();
$font = $l === 'fa' ? 'font-fa' : 'font-serif';
$c = $d['cv'];
$section = static function (string $title, array $items) use ($font): string {
    if (!$items) {
        return '';
    }
    $h = '<section ' . rv() . ' class="grid gap-4 border-t border-line py-7 sm:grid-cols-[0.5fr_1.5fr] sm:gap-10"><h2 class="eyebrow pt-1">' . e($title) . '</h2><ul class="flex flex-col gap-2.5">';
    foreach ($items as $it) {
        $h .= '<li class="' . $font . ' text-body leading-relaxed text-ink">' . e($it) . '</li>';
    }
    return $h . '</ul></section>';
};
$cv = $s['cv'] ?? [];
$ig = instagram_handle();
?>
<div class="mx-auto max-w-4xl px-6 pt-16 sm:px-10 sm:pt-24">
  <div <?= rv() ?> class="flex flex-col gap-6 pb-10 sm:flex-row sm:items-end sm:justify-between">
    <div>
      <p class="eyebrow"><?= e($c['title']) ?></p>
      <h1 class="<?= $font ?> mt-4 text-display-md font-light text-ink"><?= e(t($s['name'] ?? null, $l)) ?></h1>
      <p class="mt-2 font-serif text-body text-stone"><?= e(t($s['role'] ?? null, $l)) ?> · <?= e($c['based']) ?></p>
    </div>
    <?php if ($file = pdf_url($s['cv_pdf'] ?? null)): ?><a href="<?= e($file) ?>" download class="action link-quiet w-fit print:hidden"><?= e($c['download']) ?> ↓</a>
    <?php else: ?><button type="button" data-print class="action link-quiet w-fit print:hidden"><?= e($c['download']) ?> ↓</button><?php endif; ?>
  </div>

  <div class="mt-4">
    <?php $bio = tl($s['biography'] ?? null, $l); if ($bio): ?>
    <section <?= rv() ?> class="grid gap-4 border-t border-line py-7 sm:grid-cols-[0.5fr_1.5fr] sm:gap-10">
      <h2 class="eyebrow pt-1"><?= e($c['profile']) ?></h2>
      <div class="prose-quiet max-w-reading"><?php foreach ($bio as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
    </section>
    <?php endif; ?>
    <?= $section($c['education'], tl($s['education'] ?? null, $l)) ?>
    <?= $section($c['projects'], tl($cv['projects'] ?? null, $l)) ?>
    <?= $section($c['exhibitions'], tl($cv['exhibitions'] ?? null, $l)) ?>
    <?= $section($c['publications'], tl($cv['publications'] ?? null, $l)) ?>
    <?= $section($c['awards'], tl($cv['awards'] ?? null, $l)) ?>
    <section <?= rv() ?> class="grid gap-4 border-y border-line py-7 sm:grid-cols-[0.5fr_1.5fr] sm:gap-10">
      <h2 class="eyebrow pt-1"><?= e($c['contact']) ?></h2>
      <ul class="flex flex-col gap-2 font-sans text-body text-ink">
        <?php if (!empty($s['email'])): ?><li><a href="mailto:<?= e($s['email']) ?>" class="action link-quiet !text-body"><?= e($s['email']) ?></a></li><?php endif; ?>
        <?php if ($ig !== ''): ?><li><a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer" class="action link-quiet !text-body" dir="ltr">@<?= e($ig) ?></a></li><?php endif; ?>
        <li class="text-stone"><?= e(t($s['location'] ?? null, $l)) ?></li>
      </ul>
    </section>
  </div>
</div>
