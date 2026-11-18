<?php
/** Social sign-in buttons for configured providers. Vars: $intent ('login'|'register') */
declare(strict_types=1);
$providers = oauth_providers();
if ($providers === []) { return; }
?>
<div class="social">
  <?php foreach ($providers as $code => $p): ?>
    <a class="btn btn--secondary btn--block social__btn social__btn--<?= e($code) ?>" href="/auth/oauth?provider=<?= e($code) ?>&amp;intent=<?= e($intent) ?>">
      <?= icon($code) ?><span><?= e(t('auth.continue_with', ['provider' => $p['label']])) ?></span>
    </a>
  <?php endforeach; ?>
</div>
<p class="divider"><span><?= e(t('auth.or')) ?></span></p>
