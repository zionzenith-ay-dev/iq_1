<?php /** FAQ using <details> (no JavaScript). Vars: $items = [['q','a'], …], $openFirst? (first answer shown) */ declare(strict_types=1); ?>
<div class="faq">
  <?php foreach ($items as $i => $item): ?>
    <details class="faq__item"<?= !empty($openFirst) && $i === 0 ? ' open' : '' ?>><summary><?= e($item['q']) ?></summary><p><?= money_text($item['a']) ?></p></details>
  <?php endforeach; ?>
</div>
