<?php
/**
 * IQSkool — a guardian adds a child (/children/add) or changes a child's sign-in (/children/add?id=…).
 * Children get a PIN or picture password for trusted family devices; adding the child records the guardian's consent.
 * Posts to /handlers/add-child. Roles: parent · Step 0.7b · docs/auth-guide.md · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/children/add', function (array $user): void {
    if (!isset($_GET['id']) && !auth_email_confirmed($user)) {   // a child's account needs a confirmed parent email ?>
      <section class="panel"><h2 class="panel__title"><?= e(t('child.confirm_first_title')) ?></h2><p><?= e(t('child.confirm_first', ['email' => $user['email']])) ?></p>
        <form method="post" action="/handlers/verify-email"><?= csrf_field() ?><input type="hidden" name="email" value="<?= e((string) $user['email']) ?>"><input type="hidden" name="back" value="/children/add">
          <button class="btn btn--primary" type="submit"><?= e(t('auth.verify.banner_resend')) ?></button></form></section>
      <?php return;
    }
    [$errors, $old] = form_state('add-child');
    $child = isset($_GET['id']) ? child_for_guardian($user['id'], (string) $_GET['id']) : null;
    $old['method'] ??= $child['login_method'] ?? 'pin';
    $years = ['' => t('auth.register.choose')];
    for ($y = (int) gmdate('Y') - 5; $y >= (int) gmdate('Y') - 17; $y--) { $years[$y] = (string) $y; }
    $months = ['' => t('auth.register.choose')] + array_slice(t_list('auth.register.months'), 1, 12, true);
    ?>
  <section class="panel">
    <h2 class="panel__title"><?= e($child ? t('child.change_title', ['name' => $child['display_name']]) : t('child.add_title')) ?></h2>
    <p class="muted"><?= e(t('child.add_lead')) ?></p>
    <form class="form" method="post" action="/handlers/add-child" novalidate data-method-form>
      <?= csrf_field() ?>
      <?php if ($child): ?>
        <input type="hidden" name="learner_id" value="<?= e($child['id']) ?>">
      <?php else: ?>
        <?php view('partials/field', ['name' => 'name', 'label' => t('child.name'), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'off']); ?>
        <p class="field__hint"><?= e(t('child.name_hint')) ?></p>
        <div class="field-row">
          <?php view('partials/field', ['name' => 'birth_month', 'label' => t('child.birth_month'), 'type' => 'select', 'options' => $months, 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
          <?php view('partials/field', ['name' => 'birth_year', 'label' => t('child.birth_year'), 'type' => 'select', 'options' => $years, 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        </div>
      <?php endif; ?>
      <fieldset class="role-picker">
        <legend><?= e(t('child.method')) ?></legend>
        <?php foreach (['pin', 'picture'] as $m): ?>
          <label class="role-option"><input type="radio" name="method" value="<?= e($m) ?>"<?= $old['method'] === $m ? ' checked' : '' ?>>
            <span><strong><?= e(t("child.method_$m")) ?></strong><small><?= e(t("child.method_{$m}_hint")) ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
      <?php view('partials/child-secret', ['show' => 'both', 'errors' => $errors, 'big' => false]); ?>
      <?php if (!$child): ?>
        <label class="check"><input type="checkbox" name="consent" value="1"><span><?= e(t('child.consent')) ?>
          <a href="/legal/terms" target="_blank" rel="noopener">Terms</a> · <a href="/legal/children-privacy" target="_blank" rel="noopener">Children’s privacy</a></span></label>
        <?php if (!empty($errors['consent'])): ?><p class="field__error"><?= e($errors['consent']) ?></p><?php endif; ?>
      <?php endif; ?>
      <button class="btn btn--primary btn--lg" type="submit"><?= e(t($child ? 'child.submit_change' : 'child.submit_add')) ?></button>
    </form>
  </section>
<?php });
