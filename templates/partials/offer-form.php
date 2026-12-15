<?php
/**
 * Order form inside a pricing pop-up (/pricing #add-ons, PL-069): pick an EdNet course or a Resource Hub item, pick
 * 3, 6 or 12 months, see the price, then go to checkout (GET /checkout?type=course|resource&slug=…&months=…). The
 * price follows the choice (pricing.js reads each option's data-prices) and the currency menu; without JavaScript the
 * price list on each option still shows the 3-month price and checkout shows the exact total.
 * Vars: $kind ('course' or 'resource'), $items (slug => [title, prices => [3, 6, 12 => kobo], hours? | min_age?, max_age?]),
 * $k (lang prefix of this offer), $ad (lang prefix of the add-ons block).
 */
declare(strict_types=1);
$first = $items !== [] ? reset($items) : null;
$fid = 'offer-' . $kind;
?>
<?php if ($first === null): ?>
  <p class="muted"><?= e(t("$k.none")) ?></p>
  <p><a class="btn btn--secondary" href="<?= e(t("$k.more_href")) ?>"><?= e(t("$k.more")) ?></a></p>
<?php else: ?>
<form class="offer-form" method="get" action="/checkout" data-offer>
  <input type="hidden" name="type" value="<?= e($kind) ?>">
  <div class="field">
    <label class="field__label" for="<?= e($fid) ?>-slug"><?= e(t($kind === 'course' ? "$k.course" : "$k.item")) ?></label>
    <select class="offer-form__select" id="<?= e($fid) ?>-slug" name="slug" data-offer-item>
      <?php foreach ($items as $slug => $it): ?>
        <option value="<?= e($slug) ?>" data-prices="<?= e((string) json_encode($it['prices'])) ?>"><?= e($it['title']) ?><?php
          if (!empty($it['hours'])): ?> · <?= e(t("$k.hours", ['n' => $it['hours']])) ?><?php endif;
          if (isset($it['min_age'], $it['max_age']) && $it['min_age'] !== null): ?> · <?= e(t("$k.ages", ['min' => $it['min_age'], 'max' => $it['max_age']])) ?><?php endif; ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <fieldset class="offer-form__terms"><legend class="field__label"><?= e(t("$k.term")) ?></legend>
    <?php foreach ([3, 6, 12] as $m): if (!isset($first['prices'][$m])) { continue; } ?>
      <label class="offer-form__term"><input type="radio" name="months" value="<?= $m ?>"<?= $m === 3 ? ' checked' : '' ?> data-offer-term><span><?= e(t("billing.terms.$m")) ?></span></label>
    <?php endforeach; ?>
  </fieldset>
  <p class="offer-form__price"><span><?= e(t("$ad.price_now")) ?></span><strong data-offer-price><?= money_html((int) $first['prices'][3]) ?></strong></p>
  <button class="btn btn--primary btn--block" type="submit"><?= icon('lock') ?> <?= e(t("$k.pay")) ?></button>
  <p class="field__hint"><?= e(t("$ad.note")) ?></p>
</form>
<?php endif; ?>
