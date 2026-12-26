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
    : $name . ' — ' . $role;
$desc = ($meta['description'] ?? '') ?: t($s['meta_description'] ?? null, $l);
$url = site_url();
$canon = $meta['canonical'] ?? null;
$canonRest = $canon !== null ? preg_replace('#^/(en|fa)#', '', $canon) : null;
$og = $meta['image'] ?? 'media/og/default.jpg';
$items = nav_items($l, $d);
$isActive = static fn(string $h) => $path === $h || str_starts_with($path, $h . '/');
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$ig = instagram_handle();
$year = date('Y');
$theme = in_array($_COOKIE['theme'] ?? '', ['light', 'dark'], true) ? $_COOKIE['theme'] : '';
$themeBtn = static fn(string $cls) => '<button type="button" hidden data-theme-toggle data-dark="' . e($d['theme']['dark']) . '" data-light="' . e($d['theme']['light']) . '" data-label="' . e($d['theme']['label']) . '" class="' . $cls . '"></button>';
?><!DOCTYPE html>
<html lang="<?= $l ?>" dir="<?= $l === 'fa' ? 'rtl' : 'ltr' ?>"<?= $theme ? ' data-theme="' . $theme . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<?php if ($desc !== ''): ?><meta name="description" content="<?= e(mb_strimwidth($desc, 0, 300, '…')) ?>">
<?php endif; ?>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex">
<?php endif; ?>
<?php if ($canon !== null): ?><link rel="canonical" href="<?= e($url . $canon) ?>">
<link rel="alternate" hreflang="en" href="<?= e($url . '/en' . $canonRest) ?>">
<link rel="alternate" hreflang="fa" href="<?= e($url . '/fa' . $canonRest) ?>">
<link rel="alternate" hreflang="x-default" href="<?= e($url . '/en' . $canonRest) ?>">
<?php endif; ?>
<meta property="og:title" content="<?= e($title) ?>">
<?php if ($desc !== ''): ?><meta property="og:description" content="<?= e(mb_strimwidth($desc, 0, 300, '…')) ?>">
<?php endif; ?>
<meta property="og:type" content="<?= e($meta['type'] ?? 'website') ?>">
<meta property="og:site_name" content="<?= e($name) ?>">
<meta property="og:locale" content="<?= $l === 'fa' ? 'fa_IR' : 'en_US' ?>">
<meta property="og:image" content="<?= e($url . '/' . ltrim($og, '/')) ?>">
<?php if ($canon !== null): ?><meta property="og:url" content="<?= e($url . $canon) ?>">
<?php endif; ?>
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="<?= e(asset('favicon.ico')) ?>" sizes="any">
<?php if ($l === 'fa'): ?>
<link rel="preload" href="<?= e(asset('assets/fonts/vazirmatn-arabic.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php else: ?>
<link rel="preload" href="<?= e(asset('assets/fonts/newsreader-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="<?= e(asset('assets/fonts/dm-sans-latin.woff2')) ?>" as="font" type="font/woff2" crossorigin>
<?php endif; ?>
<link rel="stylesheet" href="<?= e(asset('assets/site.css')) ?>?v=<?= e(ASSET_VERSION) ?>">
<script type="application/ld+json"><?= json_encode([
    '@context' => 'https://schema.org', '@type' => 'Person', 'name' => $name, 'alternateName' => t($s['name'] ?? null, $other),
    'jobTitle' => $role, 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Tehran', 'addressCountry' => 'IR'],
    'email' => 'mailto:' . ($s['email'] ?? ''), 'url' => $url, 'sameAs' => array_values(array_filter([instagram_url()])),
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<script defer src="<?= e(asset('assets/site.js')) ?>?v=<?= e(ASSET_VERSION) ?>"></script>
</head>
<body class="<?= $l === 'fa' ? 'font-fa' : 'font-sans' ?>">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:bg-ink focus:text-paper focus:px-4 focus:py-2 focus:text-ui"><?= e($d['skip']) ?></a>

<header data-header data-scrolled="false" data-open="false" class="group/h sticky top-0 z-50 bg-paper transition-colors duration-500">
  <div class="mx-auto flex max-w-wide items-center justify-between border-b border-transparent px-6 py-5 transition-[padding,border-color] duration-500 group-data-[scrolled=true]/h:border-line/70 group-data-[scrolled=true]/h:py-3.5 sm:px-10">
    <a href="<?= e(href("/$l")) ?>" class="group -my-3 flex flex-col py-3 leading-none">
      <span class="<?= $fontTitle ?> text-body tracking-tight text-ink"><?= e($name) ?></span>
      <span class="eyebrow mt-1 hidden sm:block"><?= e($role) ?></span>
    </a>

    <nav class="hidden items-center gap-7 md:flex" aria-label="<?= e($d['menu']) ?>">
      <?php foreach ($items as [$label, $h]): $on = $isActive($h); ?>
        <a href="<?= e(href($h)) ?>" class="-mx-2 -my-3 px-2 py-3 font-sans text-meta tracking-wide transition-colors duration-300 hover:text-ink <?= $on ? 'text-ink' : 'text-stone' ?>"<?= $on ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
      <span class="h-3 w-px bg-line" aria-hidden="true"></span>
      <a href="<?= e(href("/$other$rest")) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>" data-locale="<?= $other ?>" class="-mx-2 -my-3 px-2 py-3 font-sans text-meta tracking-wide text-stone transition-colors hover:text-ink"><?= $other === 'fa' ? 'فارسی' : 'EN' ?></a>
      <?= $themeBtn('-mx-2 -my-3 px-2 py-3 font-sans text-meta tracking-wide text-stone transition-colors hover:text-ink') ?>
    </nav>

    <button type="button" data-menu-toggle class="relative z-50 -me-2 flex h-11 w-11 items-center justify-center md:hidden" aria-expanded="false" aria-label="<?= e($d['menu']) ?>" data-label-open="<?= e($d['menu']) ?>" data-label-close="<?= e($d['close']) ?>">
      <span class="flex flex-col gap-[5px]">
        <span class="block h-px w-6 bg-ink transition-transform duration-300 group-data-[open=true]/h:translate-y-[6px] group-data-[open=true]/h:rotate-45"></span>
        <span class="block h-px w-6 bg-ink transition-opacity duration-300 group-data-[open=true]/h:opacity-0"></span>
        <span class="block h-px w-6 bg-ink transition-transform duration-300 group-data-[open=true]/h:-translate-y-[6px] group-data-[open=true]/h:-rotate-45"></span>
      </span>
    </button>
  </div>

  <div class="invisible fixed inset-0 z-40 bg-paper opacity-0 transition-[opacity,visibility] duration-500 group-data-[open=true]/h:visible group-data-[open=true]/h:opacity-100 md:hidden">
    <nav class="flex h-full flex-col justify-center gap-1 px-8" aria-label="<?= e($d['menu']) ?>">
      <?php foreach ($items as $i => [$label, $h]): ?>
        <a href="<?= e(href($h)) ?>" style="--i:<?= 120 + $i * 55 ?>ms" class="translate-y-3 font-serif text-display-md tracking-tight opacity-0 transition-all duration-500 group-data-[open=true]/h:translate-y-0 group-data-[open=true]/h:opacity-100 group-data-[open=true]/h:[transition-delay:var(--i)] <?= $isActive($h) ? 'text-ink' : 'text-stone' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="rule-clay mt-8"></div>
      <a href="<?= e(href("/$other$rest")) ?>" hreflang="<?= $other ?>" lang="<?= $other ?>" data-locale="<?= $other ?>" class="mt-6 w-fit py-2 font-sans text-ui uppercase tracking-[0.2em] text-stone"><?= $other === 'fa' ? 'فارسی' : 'EN' ?></a>
      <?= $themeBtn('mt-2 w-fit py-2 text-start font-sans text-ui uppercase tracking-[0.2em] text-stone') ?>
    </nav>
  </div>
</header>

<main id="main" class="page-in"><?= $body ?></main>

<footer class="mt-32 border-t border-line bg-paper">
  <div class="mx-auto max-w-wide px-6 py-16 sm:px-10">
    <div class="grid gap-12 md:grid-cols-[1.4fr_1fr_1fr]">
      <div>
        <a href="<?= e(href("/$l")) ?>" class="<?= $fontTitle ?> -my-3 inline-block py-3 text-lede tracking-tight text-ink"><?= e($name) ?></a>
        <?php if (t($s['footer_tagline'] ?? null, $l) !== ''): ?>
          <p class="prose-quiet mt-4 max-w-xs"><span class="font-serif text-stone"><?= e(t($s['footer_tagline'], $l)) ?></span></p>
        <?php endif; ?>
      </div>
      <nav class="flex flex-col" aria-label="<?= e($d['menu']) ?>">
        <?php foreach ($items as [$label, $h]): ?>
          <a href="<?= e(href($h)) ?>" class="-mx-3 w-fit px-3 py-3 font-sans text-ui text-stone transition-colors hover:text-ink"><?= e($label) ?></a>
        <?php endforeach; ?>
      </nav>
      <div class="flex flex-col">
        <?php if (!empty($s['email'])): ?><a href="mailto:<?= e($s['email']) ?>" class="-mx-3 w-fit px-3 py-3 font-sans text-ui text-stone transition-colors hover:text-ink"><?= e($s['email']) ?></a><?php endif; ?>
        <?php if ($ig !== ''): ?><a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer" class="-mx-3 w-fit px-3 py-3 font-sans text-ui text-stone transition-colors hover:text-ink" dir="ltr">@<?= e($ig) ?></a><?php endif; ?>
        <span class="font-sans text-ui text-stone-light"><?= e(t($s['location'] ?? null, $l)) ?></span>
      </div>
    </div>
    <div class="mt-14 flex flex-col gap-3 border-t border-line pt-6 sm:flex-row sm:items-center sm:justify-between">
      <p class="font-sans text-caption text-stone-light">© <?= num((int)$year, $l) ?> <?= e($name) ?>. <?= e(sprintf($d['footer']['rights'], $name)) ?></p>
      <p class="font-sans text-caption text-stone-light">Tehran · <?= e($year) ?></p>
    </div>
  </div>
</footer>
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
