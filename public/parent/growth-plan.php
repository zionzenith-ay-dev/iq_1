<?php
/**
 * IQSkool — growth plan (/parent/growth-plan?sub=): the family's read-only view of the plan the mentor keeps for their
 * child (PL-071): strengths, interests and hopes, focus areas, goals, training, opportunities and milestones.
 * Roles: parent · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/growth-plan', function (array $user): void {
    $plan = dev_plan_for_payer($user, (string) ($_GET['sub'] ?? ''));
    if ($plan === null) {
        view('partials/empty-state', ['text' => t('mentoring.plan_none'), 'url' => '/parent/etutoring#specialists', 'label' => t('mentoring.family_title')]);
        return;
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.plan_for', ['name' => (string) $plan['learner_name']])) ?></h2>
    <p class="muted"><?= e($plan['programme']) ?> · <?= e($plan['tutor_name']) ?> · <?= e(t('mentoring.plan_statuses.' . $plan['status'])) ?></p>
    <p><?= e(t('mentoring.plan_family_lead', ['tutor' => $plan['tutor_name']])) ?></p>
    <p><a href="/parent/etutoring#specialists"><?= e(t('mentoring.family_title')) ?></a></p></section>
  <?php view('partials/dev-plan', ['plan' => $plan, 'items' => dev_plan_items($plan['id'])]); ?>
<?php });
