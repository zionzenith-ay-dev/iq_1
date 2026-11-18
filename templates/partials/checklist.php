<?php /** Tick list. Vars: $items = [string, …], $variant? */ declare(strict_types=1); ?>
<ul class="checklist<?= isset($variant) ? ' checklist--' . e($variant) : '' ?>">
  <?php foreach ($items as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
</ul>
