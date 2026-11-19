<?php
/**
 * IQSkool — class sign-in (/class-login): learners type their class code, tap their name, then tap their picture
 * password. Works on any school device (no device trust needed: the class code is the context). Posts to
 * /handlers/class-login. Roles: public · Step 0.7 · docs/auth-guide.md §4 · SG-01
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();
$class = isset($_SESSION['class_login']) ? class_by_code((string) $_SESSION['class_login']) : null;
if (isset($_GET['reset'])) {
    unset($_SESSION['class_login']);
    $class = null;
}
$roster = $class ? class_login_roster($class) : [];
$chosen = null;
foreach ($roster as $p) {
    if ($p['id'] === ($_GET['learner'] ?? '')) {
        $chosen = $p;
    }
}
[$errors, $old] = form_state('class-login');

auth_page(['key' => 'class-login', 'title' => t('classroom.login_title') . ' | IQSkool', 'description' => t('classroom.login_meta'), 'aside' => 'none'],
    function () use ($class, $roster, $chosen, $errors, $old): void { ?>
  <div class="child-hero">
  <?php if ($class === null): ?>
    <p class="profile-card__avatar" aria-hidden="true">🏫</p>
    <h1><?= e(t('classroom.login_title')) ?></h1><p class="muted"><?= e(t('classroom.login_lead')) ?></p>
    <form class="form" method="post" action="/handlers/class-login" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="step" value="code">
      <?php view('partials/field', ['name' => 'code', 'label' => t('classroom.code_label'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('classroom.next')) ?></button></form>
  <?php elseif ($chosen === null): ?>
    <h1><?= e(t('classroom.pick_name')) ?></h1><p class="muted"><?= e(t('classroom.class_of', ['name' => $class['name']])) ?></p>
    <div class="profile-picker">
      <?php foreach ($roster as $p): ?><a class="profile-card" href="/class-login?learner=<?= e($p['id']) ?>"><span class="profile-card__avatar" aria-hidden="true"><?= child_avatar($p) ?></span><?= e($p['display_name']) ?></a><?php endforeach; ?>
    </div>
    <p><a href="/class-login?reset=1"><?= e(t('classroom.other_code')) ?></a></p>
  <?php else: ?>
    <span class="profile-card__avatar" aria-hidden="true"><?= child_avatar($chosen) ?></span>
    <h1><?= e(t('classroom.pictures_title', ['name' => $chosen['display_name'], 'n' => config('auth.child.picture_length')])) ?></h1>
    <?php if (!empty($errors['secret'])): ?><div class="alert alert--error" role="alert"><?= e($errors['secret']) ?></div><?php endif; ?>
    <form class="form" method="post" action="/handlers/class-login" autocomplete="off"><?= csrf_field() ?>
      <input type="hidden" name="step" value="pictures"><input type="hidden" name="learner" value="<?= e($chosen['id']) ?>">
      <?php view('partials/child-secret', ['show' => 'picture', 'errors' => [], 'big' => true]); ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('classroom.go')) ?></button></form>
    <p><a href="/class-login"><?= e(t('classroom.not_me')) ?></a></p>
  <?php endif; ?>
  <p class="field__hint"><?= e(t('classroom.family')) ?> <a href="/child-login"><?= e(t('child.login_title')) ?></a></p>
  </div>
<?php });
