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
    </p>
  </div>
<?php endif; ?>
