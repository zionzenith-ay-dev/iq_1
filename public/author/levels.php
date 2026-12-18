<?php
/** IQSkool — levels and subjects (/author/levels): each StudyMate level's subjects with topics and how much is complete. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/levels', function (array $user): void {
    $studio = cnt_studio_counts(); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('layers') ?> <?= e(t('author.levels_title')) ?></h2>
    <p class="muted"><?= e(t('author.levels_lead')) ?></p>
  </section>
  <?php foreach (curriculum_levels() as $lv): ?>
  <section class="panel">
    <h3 class="panel__title"><?= e($lv['name']) ?> <small class="muted">· <?= e(t('author.classes')) ?>: <?= e((string) $lv['classes']) ?> · <?= e(t('author.ages')) ?>: <?= e((string) $lv['ages']) ?></small></h3>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e($lv['name']) ?>"><table class="table">
      <thead><tr><th><?= e(t('author.subject')) ?></th><th class="num"><?= e(t('author.topics')) ?></th><th class="num"><?= e(t('author.complete')) ?></th><th class="num"><?= e(t('author.studio')) ?></th></tr></thead>
      <tbody><?php foreach (sm_subjects($lv['code']) as $s): $full = sm_subject($lv['code'], $s['code']); $done = $full ? count(array_filter($full['topics'], 'sm_topic_has_content')) : 0; [$sl, $si] = $studio[$lv['code'] . '/' . $s['code']] ?? [0, 0]; ?>
        <tr><td><?= e($s['name']) ?></td><td class="num"><?= e($s['topics']) ?></td><td class="num"><?= e($done) ?></td><td class="num"><?= e("$sl / $si") ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
  </section>
  <?php endforeach; ?>
<?php });
