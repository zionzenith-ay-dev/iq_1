<?php /** Feature grid. Vars: $items = [['title','text'], …] */ declare(strict_types=1); ?>
<ul class="grid grid--3 feature-grid">
  <?php foreach ($items as $item): ?>
    <li class="card card--feature"><h3 class="card__title"><?= e($item['title']) ?></h3><?php if (($item['text'] ?? '') !== ''): ?><p><?= e($item['text']) ?></p><?php endif; ?></li>
  <?php endforeach; ?>
</ul>
