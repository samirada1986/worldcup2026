<?php
/** @var string $l @var array $d */
$s = site_data();
// The home page is one gallery: the featured project (chosen in the admin), one work at a time.
$all = projects();
$lead = $all[0] ?? null;
foreach ($all as $x) {
    if (!empty($x['featured'])) {
        $lead = $x;
        break;
    }
}
?>
<h1 class="sr-only"><?= e(t($s['name'] ?? null, $l)) ?> — <?= e(t($s['role'] ?? null, $l)) ?></h1>
<?php if ($lead): ?>
  <?php $works = artworks($lead); $year = t($lead['year'] ?? null, $l); $medium = t($lead['medium'] ?? null, $l); ?>
  <script type="application/json" data-lb-items><?= lightbox_json($works, $l) ?></script>
  <div class="page-wide home-gallery">
    <?= gallery($works, $l) ?>
    <p class="home-project">
      <a href="<?= e(href("/$l/works/" . $lead['slug'])) ?>" class="action link-quiet"><?= e(t($lead['title'], $l)) ?> <span aria-hidden="true"><?= $l === 'fa' ? '←' : '→' ?></span></a>
      <span class="caption"><?= e(implode(' · ', array_filter([$year, $medium]))) ?></span>
      <a href="#artist" class="action-quiet link-quiet"><?= e($d['home']['more']) ?> <span aria-hidden="true">↓</span></a>
    </p>
  </div>
<?php endif; ?>

<?php
// A short introduction under the work, so a visitor on a phone can learn who the artist is without leaving the page.
$intro = tl($s['bio_short'] ?? null, $l) ?: array_slice(tl($s['biography'] ?? null, $l), 0, 1);
$ig = instagram_handle();
?>
<section id="artist" class="page-wide scroll-mt-6 pb-16" aria-labelledby="artist-title">
  <div class="section-split border-t border-line pt-10">
    <div class="lg:col-span-4">
      <h2 id="artist-title" class="<?= $l === 'fa' ? 'font-fa' : 'font-serif' ?> text-lede text-ink"><?= e(t($s['name'] ?? null, $l)) ?></h2>
      <p class="caption mt-1"><?= e(t($s['role'] ?? null, $l)) ?> · <?= e(t($s['location'] ?? null, $l)) ?></p>
    </div>
    <div class="max-w-reading lg:col-span-7 lg:col-start-6">
      <div class="prose-quiet"><?php foreach ($intro as $para): ?><p><?= e($para) ?></p><?php endforeach; ?></div>
      <p class="mt-4 flex flex-wrap gap-x-8">
        <a href="<?= e(href("/$l/about")) ?>" class="action link-quiet"><?= e($d['home']['more']) ?></a>
        <a href="<?= e(href("/$l/cv")) ?>" class="action-quiet link-quiet"><?= e($d['cv']['title']) ?></a>
        <?php if (!empty($s['email'])): ?><a href="mailto:<?= e($s['email']) ?>" class="action-quiet link-quiet"><?= e($d['contact']['email']) ?></a><?php endif; ?>
        <?php if ($ig !== ''): ?><a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer" class="action-quiet link-quiet"><?= e($d['contact']['instagram']) ?></a><?php endif; ?>
      </p>
    </div>
  </div>
</section>
