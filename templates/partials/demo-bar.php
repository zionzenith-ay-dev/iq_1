<?php
/**
 * IQSkool — DEMO role buttons, for developers only (local and staging; never in production). One click signs in as the
 * demo student, parent, tutor, teacher, school or admin, with the same session and permissions as a real sign-in.
 * Shown on the developer hub (/dev) and, as a slim bar, only in sessions that were started by a demo sign-in.
 * Vars: $variant ('panel' on /dev, 'bar' at the top of every dashboard), $current (email signed in, or '')
 */
declare(strict_types=1);
$variant ??= 'bar';
if (!dev_access_ok() || ($variant === 'bar' && empty($_SESSION['demo_session']))) {
    return;
}
$current ??= '';
?>
<?php $roleNow = array_search($current, DEMO_QUICK_ROLES, true); ?>
<?php if ($variant === 'bar'): /* inside the app: one slim line that opens to the role buttons */ ?>
<details class="demo-bar">
  <summary><strong><?= e(t('auth.demo.quick_title')) ?></strong> <span class="muted"><?= e($roleNow !== false ? t('auth.demo.bar_as', ['role' => t('auth.demo.roles.' . $roleNow)]) : t('auth.demo.bar_lead')) ?></span></summary>
<?php else: ?>
<section class="demo-panel" aria-labelledby="demo-panel-title">
  <p class="demo-panel__title" id="demo-panel-title"><strong><?= e(t('auth.demo.quick_title')) ?></strong> <span class="muted"><?= e(t('auth.demo.quick_lead')) ?></span></p>
<?php endif; ?>
  <ul class="demo-<?= e($variant) ?>__list">
    <?php foreach (DEMO_QUICK_ROLES as $role => $email): $on = $email === $current; ?>
      <li><form method="post" action="/dev/login"><?= csrf_field() ?><input type="hidden" name="kind" value="user"><input type="hidden" name="id" value="<?= e($email) ?>"><input type="hidden" name="role" value="<?= e($role) ?>">
        <button class="btn btn--sm <?= $on ? 'btn--primary' : 'btn--secondary' ?>" type="submit"<?= $on ? ' aria-current="true"' : '' ?>><?= e(t('auth.demo.roles.' . $role)) ?></button></form></li>
    <?php endforeach; ?>
    <li><a class="btn btn--ghost btn--sm" href="/dev/login"><?= e(t('auth.demo.all')) ?></a></li>
  </ul>
<?= $variant === 'bar' ? '</details>' : '</section>' ?>
