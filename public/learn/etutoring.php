<?php
/**
 * IQSkool — my eTutoring (/learn/etutoring): the educators I joined through their links, my live classes with this
 * month's lessons, a Join button while a lesson is live, homework, and a box to enter an educator's link code.
 * Students under 18 ask for a place; their parent pays. Roles: learner · Step 2.4 · docs/CLIENT_REQUIREMENTS.md FR-EN-15–17
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/etutoring', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('etutor.no_profile')) . '</p></section>';
        return;
    }
    view('partials/etutor-head', ['role' => 'learner', 'active' => 'classes', 'learnerIds' => [$profile['id']], 'lead' => t('etutor.learner_lead')]); ?>
  <?php if (empty($user['is_child'])): ?>
  <section class="panel"><h2 class="panel__title"><?= icon('link') ?> <?= e(t('etutor.head_join')) ?></h2>
    <form class="form form--inline" method="get" action="/etutor/join"><div class="field"><label for="et-code"><?= e(t('etutor.enter_code')) ?></label><input id="et-code" name="code" autocomplete="off" maxlength="12" required></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('etutor.continue')) ?></button></div></form>
  </section>
  <?php endif; ?>
  <?php view('partials/etutor-learner', ['learnerId' => $profile['id'], 'name' => $profile['display_name'], 'canPay' => billing_can_pay_for($user, $profile['id']), 'heading' => false]); ?>
<?php });
