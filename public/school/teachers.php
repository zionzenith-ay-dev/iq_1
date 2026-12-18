<?php
/**
 * IQSkool — school staff (/school/teachers?org=): teachers, administrators and appraisers with their classes; invite by
 * email (they accept after signing in with that address); withdraw invitations; remove a role (never the last
 * administrator). Vacancies: post a job on EdNet (verified schools), review applicants (/handlers/job-post-create).
 * Posts to /handlers/school-staff. Roles: school (admins) · Step 1.7 · includes/school_functions.php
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
    [$jErrors, $jOld] = form_state('job-post');
    $jobs = connect_school_jobs($user, $org['id']);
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
  <section class="panel" id="vacancies" aria-labelledby="st-jobs"><h2 class="panel__title" id="st-jobs"><?= e(t('teach.jb_school_title')) ?></h2><p class="muted"><?= e(t('teach.jb_school_lead')) ?></p>
    <?php foreach ($jobs as $j): ?>
      <details class="job-admin"><summary><strong><?= e($j['title']) ?></strong> · <?= e(t('teach.jb_job_' . $j['status'])) ?> · <?= e(t('teach.jb_applicants', ['n' => count($j['applications'])])) ?></summary>
        <ul class="list-plain"><?php foreach ($j['applications'] as $a): ?>
          <li class="row-card"><span><strong><?= e($a['display_name']) ?></strong> <span class="chip"><?= e(t('teach.jb_status_' . $a['status'])) ?></span><br><small><?= nl2br(e((string) $a['cover_note'])) ?></small></span>
            <span class="chips"><?php foreach (['shortlisted', 'declined', 'hired'] as $st): if ($st === $a['status']) { continue; } ?>
              <form method="post" action="/handlers/job-post-create"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="org_id" value="<?= e($org['id']) ?>"><input type="hidden" name="job" value="<?= e($j['id']) ?>"><input type="hidden" name="application" value="<?= e($a['id']) ?>"><input type="hidden" name="status" value="<?= e($st) ?>">
                <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('teach.jb_set_' . $st)) ?><span class="visually-hidden"> — <?= e($a['display_name']) ?></span></button></form>
            <?php endforeach; ?></span></li>
        <?php endforeach; ?></ul>
        <form method="post" action="/handlers/job-post-create"><?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="org_id" value="<?= e($org['id']) ?>"><input type="hidden" name="job" value="<?= e($j['id']) ?>"><input type="hidden" name="status" value="<?= $j['status'] === 'open' ? 'close' : 'reopen' ?>">
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t($j['status'] === 'open' ? 'teach.jb_close' : 'teach.jb_reopen')) ?><span class="visually-hidden"> — <?= e($j['title']) ?></span></button></form>
      </details>
    <?php endforeach; ?>
    <form class="form" method="post" action="/handlers/job-post-create" novalidate><?= csrf_field() ?><input type="hidden" name="org_id" value="<?= e($org['id']) ?>">
      <?php if (isset($jErrors['org_id'])): ?><p class="alert alert--warning" role="alert"><?= e($jErrors['org_id']) ?></p><?php endif; ?>
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'title', 'label' => t('teach.jb_f_title'), 'errors' => $jErrors, 'old' => $jOld, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'location', 'label' => t('teach.jb_f_location'), 'errors' => $jErrors, 'old' => $jOld]); ?>
        <?php view('partials/field', ['name' => 'subjects', 'label' => t('teach.pf_subjects'), 'errors' => $jErrors, 'old' => $jOld, 'hint' => t('teach.pf_subjects_hint')]); ?>
        <?php view('partials/field', ['name' => 'closes_on', 'label' => t('teach.jb_f_closes'), 'type' => 'date', 'errors' => $jErrors, 'old' => $jOld]); ?>
      </div>
      <?php view('partials/field', ['name' => 'description', 'label' => t('teach.jb_f_description'), 'type' => 'textarea', 'errors' => $jErrors, 'old' => $jOld, 'required' => true]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.jb_post')) ?></button></p>
    </form></section>
<?php });
