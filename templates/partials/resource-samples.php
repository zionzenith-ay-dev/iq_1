<?php
/**
 * Resource Hub sample resources: eBooks, eWorkbooks, ed-tools and software, each from IQSkool or a partner (affiliate).
 * Copy: marketing.resources.samples. Labelled as samples (pre-launch). Partner cards show no shop link: those links
 * are only ever shown to signed-in adults on item pages, so children never see them.
 * An IQSkool card whose `slug` is a published, priced rs_items row (rh_paid_items()) shows its one-off price, a link to
 * the item and an Add to cart button (PL-074; never in a child's session). Without that row the card is description only.
 */
declare(strict_types=1);
$s = 'marketing.resources.samples';
$groups = (array) trans_raw("$s.groups");
$forSale = site_safe(fn () => rh_paid_items(), []);
$shop = cart_can_shop();
$inCart = array_column(array_filter(cart()['items'] ?? [], fn ($i) => $i['kind'] === 'resource'), 'ref', 'ref');
?>
<section class="section section--alt" id="samples" aria-labelledby="h-samples"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-samples"><?= e(t("$s.title")) ?></h2>
    <p class="lead"><?= e(t("$s.lead")) ?></p>
    <p class="sample-note"><?= icon('info') ?> <?= e(t("$s.note")) ?></p>
  </div>
  <nav class="faq-topics resource-jump" aria-label="<?= e(t("$s.jump")) ?>"><ul>
    <?php foreach ($groups as $g => $group): ?><li><a href="#res-<?= e($g) ?>"><?= icon($group['icon']) ?> <?= e($group['title']) ?></a></li><?php endforeach; ?>
  </ul></nav>
  <?php foreach ($groups as $g => $group): ?>
  <div class="res-group" id="res-<?= e($g) ?>">
    <h3 class="res-group__title"><span class="res-group__icon"><?= icon($group['icon']) ?></span> <?= e($group['title']) ?></h3>
    <ul class="res-grid">
      <?php foreach ($group['items'] as $item): $own = $item['source'] === 'own'; ?>
      <li class="res-card res-card--<?= e($g) ?>">
        <div class="res-card__cover" aria-hidden="true"><?= icon($group['icon']) ?></div>
        <div class="res-card__body">
          <span class="badge badge--<?= $own ? 'own' : 'affiliate' ?>"><?= e(t('marketing.resources.' . ($own ? 'own' : 'affiliate'))) ?></span>
          <h4 class="res-card__title"><?= e($item['title']) ?></h4>
          <p><?= e($item['text']) ?></p>
          <p class="res-card__meta"><?= e($item['meta']) ?></p>
          <?php if (!$own): ?><p class="res-card__partner"><?= icon('lock') ?> <?= e(t("$s.partner_note")) ?></p><?php endif; ?>
          <?php $buy = $own && isset($item['slug']) ? $forSale[$item['slug']] ?? null : null;
          if ($buy !== null): ?>
          <div class="res-card__buy">
            <p class="res-card__price"><strong><?= money_html((int) $buy['price']) ?></strong> <span class="muted"><?= e(t('marketing.cart.buy.once')) ?></span></p>
            <div class="res-card__actions">
              <a class="btn btn--ghost btn--sm" href="/resource-hub/item?slug=<?= e(rawurlencode($item['slug'])) ?>"><?= e(t("$s.details")) ?><span class="visually-hidden"> — <?= e($item['title']) ?></span></a>
              <?php if ($shop && isset($inCart[$item['slug']])): ?>
                <a class="btn btn--selected btn--sm" href="/cart"><?= icon('check') ?> <?= e(t('marketing.cart.buy.in_cart')) ?></a>
              <?php elseif ($shop): ?>
                <form method="post" action="/handlers/cart"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="add_item"><input type="hidden" name="kind" value="resource"><input type="hidden" name="ref" value="<?= e($item['slug']) ?>"><input type="hidden" name="months" value="0"><input type="hidden" name="return" value="/resource-hub#res-<?= e($g) ?>">
                  <button class="btn btn--primary btn--sm" type="submit"><?= icon('cart') ?> <?= e(t('marketing.cart.buy.add')) ?><span class="visually-hidden"> — <?= e($item['title']) ?></span></button>
                </form>
              <?php endif; ?>
            </div>
          </div>
          <?php endif; ?>
        </div>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <?php endforeach; ?>
  <p class="disclosure"><?= e(t('marketing.resources.disclosure')) ?></p>
  <p class="res-cta"><a class="btn btn--primary btn--lg" href="/contact?topic=waitlist"><?= e(t("$s.cta")) ?></a></p>
</div></section>
