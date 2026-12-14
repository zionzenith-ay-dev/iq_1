<?php
/**
 * Currency menu: shows prices marked with data-money in another currency (approximate; payment is always in naira).
 * Hidden until public/assets/js/currency.js runs, so without JavaScript the page simply shows naira.
 * Rates: config/currency.php. Vars: none.
 */
declare(strict_types=1);
$cur = display_currencies();
$rates = array_map(fn ($c) => [(float) $c[1], (string) $c[2]], $cur);
?>
<div class="currency-picker" data-currency hidden>
  <label class="currency-picker__label" for="currency-select"><?= icon('globe') ?> <?= e(t('marketing.pricing.currency.label')) ?></label>
  <select class="currency-picker__select" id="currency-select" data-currency-select data-rates="<?= e((string) json_encode($rates)) ?>">
    <?php foreach ($cur as $code => [$label]): ?><option value="<?= e($code) ?>"><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <p class="currency-picker__note" data-currency-note hidden><?= icon('info') ?> <?= e(t('marketing.pricing.currency.note', ['date' => format_date((string) config('currency.rates_date'))])) ?></p>
</div>
