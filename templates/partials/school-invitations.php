<?php
/**
 * Staff invitations for the signed-in adult (sent to their email by a school or club), with Accept and Decline
 * (posts to /handlers/school-invite-answer). Renders nothing when there are none. Vars: $user. Step 1.7
 */
declare(strict_types=1);
$__inv = empty($user['is_child']) ? site_safe(fn () => school_invitations_for($user), []) : [];
if ($__inv === []) {
    return;
}
?>
<section class="panel" aria-labelledby="inv-title"><h2 class="panel__title" id="inv-title"><?= e(t('school.inv_title')) ?></h2>
  <ul class="list-plain"><?php foreach ($__inv as $i): ?>
    <li class="row-card"><span><?= e(t('school.inv_row', ['inviter' => $i['inviter'] ?? 'IQSkool', 'school' => $i['org_name'], 'role' => t('school.role_' . $i['role'])])) ?></span>
      <form class="form-actions" method="post" action="/handlers/school-invite-answer"><?= csrf_field() ?><input type="hidden" name="invite" value="<?= e($i['id']) ?>">
        <button class="btn btn--primary btn--sm" type="submit" name="answer" value="accept"><?= e(t('school.inv_accept')) ?><span class="visually-hidden"> — <?= e($i['org_name']) ?></span></button>
        <button class="btn btn--secondary btn--sm" type="submit" name="answer" value="decline"><?= e(t('school.inv_decline')) ?><span class="visually-hidden"> — <?= e($i['org_name']) ?></span></button></form></li>
  <?php endforeach; ?></ul></section>
