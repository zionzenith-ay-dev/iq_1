<?php /** Section heading. Vars: $title, $intro?, $id? */ declare(strict_types=1); ?>
<header class="section-head">
  <h2<?= isset($id) ? ' id="' . e($id) . '"' : '' ?>><?= e($title) ?></h2>
  <?php if (!empty($intro)): ?><p class="lead"><?= e($intro) ?></p><?php endif; ?>
</header>
