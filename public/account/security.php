<?php
/**
 * IQSkool — account security (/account/security): linked Google / Facebook / LinkedIn sign-in (link and unlink),
 * password reset link, two-step verification status. Roles: all signed-in adults · Step 0.7–0.8 · docs/auth-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/security', function (array $user): void {
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t('auth.security.child_note')) . '</p></section>';
        return;
    }
    $linked = array_column(oauth_identities($user['id']), null, 'provider');
    $providers = array_filter(oauth_providers(), fn ($k) => $k !== 'devmock' || config('app.env') === 'local', ARRAY_FILTER_USE_KEY);
    $factor = auth_mfa_factor($user['id']); ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('auth.security.connected')) ?></h2>
    <p class="muted"><?= e(t('auth.security.connected_lead')) ?></p>
    <?php if ($user['is_staff']): ?><p class="alert"><?= e(t('auth.security.staff_note')) ?></p>
    <?php elseif ($providers === []): ?><p class="muted"><?= e(t('auth.security.none_configured')) ?></p>
    <?php else: ?>
      <ul class="list-plain">
        <?php foreach ($providers as $code => $p): $l = $linked[$code] ?? null; ?>
          <li class="row-card">
            <span><?= icon($code) ?> <strong><?= e($p['label']) ?></strong>
              <?php if ($l): ?><br><small class="muted"><?= e((string) $l['email']) ?> · <?= e(t('auth.security.linked_on', ['date' => format_date($l['created_at'])])) ?><?= $l['last_login_at'] ? ' · ' . e(t('auth.security.last_used', ['date' => format_date($l['last_login_at'])])) : '' ?></small><?php endif; ?></span>
            <?php if ($l): ?>
              <form method="post" action="/handlers/social-unlink"><?= csrf_field() ?><input type="hidden" name="provider" value="<?= e($code) ?>">
                <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('auth.security.unlink')) ?></button></form>
            <?php else: ?>
              <a class="btn btn--secondary btn--sm" href="/auth/oauth?provider=<?= e($code) ?>&amp;intent=link"><?= e(t('auth.security.link', ['provider' => $p['label']])) ?></a>
            <?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('auth.security.password')) ?></h2>
    <p class="muted"><?= e(t('auth.security.password_lead')) ?></p>
    <form method="post" action="/handlers/forgot-password"><?= csrf_field() ?><input type="hidden" name="email" value="<?= e($user['email']) ?>">
      <button class="btn btn--secondary" type="submit"><?= e(t('auth.security.password_reset')) ?></button></form>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('auth.security.twofa')) ?></h2>
    <p><?= icon($factor ? 'shield' : 'alert') ?> <?= e(t($factor ? 'auth.security.twofa_on' : 'auth.security.twofa_off')) ?></p>
    <p class="muted"><?= e(t('account.twofa_lead')) ?></p>
    <?php $pending = $_SESSION['acct_mfa_secret'] ?? null; ?>
    <?php if ($user['is_staff']): ?><p class="muted"><?= e(t('account.twofa_staff')) ?></p>
    <?php elseif (!$factor && is_string($pending)): ?>
      <p><?= e(t('account.twofa_key')) ?></p><p><code class="secret-key"><?= e(trim(chunk_split($pending, 4, ' '))) ?></code></p>
      <p class="muted"><small><?= e(t('account.twofa_uri')) ?> <code><?= e('otpauth://totp/IQSkool:' . rawurlencode($user['email']) . '?secret=' . $pending . '&issuer=IQSkool') ?></code></small></p>
      <form class="form form--inline" method="post" action="/handlers/account-2fa-setup"><?= csrf_field() ?>
        <div class="field"><label for="tfa-code"><?= e(t('account.twofa_code')) ?></label><input id="tfa-code" name="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required></div>
        <div class="form-actions"><button class="btn btn--primary" type="submit" name="action" value="confirm"><?= e(t('account.twofa_confirm')) ?></button></div></form>
    <?php elseif (!$factor): ?>
      <form method="post" action="/handlers/account-2fa-setup" class="form-actions"><?= csrf_field() ?><button class="btn btn--primary" type="submit" name="action" value="start"><?= e(t('account.twofa_start')) ?></button></form>
    <?php else: ?>
      <form class="form form--inline" method="post" action="/handlers/account-2fa-setup"><?= csrf_field() ?>
        <div class="field"><label for="tfa-off"><?= e(t('account.twofa_code')) ?></label><input id="tfa-off" name="code" inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" required></div>
        <div class="form-actions"><button class="btn btn--ghost" type="submit" name="action" value="disable"><?= e(t('account.twofa_disable')) ?></button></div></form>
    <?php endif; ?>
  </section>
  <?php $phone = auth_phone_of($user['id']); ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('auth.phone.number')) ?></h2>
    <p><?= icon($phone ? 'check' : 'device') ?> <?= e($phone ? t('auth.phone.current', ['phone' => phone_mask($phone)]) : t('auth.phone.verify_lead')) ?></p>
    <a class="btn btn--secondary" href="/verify-phone"><?= e($phone ? t('auth.phone.change') : t('auth.phone.verify_title')) ?></a>
  </section>
<?php });
