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

if (($_GET['with'] ?? '') === 'phone') {
    [$perr, $pold] = form_state('login-phone');
    $sentTo = $_SESSION['login_phone'] ?? null;
    if (isset($_GET['change'])) {
        unset($_SESSION['login_phone']);
        $sentTo = null;
    }
    auth_page(['key' => 'login-phone', 'title' => t('auth.phone.login_title') . ' | IQSkool', 'description' => t('auth.login.meta')], function () use ($perr, $pold, $sentTo): void { ?>
  <h1><?= e(t('auth.phone.login_title')) ?></h1>
  <p class="muted"><?= e(t('auth.phone.login_lead')) ?></p>
  <?php if ($sentTo): ?>
    <p role="status"><?= e(t('auth.phone.login_sent', ['phone' => phone_mask($sentTo)])) ?></p>
    <form class="form" method="post" action="/handlers/login-phone" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="verify">
      <?php view('partials/field', ['name' => 'code', 'label' => t('auth.phone.code'), 'type' => 'text', 'errors' => $perr, 'old' => [], 'required' => true, 'autocomplete' => 'one-time-code']); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.login.submit')) ?></button></form>
    <p class="auth__links"><a href="/login?with=phone&amp;change=1"><?= e(t('auth.phone.change')) ?></a></p>
  <?php else: ?>
    <form class="form" method="post" action="/handlers/login-phone"><?= csrf_field() ?><?= bot_fields('login-phone') ?><input type="hidden" name="action" value="start">
      <?php view('partials/field', ['name' => 'phone', 'label' => t('auth.phone.number'), 'type' => 'tel', 'errors' => $perr, 'old' => $pold, 'required' => true, 'autocomplete' => 'tel']); ?>
      <p class="field__hint"><?= e(t('auth.phone.number_hint')) ?></p>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.phone.send')) ?></button></form>
  <?php endif; ?>
  <p class="auth__links"><a href="/login"><?= e(t('auth.phone.login_email')) ?></a></p>
<?php });
    return;
}

auth_page(['key' => 'login', 'title' => t('auth.login.title') . ' | IQSkool', 'description' => t('auth.login.meta')], function () use ($errors, $old): void { ?>
  <h1><?= e(t('auth.login.heading')) ?></h1>
  <p class="muted"><?= e(t('auth.login.lead')) ?></p>
  <?php view('partials/social-buttons', ['intent' => 'login']); ?>
  <form class="form" method="post" action="/handlers/login" novalidate>
    <?= csrf_field() ?><?= bot_fields('login') ?>
    <?php
      view('partials/field', ['name' => 'email', 'label' => t('auth.login.email'), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'username']);
      view('partials/field', ['name' => 'password', 'label' => t('auth.login.password'), 'type' => 'password', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'current-password']);
    ?>
    <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.login.submit')) ?></button>
  </form>
  <p class="auth__links"><a href="/login?with=phone"><?= e(t('auth.phone.login_with')) ?></a></p>
  <p class="auth__links"><a href="/forgot-password"><?= e(t('auth.login.forgot')) ?></a>
    <span><?= e(t('auth.login.no_account')) ?> <a href="/register"><?= e(t('auth.login.register')) ?></a></span></p>
  <p class="field__hint"><?= e(t('auth.login.children')) ?></p>
  <?php if (dev_hub_enabled()): /* developers only: a quiet link to /dev (demo accounts, quick info); not in production */ ?><p class="auth__dev"><a href="/dev" rel="nofollow"><?= e(t('dev.link')) ?></a></p><?php endif; ?>
<?php });
