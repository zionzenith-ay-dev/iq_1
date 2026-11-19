<?php
/**
 * IQSkool — My portfolio (/learn/techkids/portfolio): finished projects and completed courses the learner chose to show,
 * private to them and their adults. Roles: learner (Pro) · Step 1.3 · Spec: includes/techkids_functions.php tk_portfolio()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids/portfolio', function (array $user): void {
    $profile = current_learner_profile();
    $pf = $profile ? tk_portfolio($profile) : ['items' => [], 'suggest' => []]; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.portfolio_title')) ?></h2><p class="muted"><?= e(t('learner.portfolio_lead')) ?></p>
    <?php if ($pf['items'] === []): ?><p><?= e(t('learner.portfolio_none')) ?></p><?php else: ?>
    <div class="grid grid--2"><?php foreach ($pf['items'] as $it): ?>
      <div class="card"><p class="eyebrow"><?= e(t('learner.portfolio_kind_' . $it['kind'])) ?> · <?= e(format_date(substr((string) $it['created_at'], 0, 10))) ?></p>
        <h3 class="card__title"><?= e($it['title']) ?></h3><?php if ($it['note']): ?><p><?= e($it['note']) ?></p><?php endif; ?>
        <form method="post" action="/handlers/portfolio-visibility"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($it['kind']) ?>"><input type="hidden" name="ref" value="<?= e($it['ref']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit" name="action" value="remove"><?= e(t('learner.portfolio_remove')) ?></button></form></div>
    <?php endforeach; ?></div><?php endif; ?></section>
  <?php if ($pf['suggest'] !== []): ?>
  <section class="panel" aria-labelledby="pf-add"><h2 class="panel__title" id="pf-add"><?= e(t('learner.portfolio_add_title')) ?></h2>
    <?php foreach ($pf['suggest'] as $i => $s): ?>
      <form class="form card" method="post" action="/handlers/portfolio-visibility"><?= csrf_field() ?>
        <input type="hidden" name="kind" value="<?= e($s['kind']) ?>"><input type="hidden" name="ref" value="<?= e($s['ref']) ?>">
        <p><strong><?= e($s['title']) ?></strong> <small class="muted">(<?= e(t('learner.portfolio_kind_' . $s['kind'])) ?>)</small></p>
        <div class="field"><label class="field__label" for="pf-note-<?= e($i) ?>"><?= e(t('learner.portfolio_note')) ?></label><input class="field__input" id="pf-note-<?= e($i) ?>" name="note" maxlength="500"></div>
        <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit" name="action" value="add"><?= e(t('learner.portfolio_add')) ?></button></div></form>
    <?php endforeach; ?></section>
  <?php endif;
});
