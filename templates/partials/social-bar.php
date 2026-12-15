<?php
/** Floating vertical social bar on public pages (config app.social), ending with the site search icon, the
 * currency button ($: a horizontal pop-out of currency chips, PL-069; hidden until currency.js runs) and the cart
 * (/cart, with a count badge while the cart holds something). Not shown in child sessions. */
declare(strict_types=1);
if (!empty($_SESSION['is_child'])) {
    return;
}
$names = ['facebook' => 'Facebook', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'];
$inCart = cart_count();
$cartLabel = $inCart > 0 ? t_count('common.nav.cart_count', (int) $inCart) : t('common.nav.cart');
$links = array_filter((array) config('app.social'), fn ($u) => is_string($u) && str_starts_with($u, 'https://'));
?>
<nav class="social-bar" aria-label="<?= e(t('common.nav.social')) ?>">
  <?php foreach ($links as $code => $href): if (!isset($names[$code])) { continue; } ?>
    <a class="social-bar__link social-bar__link--<?= e($code) ?>" href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($names[$code]) ?>"><?= icon($code) ?><span class="visually-hidden"><?= e(t('common.nav.social_on', ['network' => $names[$code]])) ?></span></a>
  <?php endforeach; ?>
  <a class="social-bar__link social-bar__link--search" href="/search"<?= current_path() === '/search' ? ' aria-current="page"' : '' ?> title="<?= e(t('common.nav.search')) ?>"><?= icon('search') ?><span class="visually-hidden"><?= e(t('common.nav.search')) ?></span></a>
  <details class="social-bar__currency" data-currency-pop hidden>
    <summary class="social-bar__link social-bar__link--currency" title="<?= e(t('common.nav.currency')) ?>"><?= icon('dollar') ?><span class="social-bar__code" data-currency-code aria-hidden="true"></span><span class="visually-hidden"><?= e(t('common.nav.currency')) ?></span></summary>
    <div class="social-bar__pop" role="group" aria-label="<?= e(t('common.nav.currency_title')) ?>">
      <?php foreach (display_currencies() as $code => $c): ?>
        <button type="button" class="social-bar__chip" data-currency-choice="<?= e($code) ?>" aria-pressed="false" title="<?= e($c[0]) ?>"><span class="social-bar__chip-sym" aria-hidden="true"><?= e((string) ($c[3] ?? $code)) ?></span><?= e($code) ?></button>
      <?php endforeach; ?>
      <span class="social-bar__pop-note"><?= e(t('common.nav.currency_note')) ?></span>
    </div>
  </details>
  <a class="social-bar__link social-bar__link--cart" href="/cart"<?= current_path() === '/cart' ? ' aria-current="page"' : '' ?> title="<?= e(t('common.nav.cart')) ?>"><?= icon('cart') ?><?php if ($inCart > 0): ?><span class="social-bar__badge" aria-hidden="true"><?= $inCart ?></span><?php endif; ?><span class="visually-hidden"><?= e($cartLabel) ?></span></a>
</nav>
