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
  <script type="application/json" data-lb-items><?= lightbox_json($lead['images'], $l) ?></script>
  <div class="page-wide"><?= gallery($lead['images'], $l) ?></div>
<?php endif; ?>
