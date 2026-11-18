<?php /** FAQ using <details> (no JavaScript). Vars: $items = [['q','a'], …] */ declare(strict_types=1); ?>
<div class="faq">
  <?php foreach ($items as $item): ?>
    <details class="faq__item"><summary><?= e($item['q']) ?></summary><p><?= e($item['a']) ?></p></details>
  <?php endforeach; ?>
</div>
