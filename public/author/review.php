<?php
/** IQSkool — author review queue (/author/review): publish tutor StudyMate subjects or request changes. Roles: author · Step 1.1 / 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/review', function (array $user): void {
    $items = market_subjects_in_review();
    $levels = array_column(curriculum_levels(), 'name', 'code'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.review_title')) ?></h2><p class="muted"><?= e(t('market.review_lead')) ?></p>
    <?php if ($items === []): ?><p class="muted"><?= e(t('market.none_review')) ?></p><?php endif; ?></section>
  <?php foreach ($items as $s): ?>
    <article class="panel">
      <p class="eyebrow"><?= e($levels[$s['level_code']] ?? $s['level_code']) ?><?= $s['exam_code'] ? ' · ' . e(strtoupper($s['exam_code'])) : '' ?> · <?= e(t('market.by', ['name' => $s['tutor_name']])) ?></p>
      <h3><?= e($s['title']) ?></h3><p><?= e($s['summary']) ?></p>
      <ol><?php foreach (json_decode((string) $s['units'], true) ?: [] as $u): ?><li><?= e($u['title']) ?></li><?php endforeach; ?></ol>
      <form class="form" method="post" action="/handlers/tutor-subject-review"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>">
        <?php view('partials/field', ['name' => 'note', 'label' => t('market.note'), 'errors' => [], 'old' => []]); ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit" name="decision" value="approve"><?= e(t('market.approve')) ?></button>
          <button class="btn btn--secondary" type="submit" name="decision" value="reject"><?= e(t('market.reject')) ?></button></div></form>
    </article>
  <?php endforeach; ?>
<?php });
