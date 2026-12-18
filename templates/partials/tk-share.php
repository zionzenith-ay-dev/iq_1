<?php
/**
 * Read-only portfolio link controls (PL-085): create a link (7, 30 or 90 days), show the new link once, see when the live
 * link ends and how often it was opened, and turn it off. For a guardian, or a learner who is an adult.
 * Vars: $profile, $return (page to come back to)
 */
declare(strict_types=1);
$share = tk_portfolio_share_active((string) $profile['id']);
$newUrl = $_SESSION['portfolio_share_url'] ?? null;
unset($_SESSION['portfolio_share_url']);
?>
<section class="panel tk-share" id="share" aria-labelledby="tk-share-h">
  <h2 class="panel__title" id="tk-share-h"><?= icon('share') ?> <?= e(t('learner.portfolio_share_title')) ?></h2>
  <p class="muted"><?= e(t('learner.portfolio_share_lead')) ?></p>
  <?php if ($newUrl): ?><div class="alert alert--success"><p><?= e(t('learner.portfolio_share_url')) ?></p>
    <p class="code-box" data-copy-source><?= e($newUrl) ?></p>
    <button class="btn btn--secondary btn--sm" type="button" data-copy data-copied-label="<?= e(t('report.copied')) ?>"><?= e(t('report.copy')) ?></button></div><?php endif; ?>
  <p class="tk-share__state"><?= $share ? icon('eye') . ' ' . e(t('learner.portfolio_share_on', ['date' => format_date(substr((string) $share['expires_at'], 0, 10)), 'n' => (int) $share['view_count']])) : icon('lock') . ' ' . e(t('learner.portfolio_share_off')) ?></p>
  <div class="tk-share__actions">
    <form class="tk-share__form" method="post" action="/handlers/portfolio-share"><?= csrf_field() ?><input type="hidden" name="child" value="<?= e($profile['id']) ?>"><input type="hidden" name="return" value="<?= e($return) ?>">
      <label class="field__label" for="tk-share-days"><?= e(t('learner.portfolio_share_days')) ?></label>
      <select class="field__input" id="tk-share-days" name="days"><?php foreach (TK_SHARE_DAYS as $d): ?><option value="<?= e($d) ?>"<?= $d === 30 ? ' selected' : '' ?>><?= e(t('learner.portfolio_share_days_opt', ['n' => $d])) ?></option><?php endforeach; ?></select>
      <button class="btn btn--primary btn--sm" type="submit" name="action" value="create"><?= icon('link') ?> <?= e(t($share ? 'learner.portfolio_share_new' : 'learner.portfolio_share_create')) ?></button></form>
    <?php if ($share): ?><form method="post" action="/handlers/portfolio-share"><?= csrf_field() ?><input type="hidden" name="child" value="<?= e($profile['id']) ?>"><input type="hidden" name="return" value="<?= e($return) ?>">
      <button class="btn btn--ghost btn--sm" type="submit" name="action" value="revoke"><?= e(t('learner.portfolio_share_revoke')) ?></button></form><?php endif; ?>
  </div>
</section>
