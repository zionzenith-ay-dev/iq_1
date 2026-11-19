<?php
/**
 * IQSkool — ExamPrep mocks for one exam (/learn/examprep/mocks?exam=): what the mock contains, the rules, start or resume,
 * and past sittings with their reports. Roles: learner (Pro) · Step 2.1 · Spec: includes/examprep_functions.php ep_blueprint()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep/mocks', function (array $user): void {
    $profile = current_learner_profile();
    $exam = examprep_exam((string) ($_GET['exam'] ?? ''));
    $bp = $exam ? ep_blueprint($exam) : null;
    if ($exam === null || $bp === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('examprep.no_mock')) . '</p><a class="btn btn--secondary" href="/learn/examprep">' . e(t('examprep.hub_title')) . '</a></section>';
        return;
    }
    $history = $profile ? ep_history($profile, $exam['code']) : [];
    $open = array_values(array_filter($history, fn ($h) => $h['status'] === 'in_progress' && strtotime((string) $h['deadline_at'] . ' UTC') > time())); ?>
  <section class="panel"><p class="eyebrow"><a href="/learn/examprep"><?= e(t('examprep.hub_title')) ?></a></p>
    <h2 class="panel__title"><?= e(t('examprep.mocks_title', ['exam' => $exam['name']])) ?></h2><p class="muted"><?= e(t('examprep.mocks_lead')) ?></p>
    <div class="grid grid--2">
      <div class="card"><h3 class="card__title"><?= e(t('examprep.sections')) ?></h3>
        <ul><?php foreach ($bp['sections'] as $sec): ?><li><?= e(t('examprep.section_row', ['subject' => $sec['title'], 'n' => $sec['items']])) ?></li><?php endforeach; ?></ul>
        <p><strong><?= e(t('examprep.time')) ?>:</strong> <?= e(t('examprep.minutes', ['n' => $bp['minutes']])) ?></p></div>
      <div class="card"><h3 class="card__title"><?= e(t('examprep.rules')) ?></h3>
        <ul><?php foreach ([1, 2, 3, 4] as $i): ?><li><?= e(t('examprep.rule_' . $i)) ?></li><?php endforeach; ?></ul></div>
    </div>
    <form method="post" action="/handlers/examprep-cbt-start" class="form-actions"><?= csrf_field() ?>
      <input type="hidden" name="exam" value="<?= e($exam['code']) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t($open ? 'examprep.resume' : 'examprep.start')) ?></button></form></section>
  <section class="panel" aria-labelledby="ep-history"><h2 class="panel__title" id="ep-history"><?= e(t('examprep.history')) ?></h2>
    <?php if ($history === []): ?><p class="muted"><?= e(t('examprep.history_none')) ?></p><?php else: ?>
    <table class="table"><caption class="visually-hidden"><?= e(t('examprep.history')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('examprep.col_date')) ?></th><th scope="col" class="num"><?= e(t('examprep.col_score')) ?></th><th scope="col"><?= e(t('examprep.col_status')) ?></th><th scope="col"><?= e(t('examprep.col_report')) ?></th></tr></thead>
      <tbody><?php foreach ($history as $h): ?><tr><td><?= e(format_date(substr((string) $h['started_at'], 0, 10))) ?></td>
        <td class="num"><?= $h['pct'] === null ? '—' : e($h['pct'] . '%') ?></td><td><?= e(t('examprep.status_' . $h['status'])) ?></td>
        <td><?php if ($h['status'] !== 'in_progress'): ?><a href="/learn/examprep/report?session=<?= e($h['id']) ?>"><?= e(t('examprep.view_report')) ?></a><?php else: ?><a href="/learn/examprep/cbt?session=<?= e($h['id']) ?>"><?= e(t('examprep.resume')) ?></a><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table><?php endif; ?></section>
<?php });
