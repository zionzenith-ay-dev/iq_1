<?php
/**
 * Currency menu: shows prices marked with data-money in another currency (approximate; payment is always in naira).
 * Hidden until public/assets/js/currency.js runs, so without JavaScript the page simply shows naira.
 * Rates: config/currency.php (also on <body data-currency-rates>, so prices follow the choice on every page).
 * Vars: $id? (default "currency-select"; the footer menu uses its own id), $compact? (footer: no note),
 * $bare? (top of /pricing, PL-069: only the menu; its label is for screen readers and there is no note).
 */
declare(strict_types=1);
$cur = display_currencies();
$id ??= 'currency-select';
?>
<div class="currency-picker<?= !empty($compact) ? ' currency-picker--compact' : '' ?><?= !empty($bare) ? ' currency-picker--bare' : '' ?>" data-currency hidden>
  <label class="<?= !empty($bare) ? 'visually-hidden' : 'currency-picker__label' ?>" for="<?= e($id) ?>"><?= icon('globe') ?> <?= e(t('marketing.pricing.currency.label')) ?></label>
  <select class="currency-picker__select" id="<?= e($id) ?>" data-currency-select>
    <?php foreach ($cur as $code => [$label]): ?><option value="<?= e($code) ?>"><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <?php if (empty($compact) && empty($bare)): ?><p class="currency-picker__note" data-currency-note hidden><?= icon('info') ?> <?= e(t('marketing.pricing.currency.note', ['date' => format_date((string) config('currency.rates_date'))])) ?></p><?php endif; ?>
</div>
