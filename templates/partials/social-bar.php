<?php
/** Floating vertical social bar on public pages (config app.social), ending with the site search icon and
 * the cart (/cart, with a count badge while the cart holds something). Not shown in child sessions. */
declare(strict_types=1);
if (!empty($_SESSION['is_child'])) {
    return;
}
$names = ['facebook' => 'Facebook', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'];
$inCart = cart_count();
$cartLabel = $inCart > 0 ? t('common.nav.cart_count', ['n' => $inCart]) : t('common.nav.cart');
$links = array_filter((array) config('app.social'), fn ($u) => is_string($u) && str_starts_with($u, 'https://'));
?>
<nav class="social-bar" aria-label="<?= e(t('common.nav.social')) ?>">
  <?php foreach ($links as $code => $href): if (!isset($names[$code])) { continue; } ?>
    <a class="social-bar__link social-bar__link--<?= e($code) ?>" href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($names[$code]) ?>"><?= icon($code) ?><span class="visually-hidden"><?= e(t('common.nav.social_on', ['network' => $names[$code]])) ?></span></a>
  <?php endforeach; ?>
  <a class="social-bar__link social-bar__link--search" href="/search"<?= current_path() === '/search' ? ' aria-current="page"' : '' ?> title="<?= e(t('common.nav.search')) ?>"><?= icon('search') ?><span class="visually-hidden"><?= e(t('common.nav.search')) ?></span></a>
  <a class="social-bar__link social-bar__link--cart" href="/cart"<?= current_path() === '/cart' ? ' aria-current="page"' : '' ?> title="<?= e(t('common.nav.cart')) ?>"><?= icon('cart') ?><?php if ($inCart > 0): ?><span class="social-bar__badge" aria-hidden="true"><?= $inCart ?></span><?php endif; ?><span class="visually-hidden"><?= e($cartLabel) ?></span></a>
</nav>
