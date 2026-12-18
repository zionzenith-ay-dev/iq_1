<?php
/**
 * Breadcrumbs. Vars: $items = [[label, url], …, [label]] — the last item is the current page (no link).
 * Rendered as an ordered list in a labelled nav, with aria-current on the last item. Step 0.5
 */
declare(strict_types=1);
$items = array_values($items ?? []);
if ($items === []) {
    return;
}
$last = count($items) - 1;
?>
<nav class="breadcrumbs" aria-label="<?= e(t('common.breadcrumbs')) ?>">
  <ol>
    <?php foreach ($items as $i => $item): ?>
      <li><?php if ($i < $last && isset($item[1])): ?><a href="<?= e($item[1]) ?>"><?= e($item[0]) ?></a><?php else: ?><span aria-current="page"><?= e($item[0]) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
  </ol>
</nav>
