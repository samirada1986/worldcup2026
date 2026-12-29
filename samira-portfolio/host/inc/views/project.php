<?php
/** @var string $l @var array $d @var array $p */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$arrow = $l === 'fa' ? '←' : '→';
$back = $l === 'fa' ? '→' : '←';
$images = artworks($p);
$views = installation_views($p);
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
$chaptered = ($p['layout'] ?? '') === 'archive' && array_filter($images, static fn($im) => !empty($im['text']));
$ld = ['@context' => 'https://schema.org', '@type' => 'ImageGallery', 'name' => t($p['title'], $l), 'description' => $intro[0] ?? '',
       'author' => ['@type' => 'Person', 'name' => t($s['name'] ?? null, $l)], 'image' => array_map(static fn($im) => [
           '@type' => 'ImageObject', 'contentUrl' => $url . '/' . $im['src'], 'description' => t($im['alt'] ?? null, $l),
           'width' => (int)$im['w'], 'height' => (int)$im['h']], array_values(stills($images)))];
?>
<article class="page-wide">
  <script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
  <script type="application/json" data-lb-items><?= lightbox_json($images, $l) ?></script>

  <header class="pt-6 print:pt-0">
    <h1 class="<?= $fontTitle ?> text-display-md font-light text-ink"><?= e(t($p['title'], $l)) ?></h1>
    <p class="mt-1 flex flex-wrap items-center gap-x-6">
      <span class="caption"><?= e(implode(' · ', array_filter([($p['status'] ?? '') === 'ongoing' ? (preg_match('/ongoing|تاکنون|ادامه/iu', $year) ? '' : $d['works']['ongoing']) : t($p['kicker'] ?? null, $l), $year, $medium]))) ?></span>
      <?php if (tl($p['statement'] ?? null, $l)): ?><a href="#statement" data-open="statement" class="action link-quiet"><?= e($d['files']['read']) ?></a><?php endif; ?>
    </p>
  </header>

  <?= $chaptered ? chapters($images, $intro, $l) : gallery($images, $l, $next ? [t($next['title'], $l), href("/$l/works/" . $next['slug'])] : null) ?>

  <?php if ($intro && !$chaptered): ?>
  <section <?= rv() ?> class="mt-20 grid gap-6 border-t border-line pt-10 lg:grid-cols-12 lg:gap-12">
    <h2 class="eyebrow lg:col-span-4"><?= e($d['project']['about']) ?></h2>
    <div class="prose-quiet max-w-reading lg:col-span-7 lg:col-start-6"><?php foreach ($intro as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
  </section>
  <?php endif; ?>

  <?php $st = tl($p['statement'] ?? null, $l); if ($st): ?>
  <details id="statement" class="mt-12 scroll-mt-8 border-t border-line pt-4">
    <summary class="action cursor-pointer"><?= e($d['statement']) ?></summary>
    <div class="prose-quiet max-w-reading py-6 lg:ms-[41.6%]"><?php foreach ($st as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
  </details>
  <?php endif; ?>

  <?php if ($views): ?>
  <section class="mt-20 border-t border-line pt-10">
    <h2 class="eyebrow mb-8"><?= e($d['files']['installation']) ?></h2>
    <ul class="grid gap-8 sm:grid-cols-2">
      <?php foreach ($views as $im): $cap = t($im['caption'] ?? null, $l); ?>
        <li><figure style="max-width:<?= (int)$im['w'] ?>px"><?= img($im, t($im['alt'] ?? null, $l), '(max-width:640px) 100vw, 46vw') ?><?php if ($cap !== ''): ?><figcaption class="caption mt-3"><?= e($cap) ?></figcaption><?php endif; ?></figure></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <?php endif; ?>

  <?php $tech = tl($p['technical'] ?? null, $l); $pdf = pdf_url($p['pdf'] ?? null); if ($tech || $pdf): ?>
  <section class="mt-20 grid gap-6 border-t border-line pt-10 lg:grid-cols-12 lg:gap-12">
    <h2 class="eyebrow lg:col-span-4"><?= e($d['files']['technical']) ?></h2>
    <div class="max-w-reading lg:col-span-7 lg:col-start-6">
      <?php if ($tech): ?><div class="prose-quiet"><?php foreach ($tech as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div><?php endif; ?>
      <?php if ($pdf): ?><a href="<?= e($pdf) ?>" download class="action link-quiet mt-3"><?= e($d['files']['project']) ?> <span aria-hidden="true">↓</span></a><?php endif; ?>
    </div>
  </section>
  <?php endif; ?>

  <footer class="mt-24 border-t border-line pt-10">
    <nav class="grid gap-8 sm:grid-cols-3 sm:items-end" aria-label="<?= e($d['project']['more']) ?>">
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
