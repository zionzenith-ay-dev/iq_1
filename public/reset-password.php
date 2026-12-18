<?php
/** IQSkool — choose a new password from the emailed link (/reset-password?token=). Roles: public · Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
$token = (string) ($_GET['token'] ?? '');
[$errors] = form_state('reset');
$valid = auth_find_token('reset_password', $token) !== null;

auth_page(['key' => 'reset-password', 'title' => t('auth.reset.title') . ' | IQSkool', 'aside' => 'none'], function () use ($errors, $token, $valid): void { ?>
  <h1><?= e(t('auth.reset.heading')) ?></h1>
  <?php if (!$valid): ?>
    <div class="alert alert--error"><?= e(t('auth.reset.invalid')) ?></div>
    <p><a class="btn btn--primary" href="/forgot-password"><?= e(t('auth.forgot.submit')) ?></a></p>
  <?php else: ?>
    <form class="form" method="post" action="/handlers/reset-password" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($token) ?>">
      <?php view('partials/field', ['name' => 'password', 'label' => t('auth.reset.password'), 'type' => 'password', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'new-password']); ?>
      <p class="field__hint"><?= e(t('auth.password.hint')) ?></p>
      <?php view('partials/field', ['name' => 'password_confirm', 'label' => t('auth.reset.password_confirm'), 'type' => 'password', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'new-password']); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.reset.submit')) ?></button>
    </form>
  <?php endif; ?>
<?php });
