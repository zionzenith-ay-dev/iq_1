<?php
/**
 * Tabs as links (each tab is its own URL, so it works without JavaScript, can be bookmarked and keeps the back
 * button). Vars: $items (list of [label, url] or [label, url, count]), $current (url of the active tab), $label (nav
 * label). The active tab has aria-current="page". Step 0.5
 */
declare(strict_types=1);
?>
<nav class="tabs-nav" aria-label="<?= e($label) ?>">
  <?php foreach ($items as $it): $active = $it[1] === $current; ?>
    <a href="<?= e($it[1]) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= e($it[0]) ?><?php if (isset($it[2])): ?> <span class="tabs-nav__count"><?= e($it[2]) ?></span><?php endif; ?></a>
  <?php endforeach; ?>
</nav>
