<?php
/**
 * IQSkool — ExamPrep console home (/exam-manager): exams offered and mock-ready, questions in the bank, sittings and the
 * average score in the last 30 days, items flagged too hard or too easy, and upcoming national mocks.
 * Roles: exam-manager · Step 2.1 · em_overview()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/exam-manager', function (array $user): void {
    $o = em_overview(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.em_title')) ?></h2><p class="muted"><?= e(t('examprep.em_lead')) ?></p>
    <div class="grid grid--4 stats">
      <div class="stat"><span class="stat__value"><?= e($o['active'] . ' / ' . $o['exams']) ?></span><span class="stat__label"><?= e(t('examprep.em_offered')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $o['mock_ready']) ?></span><span class="stat__label"><?= e(t('examprep.em_mock_ready')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $o['items']) ?></span><span class="stat__label"><?= e(t('examprep.em_items')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e($o['sittings_30d'] . ($o['avg_pct_30d'] !== null ? ' · ' . $o['avg_pct_30d'] . '%' : '')) ?></span><span class="stat__label"><?= e(t('examprep.em_sittings')) ?></span></div>
    </div>
    <?php if ($o['flagged_items'] > 0): ?><p class="alert alert--warning"><?= e(t('examprep.em_flagged', ['n' => $o['flagged_items']])) ?> <a href="/exam-manager/results"><?= e(t('examprep.em_results')) ?></a></p><?php endif; ?>
    <p class="chips"><a class="btn btn--secondary btn--sm" href="/exam-manager/exams"><?= e(t('examprep.em_exams')) ?></a><a class="btn btn--secondary btn--sm" href="/exam-manager/blueprints"><?= e(t('examprep.em_blueprints')) ?></a>
      <a class="btn btn--secondary btn--sm" href="/exam-manager/mocks"><?= e(t('examprep.em_mocks')) ?></a><a class="btn btn--ghost btn--sm" href="/exam-manager/item-bank"><?= e(t('examprep.em_bank')) ?></a></p></section>
  <section class="panel" aria-labelledby="em-up"><h2 class="panel__title" id="em-up"><?= e(t('examprep.em_upcoming')) ?></h2>
    <?php if ($o['upcoming'] === []): ?><p class="muted"><?= e(t('examprep.em_upcoming_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($o['upcoming'] as $m): ?>
      <li class="row-card"><span><strong><?= e($m['title']) ?></strong> · <?= e($m['exam_name']) ?><br><small class="muted"><?= e(t('examprep.sm_window', ['from' => format_date($m['opens_at'], 'j M Y, H:i'), 'to' => format_date($m['closes_at'], 'j M Y, H:i')])) ?></small></span>
        <span class="chip"><?= e(t('examprep.sm_sittings', ['n' => $m['sittings']])) ?></span></li>
    <?php endforeach; ?></ul></section>
<?php });
