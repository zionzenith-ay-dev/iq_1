<?php
/** IQSkool — labs (/learn/studymate/labs, ?lab=slug): interactive labs for the learner's level, drawn on the server and checked straight away. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/labs', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $level = sm_level_for_band((string) $profile['band']);
    $labs = cnt_labs_published($level);
    $pick = (string) ($_GET['lab'] ?? '');
    $lab = null;
    foreach ($labs as $l) {
        if ($l['slug'] === $pick) {
            $lab = $l;
        }
    }
    $engines = (array) trans_raw('author.engines'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('flask') ?> <?= e(t('labs.title')) ?></h2>
    <p class="muted"><?= e(t('labs.lead')) ?></p>
  </section>
  <?php if ($lab !== null): ?>
  <section class="panel">
    <p class="eyebrow"><a href="/learn/studymate/labs"><?= e(t('labs.back')) ?></a></p>
    <h2 class="panel__title"><?= e($lab['title']) ?></h2>
    <?php view('partials/lab', ['lab' => $lab, 'return' => '/learn/studymate/labs?lab=' . rawurlencode($lab['slug'])]); ?>
  </section>
  <?php else: ?>
  <section class="panel">
    <?php if ($labs === []): ?><p class="muted"><?= e(t('labs.none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($labs as $l): ?>
      <li class="row-card"><span><strong><?= e($l['title']) ?></strong><br><small class="muted"><?= e($engines[$l['engine']] ?? $l['engine']) ?> · <?= e($l['summary']) ?></small></span>
        <a class="btn btn--primary btn--sm" href="/learn/studymate/labs?lab=<?= e($l['slug']) ?>"><?= e(t('labs.try')) ?><span class="visually-hidden"> — <?= e($l['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
<?php });
