<?php
/** @var string $l @var array $d @var string $body @var array $meta */
$s = site_data();
$name = t($s['name'] ?? null, $l);
$role = t($s['role'] ?? null, $l);
$other = $l === 'fa' ? 'en' : 'fa';
$path = request_path();
$rest = preg_replace('#^/(en|fa)(?=/|$)#', '', $path);
$title = isset($meta['title']) && $meta['title'] !== ''
    ? (!empty($meta['full_title']) ? $meta['title'] : $meta['title'] . ' — ' . $name)
    : $name . ' — ' . $role . (($loc = t($s['location'] ?? null, $l)) !== '' ? ', ' . $loc : '');
$desc = ($meta['description'] ?? '') ?: t($s['meta_description'] ?? null, $l);
$url = site_url();
$canon = $meta['canonical'] ?? null;
$canonRest = $canon !== null ? preg_replace('#^/(en|fa)#', '', $canon) : null;
// Shared links show the artwork itself: the page's own cover, else the featured one.
$ogAlt = $name . ' — ' . $role;
$og = $meta['image'] ?? null;
if ($og === null && ($f = featured_project()) && ($fc = cover($f))) {
    $og = $fc['src'];
    $ogAlt = t($fc['alt'] ?? null, $l) ?: $ogAlt;
}
$og ??= 'media/og/default.jpg';
$items = nav_items($l, $d);
$isActive = static function (string $h, array $also = []) use ($path): bool {
    foreach ([$h, ...$also] as $x) {
        if ($path === $x || str_starts_with($path, $x . '/')) {
            return true;
        }
    }
    return false;
};
$info = preg_match("#^/$l/(about|cv|contact)$#", $path);
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$ig = instagram_handle();
$year = date('Y');
$isHome = $path === "/$l";
?><!DOCTYPE html>
<html lang="<?= $l ?>" dir="<?= $l === 'fa' ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#fafafa">
<title><?= e($title) ?></title>
<?php if ($desc !== ''): ?><meta name="description" content="<?= e(mb_strimwidth($desc, 0, 160, '…')) ?>">
<?php endif; ?>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex">
<?php endif; ?>
<?php if ($canon !== null): ?><link rel="canonical" href="<?= e($url . $canon) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($title) ?>">
<?php if ($desc !== ''): ?><meta property="og:description" content="<?= e(mb_strimwidth($desc, 0, 160, '…')) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:locale" content="<?= $l === 'fa' ? 'fa_IR' : 'en_US' ?>">
<meta property="og:image" content="<?= e($url . '/' . ltrim($og, '/')) ?>">
<?php if ($canon !== null): ?><meta property="og:url" content="<?= e($url . $canon) ?>">
<?php endif; ?>
<meta property="og:image:alt" content="<?= e($ogAlt) ?>">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="any">
<?php if ($l === 'fa'): ?>
<link rel="preload" href="<?= e(asset('assets/fonts/vazirmatn-arabic.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php else: ?>
<link rel="preload" href="<?= e(asset('assets/fonts/signature-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(asset('assets/fonts/dm-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('assets/site.css')) ?>?v=<?= e(ASSET_VERSION) ?>">
<?php if ($accent = accent()): ?><link rel="stylesheet" href="<?= e(href('/accent.css')) ?>?v=<?= e(substr($accent, 1)) ?>">
<?php endif; ?>
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'Person', '@id' => $url . '/#artist',
    'image' => !empty($s['portrait']['src']) ? $url . '/' . $s['portrait']['src'] : $url . '/' . ltrim($og, '/'), 'name' => $name, 'alternateName' => t($s['name'] ?? null, $other),
    'jobTitle' => $role, 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Tehran', 'addressCountry' => 'IR'],
    'email' => 'mailto:' . ($s['email'] ?? ''), 'url' => $url, 'sameAs' => array_values(array_filter([instagram_url()])),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php if ($isHome): ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'WebSite', 'name' => $name, 'url' => $url . '/' . $l, 'inLanguage' => $l,
    'about' => ['@id' => $url . '/#artist']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php elseif ($canon !== null && str_contains($canon, '/works/')): ?>
<script type="application/ld+json"><?= json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
    ['@type' => 'ListItem', 'position' => 1, 'name' => $d['nav']['works'], 'item' => $url . "/$l/works"],
    ['@type' => 'ListItem', 'position' => 2, 'name' => $meta['title'] ?? '', 'item' => $url . $canon],
]], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<?php endif; ?>
<script src="<?= e(asset('assets/boot.js')) ?>?v=<?= e(ASSET_VERSION) ?>"></script>
<script defer src="<?= e(asset('assets/site.js')) ?>?v=<?= e(ASSET_VERSION) ?>"></script>
</head>
<body class="<?= $l === 'fa' ? 'font-fa' : 'font-sans' ?>">
<?php
// The light of the page comes from the work itself: a washed, blurred copy of the series on view.
$lit = featured_project();
foreach (projects() as $x) {
    if (str_ends_with($path, '/works/' . $x['slug'])) {
        $lit = $x;
    }
}
if ($lit && ($c = cover($lit))): ?>
<div class="ambient" aria-hidden="true"><img src="<?= e(asset($c['sm'] ?? $c['src'])) ?>" alt=""></div>
<?php endif; ?>
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-ink focus:text-paper focus:px-4 focus:py-2 focus:text-ui"><?= e($d['skip']) ?></a>

<header data-header data-scrolled="false" class="site-head">
  <div class="page-wide site-head-row">
    <a href="<?= e(href("/$l")) ?>" class="wordmark <?= $fontTitle ?>"><?= e($name) ?></a>
    <nav class="site-nav" aria-label="<?= e($d['menu']) ?>">
      <?php foreach ($items as [$label, $h, $also]): $on = $isActive($h, $also); ?>
        <a href="<?= e(href($h)) ?>"<?= $on ? ' aria-current="' . ($path === $h ? 'page' : 'true') . '"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
  <?php if ($info): ?>
    <nav class="page-wide sub-nav" aria-label="<?= e($d['nav']['info']) ?>">
      <?php foreach (['about' => $d['nav']['biography'], 'cv' => $d['nav']['cv'], 'contact' => $d['nav']['contact']] as $k => $label): ?>
        <a href="<?= e(href("/$l/$k")) ?>"<?= $path === "/$l/$k" ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
  <?php endif; ?>
</header>

<main id="main" class="page-in"><?= $body ?></main>

<?php if (!$isHome): ?>
<footer class="mt-24 border-t border-line bg-paper">
  <?php $tagline = t($s['footer_tagline'] ?? null, $l); if ($tagline !== ''): ?><p class="page-wide caption pt-6"><?= e($tagline) ?></p><?php endif; ?>
  <div class="page-wide flex flex-col gap-2 py-4 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex flex-wrap gap-x-8">
      <?php if (!empty($s['email'])): ?><a href="mailto:<?= e($s['email']) ?>" class="action-quiet link-quiet"><?= e($s['email']) ?></a><?php endif; ?>
      <?php if ($ig !== ''): ?><a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer" class="action-quiet link-quiet" dir="ltr">@<?= e($ig) ?></a><?php endif; ?>
    </div>
    <p class="font-sans text-caption text-stone-light">© <?= num((int)$year, $l) ?> <?= e($name) ?></p>
  </div>
</footer>
<?php endif; ?>
<?php $ann = $s['announcement'] ?? null; if (!empty($ann['enabled']) && t($ann['title'] ?? null, $l) !== ''):
  $annId = substr(md5(json_encode($ann)), 0, 8); $annLink = trim((string)($ann['link'] ?? '')); ?>
<aside data-announce="<?= e($annId) ?>" aria-label="<?= e(t($ann['label'] ?? null, $l) ?: t($ann['title'], $l)) ?>" class="fixed bottom-4 start-4 end-4 z-40 border border-ink bg-paper px-5 py-4 transition-opacity duration-500 print:hidden sm:end-auto sm:max-w-sm">
  <button type="button" data-announce-close class="absolute end-1 top-1 flex h-11 w-11 items-center justify-center text-stone transition-colors hover:text-ink" aria-label="<?= e($d['close']) ?>"><span aria-hidden="true">✕</span></button>
  <?php if (t($ann['label'] ?? null, $l) !== ''): ?><p class="eyebrow pe-8"><?= e(t($ann['label'], $l)) ?></p><?php endif; ?>
  <p class="<?= $fontTitle ?> mt-1.5 pe-8 text-lede leading-snug text-ink">
    <?php if ($annLink !== ''): ?><a href="<?= e($annLink) ?>" class="link-quiet"<?= preg_match('#^https?://#', $annLink) ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= e(t($ann['title'], $l)) ?> <span aria-hidden="true"><?= preg_match('#^https?://#', $annLink) ? '↗' : ($l === 'fa' ? '←' : '→') ?></span></a>
    <?php else: ?><?= e(t($ann['title'], $l)) ?><?php endif; ?>
  </p>
  <?php if (t($ann['detail'] ?? null, $l) !== ''): ?><p class="caption mt-1"><?= e(t($ann['detail'], $l)) ?></p><?php endif; ?>
</aside>
<?php endif; ?>
<div data-lb-labels hidden data-play="<?= e($d['video']['play']) ?>" data-pause="<?= e($d['video']['pause']) ?>" data-close="<?= e($d['lb']['close']) ?>" data-prev="<?= e($d['lb']['prev']) ?>" data-next="<?= e($d['lb']['next']) ?>"></div>
</body>
</html>
