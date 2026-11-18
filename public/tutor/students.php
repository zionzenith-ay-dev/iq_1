<?php
/** IQSkool — tutor learners (/tutor/students): active live-tutoring bookings. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/students', function (array $user): void {
    $rows = market_active_bookings($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.students_title')) ?></h2>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('market.no_students')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('market.learner')) ?></th><th><?= e(t('market.exam_needed')) ?></th><th><?= e(t('market.guardian')) ?></th><th><?= e(t('market.period')) ?></th></tr></thead><tbody>
      <?php foreach ($rows as $b): ?><tr><td><?= e($b['learner_name']) ?></td><td><?= e(strtoupper($b['exam_code'])) ?><?= $b['subject'] ? ' · ' . e($b['subject']) : '' ?></td><td><?= e($b['guardian_name']) ?></td>
        <td><?= e(t('market.tenures.' . $b['tenure_months'])) ?> · <?= e(t('market.ends', ['date' => format_date($b['ends_on'])])) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
    <p class="field__hint"><?= e(t('market.safeguard_note')) ?></p></section>
<?php });
