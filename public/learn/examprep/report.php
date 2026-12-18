<?php
/**
 * IQSkool — Mock report (/learn/examprep/report?session=): score, time used, readiness, results by subject, topics to
 * revise (links to their lessons) and every question with the right answer and explanation. Roles: learner (Pro) · Step 2.1
 * Spec: docs/ARCHITECTURE.md §8.3 · includes/examprep_functions.php ep_report()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep/report', function (array $user): void {
    $profile = current_learner_profile();
    $r = $profile ? ep_report($profile, (string) ($_GET['session'] ?? '')) : null;
    if ($r === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('examprep.not_found')) . '</p><a class="btn btn--secondary" href="/learn/examprep">' . e(t('examprep.hub_title')) . '</a></section>';
        return;
    }
    $s = $r['session'];
    $exam = $s['exam']['name'] ?? $s['exam_code'];
    view('partials/ep-head', ['profile' => $profile, 'active' => 'mocks', 'exam' => (string) $s['exam_code'], 'title' => (string) $exam]); ?>
  <section class="panel"><p class="eyebrow"><a href="/learn/examprep/mocks?exam=<?= e(rawurlencode($s['exam_code'])) ?>"><?= e(t('examprep.mocks_title', ['exam' => $exam])) ?></a> · <?= e(t('examprep.status_' . $s['status'])) ?></p>
    <h2 class="panel__title"><?= e(t('examprep.report_title', ['exam' => $exam])) ?></h2>
    <p class="lead"><?= e(t('examprep.report_score', ['correct' => $s['correct'], 'total' => $s['total'], 'pct' => $s['pct'], 'minutes' => $r['minutes_used']])) ?></p>
    <p class="alert alert--<?= $r['readiness'] === 'ready' ? 'success' : 'warning' ?>" role="status"><?= e(t('examprep.' . $r['readiness'])) ?></p>
    <?php $pred = ep_prediction((string) $profile['id'], (string) $r['session']['exam_code']); if ($pred && (int) $pred['sittings'] >= 2): ?>
      <p><span class="chip"><?= e(t('examprep.prediction', ['pct' => $pred['predicted_pct'], 'n' => $pred['sittings']])) ?></span> <small class="muted"><?= e(t('examprep.prediction_note')) ?></small></p>
    <?php endif; ?>
    <div class="report__block"><?= svg_hbar_chart(array_map(fn ($k, $v) => [$k, (int) round(100 * $v['correct'] / max(1, $v['total']))], array_keys($r['by_subject']), $r['by_subject']), t('examprep.by_subject')) ?></div>
    <p class="form-actions"><a class="btn btn--primary" href="/learn/examprep/mocks?exam=<?= e(rawurlencode($s['exam_code'])) ?>"><?= e(t('examprep.another')) ?></a></p></section>
  <section class="panel" aria-labelledby="ep-revise"><h2 class="panel__title" id="ep-revise"><?= e(t('examprep.revise')) ?></h2>
    <?php if ($r['revise'] === []): ?><p><?= e(t('examprep.revise_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($r['revise'] as $t): ?><li class="row-card"><span><strong><?= e($t['title']) ?></strong><br><small class="muted"><?= e($t['subject']) ?></small></span>
      <a class="btn btn--secondary btn--sm" href="<?= e($t['url']) ?>"><?= e(t('examprep.open_lesson')) ?></a></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel" aria-labelledby="ep-items"><h2 class="panel__title" id="ep-items"><?= e(t('examprep.review_answers')) ?></h2>
    <?php foreach ($r['items'] as $it): $q = $it['q']; ?>
      <div class="quiz-q <?= $it['correct'] ? 'is-correct' : 'is-wrong' ?>"><p><strong><?= e(($it['position'] + 1) . '. ' . $q['q']) ?></strong> <small class="muted">(<?= e($it['subject']['title']) ?>)</small></p>
        <p><?= e($it['given'] === null ? t('examprep.no_answer') : t('examprep.your_answer', ['a' => $q['options'][$it['given']] ?? '—'])) ?> · <?= e(t('examprep.right_answer', ['a' => $q['options'][$q['answer']]])) ?></p>
        <p class="quiz-q__why"><?= e($q['explain']) ?></p></div>
    <?php endforeach; ?></section>
<?php });
