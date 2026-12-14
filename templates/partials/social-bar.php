<?php
/** Floating vertical social bar on public pages (config app.social), ending with the site search icon. Not shown in child sessions. */
declare(strict_types=1);
if (!empty($_SESSION['is_child'])) {
    return;
}
$names = ['facebook' => 'Facebook', 'x' => 'X (Twitter)', 'linkedin' => 'LinkedIn', 'instagram' => 'Instagram', 'tiktok' => 'TikTok'];
$links = array_filter((array) config('app.social'), fn ($u) => is_string($u) && str_starts_with($u, 'https://'));
?>
<nav class="social-bar" aria-label="<?= e(t('common.nav.social')) ?>">
  <?php foreach ($links as $code => $href): if (!isset($names[$code])) { continue; } ?>
    <a class="social-bar__link social-bar__link--<?= e($code) ?>" href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer" title="<?= e($names[$code]) ?>"><?= icon($code) ?><span class="visually-hidden"><?= e(t('common.nav.social_on', ['network' => $names[$code]])) ?></span></a>
  <?php endforeach; ?>
  <a class="social-bar__link social-bar__link--search" href="/search"<?= current_path() === '/search' ? ' aria-current="page"' : '' ?> title="<?= e(t('common.nav.search')) ?>"><?= icon('search') ?><span class="visually-hidden"><?= e(t('common.nav.search')) ?></span></a>
</nav>
