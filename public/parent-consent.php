<?php
/**
 * IQSkool — guardian approves a teenager's self-registered account (/parent-consent?token=). Explains what IQSkool
 * does, records consent (cns_consents, method guardian_email_link) and creates or confirms the parent account.
 * Posts to /handlers/parent-consent. Roles: public (token holder) · Step 0.7 · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
$raw = (string) ($_GET['token'] ?? '');
$token = auth_find_token('guardian_consent', $raw);
$child = $token ? (auth_find_user($token['user_id'])['display_name'] ?? '') : '';
$existing = $token ? auth_find_user_by_email($token['email']) !== null : false;
[$errors, $old] = form_state('consent');

auth_page(['key' => 'parent-consent', 'title' => t('auth.consent.title') . ' | IQSkool', 'aside' => 'none'],
    function () use ($token, $raw, $child, $existing, $errors, $old): void { ?>
  <?php if ($token === null): ?>
    <h1><?= e(t('auth.consent.title')) ?></h1>
    <div class="alert alert--error"><?= e(t('auth.consent.invalid')) ?></div>
  <?php else: ?>
    <p class="eyebrow"><?= icon('shield') ?> <?= e(t('auth.consent.title')) ?></p>
    <h1><?= e(t('auth.consent.heading', ['child' => $child])) ?></h1>
    <p class="lead"><?= e(t('auth.consent.lead', ['child' => $child])) ?></p>
    <ul class="auth__points"><?php foreach (t_list('auth.consent.points') as $p): ?><li><?= icon('check') ?><span><?= e($p) ?></span></li><?php endforeach; ?></ul>
    <form class="form" method="post" action="/handlers/parent-consent" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="token" value="<?= e($raw) ?>">
      <p><strong><?= e(t($existing ? 'auth.consent.existing_account' : 'auth.consent.new_account', ['child' => $child])) ?></strong></p>
      <p class="muted"><?= e($token['email']) ?></p>
      <?php if (!$existing) {
          view('partials/field', ['name' => 'name', 'label' => t('auth.consent.name'), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']);
      } ?>
      <?php view('partials/field', ['name' => 'password', 'label' => t('auth.consent.password'), 'type' => 'password', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => $existing ? 'current-password' : 'new-password']); ?>
      <?php if (!$existing): ?><p class="field__hint"><?= e(t('auth.password.hint')) ?></p><?php endif; ?>
      <label class="check"><input type="checkbox" name="consent" value="1"><span><?= e(t('auth.consent.consent')) ?>
        <a href="/legal/terms" target="_blank" rel="noopener">Terms</a> · <a href="/legal/children-privacy" target="_blank" rel="noopener">Children’s privacy</a></span></label>
      <?php if (!empty($errors['consent'])): ?><p class="field__error"><?= e($errors['consent']) ?></p><?php endif; ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('auth.consent.submit')) ?></button>
    </form>
    <p class="field__hint"><?= e(t('auth.consent.decline')) ?></p>
  <?php endif; ?>
<?php });
