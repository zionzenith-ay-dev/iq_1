<?php
/**
 * IQSkool — each child’s eTutoring (/parent/etutoring): for each child, the educators they joined through an eTutor
 * link, their direct eTutoring classes (pay for a waiting place, see this month's lessons delivered against those
 * promised, homework, join a live lesson), and the open classes of their educators. Roles: parent · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/etutoring', function (array $user): void {
    $children = child_list_for_guardian($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('video') ?> <?= e(t('etutor.parent_title')) ?></h2><p class="muted"><?= e(t('etutor.parent_lead')) ?></p>
    <form class="form form--inline" method="get" action="/etutor/join"><div class="field"><label for="et-code"><?= e(t('etutor.enter_code')) ?></label><input id="et-code" name="code" autocomplete="off" maxlength="12" required></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('etutor.continue')) ?></button></div></form>
  </section>
  <?php if ($children === []): ?><section class="panel"><p class="muted"><?= e(t('etutor.no_children')) ?> <a href="/children/add"><?= e(t('etutor.add_child')) ?></a></p></section><?php endif; ?>
  <?php foreach ($children as $c): view('partials/etutor-learner', ['learnerId' => $c['id'], 'name' => $c['display_name'], 'canPay' => true, 'heading' => true]); endforeach; ?>
<?php });
