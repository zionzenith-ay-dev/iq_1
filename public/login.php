<?php
/**
 * IQSkool — sign in (/login): email + password, or Google / Facebook / LinkedIn when configured.
 * Posts to /handlers/login. Signed-in visitors go straight to their dashboard.
 * Roles: public · Step 0.7 · Spec: docs/auth-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
if (($u = current_user()) !== null) {
    redirect(auth_home_path());
}
[$errors, $old] = form_state('login');

auth_page(['key' => 'login', 'title' => t('auth.login.title') . ' | IQSkool', 'description' => t('auth.login.meta')], function () use ($errors, $old): void { ?>
  <h1><?= e(t('auth.login.heading')) ?></h1>
  <p class="muted"><?= e(t('auth.login.lead')) ?></p>
  <?php view('partials/social-buttons', ['intent' => 'login']); ?>
  <form class="form" method="post" action="/handlers/login" novalidate>
    <?= csrf_field() ?>
    <?php
      view('partials/field', ['name' => 'email', 'label' => t('auth.login.email'), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'username']);
      view('partials/field', ['name' => 'password', 'label' => t('auth.login.password'), 'type' => 'password', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'current-password']);
    ?>
    <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.login.submit')) ?></button>
  </form>
  <p class="auth__links"><a href="/forgot-password"><?= e(t('auth.login.forgot')) ?></a>
    <span><?= e(t('auth.login.no_account')) ?> <a href="/register"><?= e(t('auth.login.register')) ?></a></span></p>
  <p class="field__hint"><?= e(t('auth.login.children')) ?></p>
<?php });
