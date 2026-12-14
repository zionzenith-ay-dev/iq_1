<?php /** Feature grid. Vars: $items = [['title','text'], …]; six items sit in two even rows of three on wide screens. */ declare(strict_types=1); ?>
<ul class="grid grid--3 feature-grid<?= count($items) === 6 ? ' feature-grid--six' : '' ?>">
  <?php foreach ($items as $item): ?>
    <li class="card card--feature"><h3 class="card__title"><?= e($item['title']) ?></h3><?php if (($item['text'] ?? '') !== ''): ?><p><?= e($item['text']) ?></p><?php endif; ?></li>
  <?php endforeach; ?>
</ul>
