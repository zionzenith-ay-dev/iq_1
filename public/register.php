<?php
/**
 * IQSkool — create an account (/register): parent, student 13–18, teacher, tutor, school or club.
 * Email + password (then email verification) or Google / Facebook / LinkedIn. Students under 18 need guardian approval;
 * under-13s are added by a parent or school. Posts to /handlers/register. ?role= preselects a role.
 * Roles: public · Step 0.7 · Spec: docs/auth-guide.md §2–3 · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
if (current_user() !== null) {
    redirect(auth_home_path());
}
[$errors, $old] = form_state('register');
$roles = (array) config('auth.registerable_roles');
$old['role'] ??= in_array($_GET['role'] ?? '', $roles, true) ? $_GET['role'] : 'parent';

auth_page(['key' => 'register', 'title' => t('auth.register.title') . ' | IQSkool', 'description' => t('auth.register.meta')], function () use ($errors, $old, $roles): void { ?>
  <h1><?= e(t('auth.register.heading')) ?></h1>
  <p class="muted"><?= e(t('auth.register.lead')) ?></p>
  <?php if (!feature_on('auth.registration')): ?>
    <div class="alert alert--warning"><?= e(t('auth.register.closed')) ?></div>
    <p><a class="btn btn--primary" href="/contact?topic=waitlist"><?= e(t('common.nav.waitlist')) ?></a></p>
  <?php else: ?>
    <?php view('partials/social-buttons', ['intent' => 'register']); ?>
    <form class="form" method="post" action="/handlers/register" novalidate data-register-form>
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <?php $etutor = etutor_code_normalise((string) ($_GET['etutor'] ?? $old['etutor'] ?? '')); if ($etutor !== ''): $link = etutor_link_by_code($etutor); ?>
        <input type="hidden" name="etutor" value="<?= e($etutor) ?>">
        <?php if ($link && etutor_link_problem($link) === null): ?><p class="alert alert--info" role="status"><?= e(t('etutor.register_note', ['name' => $link['educator_name']])) ?></p><?php endif; ?>
      <?php endif; ?>
      <?php view('partials/register-fields', ['errors' => $errors, 'old' => $old, 'roles' => $roles, 'social' => false]); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.register.submit')) ?></button>
    </form>
  <?php endif; ?>
  <p class="auth__links"><span><?= e(t('auth.register.have_account')) ?> <a href="/login"><?= e(t('auth.register.login')) ?></a></span></p>
  <p class="field__hint"><?= e(t('auth.register.under13')) ?></p>
<?php });
