<?php
/**
 * IQSkool — My portfolio (/learn/techkids/portfolio): finished projects and completed courses the learner chose to show,
 * with project stories and skills; a guardian (or an adult learner) can share it read-only (/portfolio?t=, PL-085). Roles: learner (Pro) · Step 1.3 · Spec: includes/techkids_functions.php tk_portfolio()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids/portfolio', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/tk-head', ['active' => 'portfolio', 'profile' => $profile, 'title' => t('learner.portfolio_title'), 'lead' => t('learner.portfolio_lead2'), 'compact' => true]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $pf = tk_portfolio($profile);
    $view = tk_portfolio_view($profile);
    $canShare = tk_portfolio_can_share($user, $profile); ?>
  <?php if ($view['items'] === []): ?><section class="panel tk-empty"><p><?= e(t('learner.portfolio_none')) ?></p></section>
  <?php else: ?><section class="tk-sec" aria-label="<?= e(t('learner.portfolio_title')) ?>"><?php view('partials/tk-portfolio', ['view' => $view, 'owner' => true]); ?></section><?php endif; ?>
  <?php if ($pf['suggest'] !== []): ?>
  <section class="panel" aria-labelledby="pf-add"><h2 class="panel__title" id="pf-add"><?= icon('star') ?> <?= e(t('learner.portfolio_add_title')) ?></h2><div class="tk-add">
    <?php foreach ($pf['suggest'] as $i => $s): ?>
      <form class="form card tk-add__card" method="post" action="/handlers/portfolio-visibility"><?= csrf_field() ?>
        <input type="hidden" name="kind" value="<?= e($s['kind']) ?>"><input type="hidden" name="ref" value="<?= e($s['ref']) ?>">
        <p><strong><?= e($s['title']) ?></strong> <small class="muted">(<?= e(t('learner.portfolio_kind_' . $s['kind'])) ?>)</small></p>
        <div class="field"><label class="field__label" for="pf-note-<?= e($i) ?>"><?= e(t('learner.portfolio_note')) ?></label><input class="field__input" id="pf-note-<?= e($i) ?>" name="note" maxlength="500"></div>
        <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit" name="action" value="add"><?= e(t('learner.portfolio_add')) ?></button></div></form>
    <?php endforeach; ?></div></section>
  <?php endif; ?>
  <?php if ($canShare): view('partials/tk-share', ['profile' => $profile, 'return' => '/learn/techkids/portfolio']);
  else: ?><section class="panel tk-share tk-share--child"><p><?= icon('lock') ?> <?= e(t('learner.portfolio_share_off')) ?></p><p class="muted"><?= e(t('learner.portfolio_share_child')) ?></p></section><?php endif;
});
