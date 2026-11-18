<?php
/**
 * IQSkool — finish a new account after social sign-in (/auth/social-complete): choose role, age details and accept
 * the terms. The provider's verified email is used. Posts to /handlers/social-complete.
 * Roles: public (pending social profile in session) · Step 0.7 · docs/auth-guide.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

session_boot();
csrf_token();
$pending = $_SESSION['social_pending'] ?? null;
if (!is_array($pending) || time() - (int) $pending['at'] > 900) {
    unset($_SESSION['social_pending']);
    flash('error', t('auth.register.social_expired'));
    redirect('/register');
}
[$errors, $old] = form_state('social');
$roles = (array) config('auth.registerable_roles');
$old['role'] ??= 'parent';
$label = (string) (oauth_providers()[$pending['provider']]['label'] ?? $pending['provider']);

auth_page(['key' => 'social-complete', 'title' => t('auth.register.social_title') . ' | IQSkool'], function () use ($errors, $old, $roles, $pending, $label): void { ?>
  <h1><?= e(t('auth.register.social_title')) ?></h1>
  <p class="muted"><?= e(t('auth.register.social_lead', ['provider' => $label, 'email' => (string) $pending['email']])) ?></p>
  <form class="form" method="post" action="/handlers/social-complete" novalidate data-register-form>
    <?= csrf_field() ?>
    <?php view('partials/field', ['name' => 'name', 'label' => t('auth.register.name'), 'errors' => $errors, 'old' => $old + ['name' => $pending['name']], 'required' => true, 'autocomplete' => 'name']); ?>
    <?php view('partials/register-fields', ['errors' => $errors, 'old' => $old, 'roles' => $roles, 'social' => true]); ?>
    <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.register.submit')) ?></button>
  </form>
<?php });
