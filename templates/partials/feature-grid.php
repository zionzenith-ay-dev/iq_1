<?php
/**
 * Feature grid. Vars: $items = [['title','text'], …]; six items sit in two even rows of three on wide screens.
 * An item with 'special' => true (MindGames' IQSkool Olympiad) is a wider flagship card: 'badge', 'icon', 'points'
 * (short list), 'href' and 'cta'.
 */
declare(strict_types=1); ?>
<?php $special = array_filter($items, fn ($i) => !empty($i['special'])) !== []; ?>
<ul class="grid grid--3 feature-grid<?= count($items) === 6 ? ' feature-grid--six' : '' ?><?= $special ? ' feature-grid--special' : '' ?>">
  <?php foreach ($items as $item): if (!empty($item['special'])): ?>
    <li class="card feature-special">
      <span class="feature-special__glow" aria-hidden="true"></span>
      <?php if (!empty($item['badge'])): ?><p class="feature-special__badge"><?= icon('star') ?><?= e($item['badge']) ?></p><?php endif; ?>
      <div class="feature-special__head">
        <?php if (!empty($item['icon'])): ?><span class="feature-special__icon" aria-hidden="true"><?= icon($item['icon']) ?></span><?php endif; ?>
        <h3 class="card__title"><?= e($item['title']) ?></h3>
      </div>
      <p><?= e($item['text']) ?></p>
      <?php if (!empty($item['points'])): ?><ul class="feature-special__points"><?php foreach ($item['points'] as $pt): ?><li><?= icon('check') ?><?= e($pt) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <?php if (!empty($item['href'])): ?><a class="btn btn--gold" href="<?= e($item['href']) ?>"><?= e($item['cta'] ?? $item['title']) ?> <span aria-hidden="true">→</span></a><?php endif; ?>
    </li>
  <?php else: ?>
    <li class="card card--feature"><h3 class="card__title"><?= e($item['title']) ?></h3><?php if (($item['text'] ?? '') !== ''): ?><p><?= e($item['text']) ?></p><?php endif; ?></li>
  <?php endif; endforeach; ?>
</ul>
