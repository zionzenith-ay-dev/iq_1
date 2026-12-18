<?php
/**
 * IQSkool — tutor learners (/tutor/students?learner=): active live-tutoring bookings, next session, and each learner's
 * study progress (StudyMate, TechKids, ExamPrep, last 30 days) while the booking is active. Roles: tutor · Step 4.x
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/students', function (array $user): void {
    $rows = market_active_bookings($user['id']);
    $next = [];
    foreach (tutoring_upcoming_for_tutor($user['id']) as $s) {
        $next[$s['learner_id']] ??= $s;
    }
    $learnerId = (string) ($_GET['learner'] ?? '');
    if ($learnerId !== '') {
        $profile = tutoring_teaches($user['id'], $learnerId) && can($user, 'learner.view', ['learner' => $learnerId]) ? authz_profile($learnerId) : null;
        if ($profile === null) {
            echo '<p class="alert alert--warning">' . e(t('tutoring.progress_denied')) . '</p>';
        } else {
            $report = report_build('study', $profile, 30); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('tutoring.progress_title', ['name' => strtok((string) $profile['display_name'], ' ')])) ?></h2>
    <?php view('partials/report', ['report' => $report, 'public' => false]); ?>
    <?php $sm = sm_progress_summary($profile['id']); if ($sm): ?><h3><?= e(t('learner.my_subjects')) ?></h3><ul class="list-plain">
      <?php foreach ($sm as $row): $s = sm_subject($row['level'], $row['subject']); if (!$s) { continue; } ?><li class="row-card"><span><strong><?= e($s['title']) ?></strong> · <?= e(t('learner.mastered_n', ['n' => $row['mastered'], 'total' => count($s['topics'])])) ?></span>
        <span><?= e($row['best_avg'] === null ? '' : t('learner.topic_best', ['pct' => $row['best_avg']])) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
    <p class="form-actions"><a class="btn btn--secondary" href="/tutor/students"><?= e(t('market.students_title')) ?></a></p></section>
<?php
            return;
        }
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.students_title')) ?></h2>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('market.no_students')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('market.learner')) ?></th><th><?= e(t('market.exam_needed')) ?></th><th><?= e(t('market.guardian')) ?></th><th><?= e(t('market.period')) ?></th><th><?= e(t('tutoring.next_session')) ?></th><th></th></tr></thead><tbody>
      <?php foreach ($rows as $b): $n = $next[$b['learner_id']] ?? null; ?><tr><td><?= e($b['learner_name']) ?></td><td><?= e(strtoupper($b['exam_code'])) ?><?= $b['subject'] ? ' · ' . e($b['subject']) : '' ?></td><td><?= e($b['guardian_name']) ?></td>
        <td><?= e(t('market.tenures.' . $b['tenure_months'])) ?> · <?= e(t('market.ends', ['date' => format_date($b['ends_on'])])) ?></td>
        <td><?= $n ? e(tutoring_local($n['starts_at'])) : '<a href="/tutor/sessions?booking=' . e($b['id']) . '">' . e(t('tutoring.schedule_new')) . '</a>' ?></td>
        <td><a class="btn btn--secondary btn--sm" href="/tutor/students?learner=<?= e($b['learner_id']) ?>"><?= e(t('tutoring.view_progress')) ?></a></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
    <p class="field__hint"><?= e(t('market.safeguard_note')) ?></p></section>
<?php });
