<?php
/**
 * IQSkool — second step at sign-in (/2fa): enter a TOTP code, or set up an authenticator app the first time.
 * Only reachable after a correct password (session has uid but not mfa_ok). Posts to /handlers/two-factor.
 * Roles: staff, and adults who turned on two-step verification (signed in, 2FA pending) · Steps 0.7, 0.8 · docs/auth-guide.md §5
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

session_boot();
csrf_token();
if (empty($_SESSION['uid'])) {
    redirect('/login');
}
if (!empty($_SESSION['mfa_ok'])) {
    redirect(auth_home_path());
}
[$errors] = form_state('2fa');
$setup = auth_mfa_factor((string) $_SESSION['uid']) === null;
$secret = $uri = '';
if ($setup) {
    $_SESSION['mfa_setup_secret'] ??= totp_base32_encode(random_bytes(20));
    $secret = (string) $_SESSION['mfa_setup_secret'];
    $uri = 'otpauth://totp/' . rawurlencode('IQSkool:' . $_SESSION['email']) . '?secret=' . $secret . '&issuer=IQSkool&digits=6&period=30';
}

auth_page(['key' => '2fa', 'title' => t('auth.twofa.title') . ' | IQSkool', 'aside' => 'none'], function () use ($errors, $setup, $secret, $uri): void { ?>
  <p class="eyebrow"><?= icon('shield') ?> <?= e(t('auth.twofa.title')) ?></p>
  <?php if ($setup): ?>
    <h1><?= e(t('auth.twofa.setup_heading')) ?></h1>
    <p class="muted"><?= e(t('auth.twofa.setup_lead')) ?></p>
    <ol><?php foreach (t_list('auth.twofa.setup_steps') as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ol>
    <p><strong><?= e(t('auth.twofa.secret')) ?></strong></p>
    <p class="code-box"><?= e(implode(' ', str_split($secret, 4))) ?></p>
    <details><summary><?= e(t('auth.twofa.uri')) ?></summary><p class="code-box"><?= e($uri) ?></p></details>
  <?php else: ?>
    <h1><?= e(t('auth.twofa.heading')) ?></h1>
    <p class="muted"><?= e(t('auth.twofa.lead')) ?></p>
  <?php endif; ?>
  <form class="form" method="post" action="/handlers/two-factor" novalidate>
    <?= csrf_field() ?>
    <?php view('partials/field', ['name' => 'code', 'label' => t('auth.twofa.code'), 'type' => 'text', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'one-time-code']); ?>
    <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.twofa.submit')) ?></button>
  </form>
  <form method="post" action="/handlers/logout" class="auth__links"><?= csrf_field() ?><button class="btn btn--ghost" type="submit"><?= e(t('auth.twofa.cancel')) ?></button></form>
<?php });
