<?php
/**
 * IQSkool — verify a phone number (/verify-phone): adults enter their number, get a 6-digit code by SMS and confirm
 * it. The number is stored encrypted with a lookup hash. Posts to /handlers/verify-phone.
 * Roles: signed-in adults · Step 0.7 · docs/auth-guide.md §6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$user = require_login();
if (!empty($user['is_child'])) {
    redirect(auth_home_path());
}
csrf_token();
[$errors, $old] = form_state('verify-phone');
$pending = $_SESSION['phone_pending'] ?? null;
$current = auth_phone_of($user['id']);

auth_page(['key' => 'verify-phone', 'title' => t('auth.phone.verify_title') . ' | IQSkool', 'description' => t('auth.phone.verify_meta'), 'aside' => 'none'],
    function () use ($errors, $old, $pending, $current): void { ?>
  <h1><?= e(t('auth.phone.verify_title')) ?></h1>
  <p class="muted"><?= e(t('auth.phone.verify_lead')) ?></p>
  <?php if ($current): ?><p class="alert alert--success" role="status"><?= e(t('auth.phone.current', ['phone' => phone_mask($current)])) ?></p><?php endif; ?>
  <?php if ($pending): ?>
    <p><?= e(t('auth.phone.sent', ['phone' => phone_mask($pending)])) ?></p>
    <form class="form" method="post" action="/handlers/verify-phone" autocomplete="off"><?= csrf_field() ?>
      <input type="hidden" name="action" value="confirm">
      <?php view('partials/field', ['name' => 'code', 'label' => t('auth.phone.code'), 'type' => 'text', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'one-time-code']); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.phone.confirm')) ?></button>
    </form>
    <form class="auth__links" method="post" action="/handlers/verify-phone"><?= csrf_field() ?><input type="hidden" name="phone" value="<?= e($pending) ?>">
      <button class="btn btn--ghost" type="submit" name="action" value="start"><?= e(t('auth.phone.resend')) ?></button>
      <button class="btn btn--ghost" type="submit" name="action" value="reset"><?= e(t('auth.phone.change')) ?></button></form>
  <?php else: ?>
    <form class="form" method="post" action="/handlers/verify-phone"><?= csrf_field() ?>
      <input type="hidden" name="action" value="start">
      <?php view('partials/field', ['name' => 'phone', 'label' => t('auth.phone.number'), 'type' => 'tel', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'tel']); ?>
      <p class="field__hint"><?= e(t('auth.phone.number_hint')) ?></p>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.phone.send')) ?></button>
    </form>
  <?php endif; ?>
  <p class="auth__links"><a href="/account/security"><?= e(t('dashboard.security')) ?></a></p>
<?php });
