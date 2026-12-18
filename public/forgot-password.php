<?php
/** IQSkool — request a password reset link (/forgot-password). Posts to /handlers/forgot-password. Roles: public · Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
[$errors, $old] = form_state('forgot');

auth_page(['key' => 'forgot-password', 'title' => t('auth.forgot.title') . ' | IQSkool', 'aside' => 'none'], function () use ($errors, $old): void { ?>
  <h1><?= e(t('auth.forgot.heading')) ?></h1>
  <p class="muted"><?= e(t('auth.forgot.lead')) ?></p>
  <form class="form" method="post" action="/handlers/forgot-password" novalidate>
    <?= csrf_field() ?><?= bot_fields('forgot') ?>
    <?php view('partials/field', ['name' => 'email', 'label' => t('auth.forgot.email'), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']); ?>
    <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.forgot.submit')) ?></button>
  </form>
  <p class="auth__links"><a href="/login"><?= e(t('auth.forgot.back')) ?></a></p>
<?php });
