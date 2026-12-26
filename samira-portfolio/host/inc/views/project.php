<?php
/** @var string $l @var array $d @var array $p */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
$back = $l === 'fa' ? '→' : '←';
$images = $p['images'];
$base = href("/$l/works/" . $p['slug']);
$intro = tl($p['intro'] ?? null, $l);
$year = t($p['year'] ?? null, $l);
$medium = t($p['medium'] ?? null, $l);
$all = projects();
$next = null;
foreach ($all as $i => $x) {
    if ($x['slug'] === $p['slug'] && count($all) > 1) {
        $next = $all[($i + 1) % count($all)];
    }
}
$url = site_url();
$ld = ['@context' => 'https://schema.org', '@type' => 'ImageGallery', 'name' => t($p['title'], $l), 'description' => $intro[0] ?? '',
       'author' => ['@type' => 'Person', 'name' => t($s['name'] ?? null, $l)], 'image' => array_map(static fn($im) => [
           '@type' => 'ImageObject', 'contentUrl' => $url . '/' . $im['src'], 'description' => t($im['alt'] ?? null, $l),
           'width' => (int)$im['w'], 'height' => (int)$im['h']], array_values(stills($images)))];
?>
<article class="mx-auto max-w-[96rem] px-6 pt-14 sm:px-10 sm:pt-20">
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  <script type="application/json" data-lb-items><?= lightbox_json($images, $l) ?></script>

  <header class="grid gap-10 lg:grid-cols-12 lg:gap-12">
    <div <?= rv() ?> class="lg:col-span-5">
      <p class="eyebrow"><?= e(($p['status'] ?? '') === 'ongoing' ? $d['works']['ongoing'] : t($p['kicker'] ?? null, $l)) ?></p>
      <h1 class="<?= $fontTitle ?> mt-4 text-display-lg font-light text-ink"><?= e(t($p['title'], $l)) ?></h1>
      <dl class="mt-8 grid grid-cols-[auto_1fr] gap-x-8 gap-y-2 font-sans text-meta text-stone">
        <?php if ($year !== ''): ?><dt class="text-stone-light"><?= e($d['works']['year']) ?></dt><dd><?= e($year) ?></dd><?php endif; ?>
        <?php if ($medium !== ''): ?><dt class="text-stone-light"><?= e($d['works']['medium']) ?></dt><dd><?= e($medium) ?></dd><?php endif; ?>
        <dt class="text-stone-light"><?= e($d['works']['plates']) ?></dt><dd class="tabular-nums"><?= num(count($images), $l) ?></dd>
      </dl>
    </div>
    <?php if ($intro): ?>
    <div <?= rv(0.08) ?> class="prose-quiet lg:col-span-6 lg:col-start-7 lg:self-end">
      <?php foreach ($intro as $i => $para): ?>
        <p class="<?= $i === 0 ? '!font-light !text-lede !leading-snug text-ink' : '' ?>"><?= e($para) ?></p>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </header>

  <div class="mt-16 sm:mt-24"><?= sequence($images, (string)($p['layout'] ?? 'editorial'), $l) ?></div>

  <?php $st = tl($p['statement'] ?? null, $l); if ($st): ?>
  <section <?= rv() ?> class="mt-28 grid gap-6 border-t border-line pt-10 sm:mt-40 lg:grid-cols-12 lg:gap-12">
    <h2 class="eyebrow lg:col-span-4"><?= e($d['statement']) ?></h2>
    <div class="prose-quiet max-w-reading lg:col-span-7 lg:col-start-6"><?php foreach ($st as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <footer class="mt-28 border-t border-line pt-10 sm:mt-40">
    <div <?= rv() ?> class="mb-10">
      <h2 class="eyebrow mb-5"><?= e($d['home']['plates']) ?></h2>
      <?= index_strip($images, $base, $l) ?>
    </div>
    <div class="mt-16 flex flex-col gap-6 sm:flex-row sm:items-end sm:justify-between">
      <a href="<?= e(href("/$l/works")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-stone link-quiet"><?= $back ?> <?= e($d['project']['back']) ?></a>
      <?php if ($next): ?>
        <a href="<?= e(href("/$l/works/" . $next['slug'])) ?>" class="group text-end">
          <span class="eyebrow block"><?= e($d['project']['next']) ?></span>
          <span class="<?= $fontTitle ?> text-display-md font-light text-ink"><?= e(t($next['title'], $l)) ?> <?= $arrow ?></span>
        </a>
      <?php else: ?>
        <a href="<?= e(href("/$l/about")) ?>" class="inline-flex min-h-11 items-center font-sans text-ui text-ink link-quiet"><?= e($d['about']['title']) ?> <?= $arrow ?></a>
      <?php endif; ?>
    </div>
  </footer>
</article>
