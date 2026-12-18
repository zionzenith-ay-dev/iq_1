<?php
/**
 * "Add to cart" box for a product's own page (PL-070): a TechKids course or a Resource Hub item (one-off price, PL-074),
 * an EdNet course (3, 6 or 12 months, with the saving shown) or an Ed-specialist programme (hours a month × months). The price
 * follows the choice (forms.js, form[data-offer]) and the currency menu; without JavaScript each option shows its own
 * price. Posts to /handlers/cart and comes back to $return with a message; "In your cart" shows when it is already there.
 * Children never see it: a child's session gets a short "ask a parent" note instead.
 * Vars: $kind (techkids|ednet|resource|specialist), $ref (slug or offer id), $title, $return,
 *       $amount (techkids and resource), $prices ([months => kobo], ednet), $rate (kobo an hour, specialist), $compact? (no heading).
 */
declare(strict_types=1);
$b = 'marketing.cart.buy';
if (!cart_can_shop()) { ?>
  <p class="buy-box buy-box--note muted"><?= icon('info') ?> <?= e(t("$b.child")) ?></p>
<?php return; }
$cart = cart();
$inCart = $kind === 'techkids' ? in_array($ref, $cart['courses'], true) : array_filter($cart['items'], fn ($i) => $i['kind'] === $kind && $i['ref'] === $ref) !== [];
$current = $kind === 'techkids' ? null : (array_values(array_filter($cart['items'], fn ($i) => $i['kind'] === $kind && $i['ref'] === $ref))[0] ?? null);
$fid = 'buy-' . $kind . '-' . substr(preg_replace('/[^a-z0-9]/', '', strtolower($ref)), 0, 24);
if ($kind === 'specialist') {
    $hoursList = (array) config('payments.mentoring_hours');
    $monthsList = (array) config('payments.mentoring_months');
    $hSel = (int) ($current['hours'] ?? ($hoursList[1] ?? $hoursList[0]));
    $mSel = (int) ($current['months'] ?? $monthsList[0]);
    $first = (int) $rate * $hSel * $mSel;
} elseif ($kind === 'techkids' || $kind === 'resource') {
    $first = (int) $amount;
} else {
    $mSel = (int) ($current['months'] ?? 3);   // ednet
    $first = (int) ($prices[$mSel] ?? reset($prices));
}
?>
<form class="buy-box<?= !empty($compact) ? ' buy-box--compact' : '' ?><?= $inCart ? ' buy-box--in-cart' : '' ?>" id="<?= e($fid) ?>" method="post" action="/handlers/cart" data-offer
  <?= $kind === 'specialist' ? 'data-rate="' . (int) $rate . '"' : '' ?><?= $kind === 'ednet' ? ' data-prices="' . e((string) json_encode($prices)) . '"' : '' ?>>
  <?= csrf_field() ?>
  <input type="hidden" name="return" value="<?= e($return) ?>">
  <?php if ($kind === 'techkids'): ?>
    <input type="hidden" name="action" value="add"><input type="hidden" name="course" value="<?= e($ref) ?>">
  <?php else: ?>
    <input type="hidden" name="action" value="add_item"><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="ref" value="<?= e($ref) ?>">
    <?php if ($kind === 'resource'): ?><input type="hidden" name="months" value="0"><?php endif; ?>
  <?php endif; ?>
  <?php if (empty($compact)): ?><p class="buy-box__eyebrow"><?= icon('cart') ?> <?= e(t("$b.eyebrow")) ?> · <?= e($title) ?></p><?php endif; ?>
  <p class="buy-box__price"><span class="visually-hidden"><?= e(t("$b.price")) ?>: </span><strong data-offer-price><?= money_html($first) ?></strong>
    <?php if ($kind === 'techkids' || $kind === 'resource'): ?><small><?= e(t("$b.once")) ?></small><?php elseif ($kind === 'specialist'): ?><small><?= t_money("$b.per_hour", ['rate' => (int) $rate]) ?></small><?php endif; ?></p>

  <?php if ($kind === 'ednet'): ?>
  <fieldset class="buy-box__choices"><legend><?= e(t("$b.term")) ?></legend>
    <?php foreach ($prices as $m => $kobo): $save = $m > 3 && isset($prices[3]) ? (int) round(100 - $kobo * 100 / ($prices[3] * $m / 3)) : 0; ?>
      <label class="buy-box__choice"><input type="radio" name="months" value="<?= (int) $m ?>"<?= (int) $m === $mSel ? ' checked' : '' ?> data-offer-term>
        <span><strong><?= e(t("billing.term_short.$m")) ?></strong><small><?= money_html((int) $kobo) ?></small><?php if ($save > 0): ?><em class="buy-box__save"><?= e(t("$b.save", ['pct' => $save])) ?></em><?php endif; ?></span></label>
    <?php endforeach; ?>
  </fieldset>
  <?php elseif ($kind === 'specialist'): ?>
  <fieldset class="buy-box__choices"><legend><?= e(t("$b.hours")) ?></legend>
    <?php foreach ($hoursList as $h): ?>
      <label class="buy-box__choice buy-box__choice--sm"><input type="radio" name="hours" value="<?= (int) $h ?>"<?= (int) $h === $hSel ? ' checked' : '' ?> data-offer-hours><span><strong><?= (int) $h ?></strong></span></label>
    <?php endforeach; ?>
  </fieldset>
  <fieldset class="buy-box__choices"><legend><?= e(t("$b.months")) ?></legend>
    <?php foreach ($monthsList as $m): ?>
      <label class="buy-box__choice buy-box__choice--sm"><input type="radio" name="months" value="<?= (int) $m ?>"<?= (int) $m === $mSel ? ' checked' : '' ?> data-offer-term><span><strong><?= e((int) $m === 1 ? t("$b.months_one") : t("$b.months_opt", ['n' => $m])) ?></strong></span></label>
    <?php endforeach; ?>
  </fieldset>
  <?php endif; ?>

  <?php if ($inCart && in_array($kind, ['techkids', 'resource'], true)): ?>
    <p class="buy-box__state"><?= icon('check') ?> <?= e(t("$b.in_cart")) ?></p>
    <a class="btn btn--primary btn--block" href="/cart"><?= icon('cart') ?> <?= e(t("$b.view")) ?></a>
  <?php else: ?>
    <?php if ($inCart): ?><p class="buy-box__state"><?= icon('check') ?> <?= e(t("$b.in_cart")) ?> · <a href="/cart"><?= e(t("$b.view")) ?></a></p><?php endif; ?>
    <button class="btn btn--primary btn--block" type="submit"><?= icon('cart') ?> <?= e(t($inCart ? "$b.update" : "$b.add")) ?><span class="visually-hidden"> — <?= e($title) ?></span></button>
  <?php endif; ?>
  <p class="buy-box__trust"><?= icon('lock') ?> <?= e(t("$b.trust")) ?></p>
</form>
