<?php
/**
 * IQSkool — My growth plan (/learn/growth): the learner's own read-only view of the plan their mentor keeps (PL-071):
 * what they are good at, what they hope for, and the next steps. No links out and nothing to buy (child-safe).
 * Roles: learner · Step 4.x
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/growth', function (array $user): void {
    $profile = current_learner_profile();
    $plans = $profile !== null ? dev_plans_for_learner($profile['id']) : []; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.plan_learner_title')) ?></h2><p class="muted"><?= e(t('mentoring.plan_learner_lead')) ?></p></section>
  <?php if ($plans === []): ?><?php view('partials/empty-state', ['text' => t('mentoring.plan_none_learner')]); ?><?php endif; ?>
  <?php foreach ($plans as $plan): ?>
    <p class="muted"><strong><?= e($plan['programme']) ?></strong> · <?= e($plan['tutor_name']) ?></p>
    <?php view('partials/dev-plan', ['plan' => $plan, 'items' => dev_plan_items($plan['id']), 'learnerView' => true]); ?>
  <?php endforeach; ?>
<?php });
