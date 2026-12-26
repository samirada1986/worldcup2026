<?php
/** @var string $l @var array $d @var ?string $status */
$s = site_data();
$fontTitle = $l === 'fa' ? 'font-fa' : 'font-serif';
$c = $d['contact'];
$ig = instagram_handle();
$field = 'w-full border-b border-line bg-transparent py-3 font-sans text-body text-ink placeholder:text-stone-light focus:border-ink focus:outline-none transition-colors';
?>
<div class="mx-auto max-w-wide px-6 pt-16 sm:px-10 sm:pt-24">
  <div <?= rv() ?> class="max-w-3xl">
    <p class="eyebrow"><?= e($c['title']) ?></p>
    <h1 class="<?= $fontTitle ?> mt-4 text-display-md font-light text-ink"><?= e($c['title']) ?></h1>
    <?php if (t($s['contact_intro'] ?? null, $l) !== ''): ?>
      <p class="prose-quiet mt-6 max-w-reading"><span class="font-serif text-stone"><?= e(t($s['contact_intro'], $l)) ?></span></p>
    <?php endif; ?>
  </div>

  <div class="mt-16 grid gap-14 border-t border-line pt-14 lg:grid-cols-[1fr_1.2fr] lg:gap-24">
    <div <?= rv() ?>>
      <dl class="flex flex-col gap-8">
        <?php if (!empty($s['email'])): ?>
        <div><dt class="eyebrow mb-2"><?= e($c['email']) ?></dt>
          <dd><a href="mailto:<?= e($s['email']) ?>" class="<?= $fontTitle ?> -my-3 inline-block break-all py-3 text-lede text-ink link-quiet"><?= e($s['email']) ?></a></dd></div>
        <?php endif; ?>
        <?php if ($ig !== ''): ?>
        <div><dt class="eyebrow mb-2"><?= e($c['instagram']) ?></dt>
          <dd><a href="<?= e(instagram_url()) ?>" target="_blank" rel="noopener noreferrer" dir="ltr" class="<?= $fontTitle ?> -my-3 inline-block py-3 text-lede text-ink link-quiet">@<?= e($ig) ?></a></dd></div>
        <?php endif; ?>
        <div><dt class="eyebrow mb-2"><?= e($c['location']) ?></dt><dd class="<?= $fontTitle ?> text-lede text-ink"><?= e(t($s['location'] ?? null, $l)) ?></dd></div>
      </dl>
      <div class="mt-10 border-t border-line pt-5">
        <h2 class="eyebrow mb-2"><?= e($d['files']['downloads']) ?></h2>
        <?= downloads($l) ?>
      </div>
    </div>

    <details id="form" class="scroll-mt-28"<?= $status ? ' open' : '' ?>>
      <summary class="action cursor-pointer"><?= e($d['files']['form']) ?></summary>
      <div class="pt-6">
      <?php if ($status === 'ok'): ?>
        <p role="status" class="<?= $fontTitle ?> text-lede text-ink"><?= e($c['sent']) ?></p>
      <?php else: ?>
        <?php if ($status): ?><p role="alert" class="mb-8 border-s-2 border-clay ps-4 font-sans text-ui text-ink"><?= e($c[$status]) ?></p><?php endif; ?>
        <form method="post" action="<?= e(href("/$l/contact")) ?>" class="flex flex-col gap-7">
          <label class="block"><span class="eyebrow mb-2 block"><?= e($c['name']) ?></span>
            <input type="text" name="name" maxlength="120" class="<?= $field ?>" autocomplete="name" required></label>
          <label class="block"><span class="eyebrow mb-2 block"><?= e($c['from']) ?></span>
            <input type="email" name="email" maxlength="200" class="<?= $field ?>" autocomplete="email" dir="ltr"></label>
          <label class="block"><span class="eyebrow mb-2 block"><?= e($c['topic']) ?></span>
            <select name="topic" class="<?= $field ?> appearance-none rounded-none">
              <?php foreach ($c['topics'] as $k => $label): ?><option value="<?= $k ?>"<?= $k === 'other' ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
            </select></label>
          <label class="block"><span class="eyebrow mb-2 block"><?= e($c['message']) ?></span>
            <textarea name="message" rows="4" maxlength="5000" class="<?= $field ?> resize-none" required></textarea></label>
          <label class="absolute -start-[9999px] h-px w-px overflow-hidden" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
          <div class="flex flex-col gap-3 pt-2">
            <button type="submit" class="group inline-flex w-fit items-center gap-3 border border-ink px-7 py-3 font-sans text-ui text-ink transition-colors duration-500 hover:bg-ink hover:text-paper">
              <?= e($c['send']) ?> <span class="transition-transform duration-500 group-hover:translate-x-1 rtl:rotate-180 rtl:group-hover:-translate-x-1">→</span>
            </button>
            <p class="caption max-w-sm text-stone-light"><?= e($c['note']) ?></p>
          </div>
        </form>
      <?php endif; ?>
      </div>
    </details>
  </div>
</div>
