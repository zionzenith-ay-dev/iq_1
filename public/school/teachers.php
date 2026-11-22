<?php
/**
 * IQSkool — school staff (/school/teachers?org=): teachers, administrators and appraisers with their classes; invite by
 * email (they accept after signing in with that address); withdraw invitations; remove a role (never the last
 * administrator). Posts to /handlers/school-staff. Roles: school (admins) · Step 1.7 · includes/school_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/teachers', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $staff = school_staff($org['id']);
    $invites = school_invitations($org['id']);
    [$errors, $old] = form_state('school-invite');
    $roles = [];
    foreach (SCHOOL_INVITE_ROLES as $r) {
        $roles[$r] = t('school.role_' . $r);
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.st_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.st_lead')) ?></p>
    <ul class="list-plain">
    <?php foreach ($staff as $s): ?>
      <li class="row-card"><span><strong><?= e($s['display_name']) ?></strong> <span class="chip"><?= e(t('school.role_' . $s['role'])) ?></span><br>
        <small class="muted"><?= e((string) $s['email']) ?> · <?= e(t('school.st_classes', ['n' => $s['classes']])) ?></small></span>
        <?php if (!($s['id'] === $user['id'] && $s['role'] === 'school_admin')): ?>
        <form method="post" action="/handlers/school-staff"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="user" value="<?= e($s['id']) ?>"><input type="hidden" name="role" value="<?= e($s['role']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('school.st_remove_confirm')) ?>"><?= e(t('school.st_remove')) ?><span class="visually-hidden"> — <?= e($s['display_name'] . ', ' . t('school.role_' . $s['role'])) ?></span></button></form>
        <?php endif; ?></li>
    <?php endforeach; ?>
    </ul></section>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="st-inv"><h2 class="panel__title" id="st-inv"><?= e(t('school.st_invite')) ?></h2>
      <form class="form" method="post" action="/handlers/school-staff" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="invite"><input type="hidden" name="org" value="<?= e($org['id']) ?>">
        <?php view('partials/field', ['name' => 'email', 'label' => t('school.st_email'), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'off']); ?>
        <?php view('partials/form-field', ['name' => 'role', 'label' => t('school.st_role'), 'type' => 'radio', 'options' => $roles, 'errors' => $errors, 'old' => $old + ['role' => 'teacher'], 'inline' => true]); ?>
        <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('school.st_send')) ?></button></p>
      </form></section>
    <section class="panel" aria-labelledby="st-pend"><h2 class="panel__title" id="st-pend"><?= e(t('school.st_pending')) ?></h2>
      <?php if ($invites === []): ?><p class="muted"><?= e(t('school.st_pending_none')) ?></p><?php endif; ?>
      <ul class="list-plain"><?php foreach ($invites as $i): ?>
        <li class="row-card"><span><?= e((string) $i['email']) ?> · <?= e(t('school.role_' . $i['role'])) ?><br><small class="muted"><?= e(t('school.st_expires', ['date' => format_date((string) $i['expires_at'])])) ?></small></span>
          <form method="post" action="/handlers/school-staff"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="invite" value="<?= e($i['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('school.st_cancel')) ?><span class="visually-hidden"> — <?= e((string) $i['email']) ?></span></button></form></li>
      <?php endforeach; ?></ul></section>
  </div>
<?php });
