<?php
/** @var string $l @var array $d */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$pr = $d['practice'];
$block = static function (string $title, string $html): string {
    return '<section class="section-split mt-16"><h2 class="eyebrow lg:col-span-4">' . e($title) . '</h2><div class="max-w-reading lg:col-span-7 lg:col-start-6">' . $html . '</div></section>';
};
$paras = static fn(array $list) => '<div class="prose-quiet">' . implode('', array_map(static fn($p) => '<p>' . e($p) . '</p>', $list)) . '</div>';
?>
<div class="page-wide pt-8">
  <h1 class="<?= $fontTitle ?> text-display-md font-light text-ink"><?= e($pr['title']) ?></h1>

  <?php if ($st = tl($s['statement'] ?? null, $l)) { echo $block($d['statement'], $paras($st)); } ?>

  <?php if ($th = tl($s['themes'] ?? null, $l)) {
      echo $block($pr['interests'], '<ul>' . implode('', array_map(static fn($t) => '<li class="border-b border-line py-3 ' . $fontTitle . ' text-lede text-ink first:pt-0">' . e($t) . '</li>', $th)) . '</ul>');
  } ?>

  <?php if ($rs = tl($s['research'] ?? null, $l)) { echo $block($pr['research'], $paras($rs)); } ?>

  <?php if (notes()):
      $h = '<ul>';
      foreach (notes() as $n) {
          $h .= '<li class="border-b border-line"><a href="' . e(href("/$l/journal/" . $n['slug'])) . '" class="group block py-4 first:pt-0"><span class="' . $fontTitle . ' text-lede text-ink">' . e(t($n['title'], $l)) . '</span>'
              . (t($n['pull'] ?? null, $l) !== '' ? '<span class="caption mt-1 block">' . e(t($n['pull'], $l)) . '</span>' : '') . '</a></li>';
      }
      echo $block($pr['notes'], $h . '</ul>');
  endif; ?>
</div>
