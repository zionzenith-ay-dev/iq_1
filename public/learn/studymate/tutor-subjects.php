<?php
/** IQSkool — learner: subjects by IQSkool tutors (/learn/studymate/tutor-subjects). Elite and Genius plans (and Family Plus). Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/tutor-subjects', function (array $user): void {
    $profile = current_learner_profile();
    $subjects = market_published_subjects();
    $done = [];
    if ($profile) {
        foreach (db_all("SELECT object_id FROM an_learning_events WHERE subject_pseudo_id = ? AND JSON_VALUE(props, '$.tutor_subject') = 'true'", [$profile['pseudo_id']]) as $r) {
            $done[$r['object_id']] = true;
        }
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.learn_title')) ?></h2><p class="muted"><?= e(t('market.learn_lead')) ?></p>
    <?php if ($subjects === []): ?><p class="muted"><?= e(t('market.none_published')) ?></p><?php endif; ?></section>
  <?php foreach ($subjects as $s): ?>
    <article class="panel"><p class="eyebrow"><?= e(t('market.by', ['name' => $s['tutor_name']])) ?><?= $s['tier'] ? ' · ' . e(t('market.tier_short.' . $s['tier'])) : '' ?></p>
      <h3><?= e($s['title']) ?></h3><p class="muted"><?= e($s['summary']) ?></p>
      <ul class="list-plain"><?php foreach ($s['units'] as $i => $u): $isDone = isset($done[$s['code'] . ':' . $i]); ?>
        <li class="row-card"><span><?= e(($i + 1) . '. ' . $u['title']) ?></span>
          <?php if ($isDone): ?><span class="chip chip--win"><?= e(t('cpd.done')) ?></span><?php else: ?>
          <form method="post" action="/handlers/tutor-unit-complete"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($s['code']) ?>"><input type="hidden" name="unit" value="<?= e($i) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('market.complete_unit')) ?></button></form><?php endif; ?></li>
      <?php endforeach; ?></ul></article>
  <?php endforeach; ?>
<?php });
