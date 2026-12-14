<?php
/**
 * EdNet section tabs: Main EdTech (/ednet), Parents, Schools and Teachers — a row of link tabs at the top of each of
 * the four EdNet pages (replaces the old EdNet drop-down in the header). The current page is marked aria-current.
 */
declare(strict_types=1);
$here = current_path();
$tabs = ['/ednet' => ['common.nav.ednet_main', 'layers'], '/parents' => ['common.nav.parents', 'heart'], '/schools' => ['common.nav.schools', 'building'], '/teachers' => ['common.nav.teachers', 'briefcase']];
?>
<nav class="ednet-tabs" aria-label="<?= e(t('common.nav.ednet_tabs')) ?>"><div class="container">
  <ul class="ednet-tabs__list">
    <?php foreach ($tabs as $href => [$label, $ico]): ?>
      <li><a class="ednet-tabs__tab" href="<?= e($href) ?>"<?= $here === $href ? ' aria-current="page"' : '' ?>><?= icon($ico) ?><span><?= e(t($label)) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
</div></nav>
