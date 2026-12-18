<?php
/**
 * IQSkool — child sign-in (/child-login): on a guardian-trusted device, the child taps their profile, then enters
 * their PIN or taps their pictures. Untrusted devices see how a parent sets it up. Posts to /handlers/child-login.
 * Roles: public (trusted device) · Step 0.7b · docs/auth-guide.md §1, §4 · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
$device = device_current();
$profiles = $device ? child_profiles_for_device($device) : [];
$chosen = null;
foreach ($profiles as $p) {
    if ($p['id'] === ($_GET['child'] ?? '')) {
        $chosen = $p;
    }
}
[$errors] = form_state('child-login');

auth_page(['key' => 'child-login', 'title' => t('child.login_title') . ' | IQSkool', 'description' => t('child.login_meta'), 'aside' => 'none'],
    function () use ($device, $profiles, $chosen, $errors): void { ?>
  <div class="child-hero">
  <?php if ($device === null): ?>
    <p class="profile-card__avatar" aria-hidden="true">🔒</p>
    <h1><?= e(t('child.no_device')) ?></h1>
    <p class="muted"><?= e(t('child.no_device_lead')) ?></p>
    <p><a class="btn btn--primary btn--lg" href="/login"><?= e(t('child.no_device_cta')) ?></a></p>
  <?php elseif ($chosen === null): ?>
    <h1><?= e(t('child.login_title')) ?></h1>
    <p class="muted"><?= e(t('child.pick_lead')) ?></p>
    <?php if ($profiles === []): ?><p class="alert"><?= e(t('child.no_children')) ?></p><?php endif; ?>
    <div class="profile-picker">
      <?php foreach ($profiles as $p): ?>
        <a class="profile-card" href="/child-login?child=<?= e($p['id']) ?>"><span class="profile-card__avatar" aria-hidden="true"><?= child_avatar($p) ?></span><?= e($p['display_name']) ?></a>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <span class="profile-card__avatar" aria-hidden="true"><?= child_avatar($chosen) ?></span>
    <h1><?= e($chosen['method'] === 'pin' ? t('child.pin_title', ['name' => $chosen['display_name']])
        : t('child.picture_title', ['name' => $chosen['display_name'], 'n' => config('auth.child.picture_length')])) ?></h1>
    <?php if (!empty($errors['secret'])): ?><div class="alert alert--error" role="alert"><?= e($errors['secret']) ?></div><?php endif; ?>
    <form class="form" method="post" action="/handlers/child-login" autocomplete="off">
      <?= csrf_field() ?>
      <input type="hidden" name="child" value="<?= e($chosen['id']) ?>">
      <?php view('partials/child-secret', ['show' => $chosen['method'], 'errors' => [], 'big' => true]); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('child.go')) ?></button>
    </form>
    <p><a href="/child-login"><?= e(t('child.not_me')) ?></a></p>
  <?php endif; ?>
  <p class="field__hint"><?= e(t('child.older')) ?> <a href="/login"><?= e(t('auth.login.submit')) ?></a></p>
  </div>
<?php });
