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
$prev = $next = null;
foreach ($all as $i => $x) {
    if ($x['slug'] === $p['slug'] && count($all) > 1) {
        $next = $all[($i + 1) % count($all)];
        $prev = count($all) > 2 ? $all[($i - 1 + count($all)) % count($all)] : null;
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
      <dl class="mt-8 meta-list">
        <?php if ($year !== ''): ?><dt><?= e($d['works']['year']) ?></dt><dd><?= e($year) ?></dd><?php endif; ?>
        <?php if ($medium !== ''): ?><dt><?= e($d['works']['medium']) ?></dt><dd><?= e($medium) ?></dd><?php endif; ?>
        <dt><?= e($d['works']['plates']) ?></dt><dd class="tabular-nums"><?= num(count($images), $l) ?></dd>
      </dl>
      <div class="mt-6 flex flex-wrap gap-x-6 print:hidden">
        <button type="button" data-lb-open="0" class="action link-quiet"><?= e($d['project']['view']) ?></button>
        <a href="#index" class="action-quiet link-quiet"><?= e($d['project']['index']) ?> <span aria-hidden="true">↓</span></a>
      </div>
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
    <div <?= rv() ?> id="index" class="mb-10 scroll-mt-24">
      <h2 class="eyebrow mb-5"><?= e($d['home']['plates']) ?></h2>
      <?= index_strip($images, $base, $l) ?>
    </div>
    <nav class="mt-16 grid gap-8 sm:grid-cols-3 sm:items-end" aria-label="<?= e($d['project']['more']) ?>">
      <div>
        <?php if ($prev): ?>
          <a href="<?= e(href("/$l/works/" . $prev['slug'])) ?>" rel="prev" class="group block">
            <span class="eyebrow block"><?= e($d['project']['prev']) ?></span>
            <span class="<?= $fontTitle ?> mt-1 block text-lede text-ink"><span aria-hidden="true"><?= $back ?></span> <?= e(t($prev['title'], $l)) ?></span>
          </a>
        <?php endif; ?>
      </div>
      <a href="<?= e(href("/$l/works")) ?>" class="action-quiet link-quiet w-fit sm:justify-self-center"><?= e($d['project']['back']) ?></a>
      <div class="sm:text-end">
        <?php if ($next): ?>
          <a href="<?= e(href("/$l/works/" . $next['slug'])) ?>" rel="next" class="group block">
            <span class="eyebrow block"><?= e($d['project']['next']) ?></span>
            <span class="<?= $fontTitle ?> mt-1 block text-lede text-ink"><?= e(t($next['title'], $l)) ?> <span aria-hidden="true"><?= $arrow ?></span></span>
          </a>
        <?php else: ?>
          <a href="<?= e(href("/$l/about")) ?>" class="action link-quiet"><?= e($d['about']['title']) ?> <span aria-hidden="true"><?= $arrow ?></span></a>
        <?php endif; ?>
      </div>
    </nav>
  </footer>
</article>
