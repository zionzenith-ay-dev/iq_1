<?php
/**
 * IQSkool — confirm an email address (/verify-email). ?token= verifies (single use, 24 h); ?sent=1 shows
 * "check your inbox" with a resend form (posts to /handlers/verify-email).
 * Roles: public · Step 0.7 · docs/auth-guide.md §2
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
if (isset($_GET['token'])) {
    $status = auth_verify_email((string) $_GET['token']);
    if ($status === 'active') {
        flash('success', t('auth.verify.success'));
        redirect('/login');
    }
    if ($status === 'pending_consent') {
        flash('success', t('auth.verify.success_consent'));
        redirect('/login');
    }
    flash('error', t('auth.verify.invalid'));
    redirect('/verify-email');
}
[$errors, $old] = form_state('verify');
$old['email'] ??= $_SESSION['verify_email_hint'] ?? '';

auth_page(['key' => 'verify-email', 'title' => t('auth.verify.title') . ' | IQSkool', 'aside' => 'none'], function () use ($errors, $old): void { ?>
  <p class="eyebrow"><?= icon('inbox') ?></p>
  <h1><?= e(t('auth.verify.heading')) ?></h1>
  <p class="lead"><?= e(isset($_GET['sent']) ? t('auth.register.check_email') : t('auth.verify.lead')) ?></p>
  <p class="field__hint"><?= e(t('auth.register.check_guardian')) ?></p>
  <form class="form" method="post" action="/handlers/verify-email" novalidate>
    <?= csrf_field() ?>
    <?php view('partials/field', ['name' => 'email', 'label' => t('auth.verify.resend_email'), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']); ?>
    <button class="btn btn--secondary" type="submit"><?= e(t('auth.verify.resend')) ?></button>
  </form>
  <?php if (config('app.env') === 'local'): ?><p class="field__hint"><?= e(t('auth.verify.mailpit')) ?></p><?php endif; ?>
  <p class="auth__links"><a href="/login"><?= e(t('auth.forgot.back')) ?></a></p>
<?php });
