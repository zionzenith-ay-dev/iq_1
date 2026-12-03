<?php
/**
 * Registration fields shared by /register and /auth/social-complete.
 * Vars: $errors, $old, $roles, $social (true = no name/email/password fields; the provider supplied them)
 * Kept short for sign-up: who you are, name, email and one password (with Show). Students add their birth month and
 * year, and a guardian's email when under 18; schools and clubs add their name.
 */
declare(strict_types=1);
$r = 'auth.register';
$years = ['' => t("$r.choose")];
for ($y = (int) gmdate('Y') - 13; $y >= (int) gmdate('Y') - 19; $y--) { $years[$y] = (string) $y; }
$months = ['' => t("$r.choose")] + array_slice(t_list("$r.months"), 1, 12, true);
?>
<fieldset class="role-picker role-picker--compact">
  <legend><?= e(t("$r.role")) ?></legend>
  <?php foreach ($roles as $role): ?>
    <label class="role-option">
      <input type="radio" name="role" value="<?= e($role) ?>"<?= ($old['role'] ?? '') === $role ? ' checked' : '' ?>>
      <span><strong><?= e(t("$r.roles.$role.label")) ?></strong><small><?= e(t("$r.roles.$role.hint")) ?></small></span>
    </label>
  <?php endforeach; ?>
  <?php if (!empty($errors['role'])): ?><p class="field__error"><?= e($errors['role']) ?></p><?php endif; ?>
</fieldset>
<?php if (!$social): ?>
  <?php view('partials/field', ['name' => 'name', 'label' => t("$r.name"), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']); ?>
  <?php view('partials/field', ['name' => 'email', 'label' => t("$r.email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']); ?>
<?php endif; ?>
<div class="role-fields" data-for-roles="school club">
  <?php view('partials/field', ['name' => 'organisation', 'label' => t("$r.organisation"), 'errors' => $errors, 'old' => $old, 'autocomplete' => 'organization']); ?>
</div>
<div class="role-fields" data-for-roles="student">
  <div class="field-row">
    <?php view('partials/field', ['name' => 'birth_month', 'label' => t("$r.birth_month"), 'type' => 'select', 'options' => $months, 'errors' => $errors, 'old' => $old]); ?>
    <?php view('partials/field', ['name' => 'birth_year', 'label' => t("$r.birth_year"), 'type' => 'select', 'options' => $years, 'errors' => $errors, 'old' => $old]); ?>
  </div>
  <?php view('partials/field', ['name' => 'guardian_email', 'label' => t("$r.guardian_email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'autocomplete' => 'off']); ?>
  <p class="field__hint"><?= e(t("$r.guardian_hint")) ?></p>
</div>
<?php if (!$social): ?>
  <?php view('partials/field', ['name' => 'password', 'label' => t("$r.password"), 'type' => 'password', 'errors' => $errors, 'old' => [], 'required' => true, 'autocomplete' => 'new-password', 'hint' => t('auth.password.hint')]); ?>
<?php endif; ?>
<?php /* Click-to-agree: pressing "Create account" accepts the terms (recorded as terms_accepted_at); no extra box to tick. */ ?>
<input type="hidden" name="terms" value="1">
<p class="field__hint register__terms"><?= e(t("$r.terms_click")) ?> <a href="/legal/terms" target="_blank" rel="noopener"><?= e(t("$r.terms_link")) ?></a> · <a href="/legal/privacy" target="_blank" rel="noopener"><?= e(t("$r.privacy_link")) ?></a></p>
<?php if (!empty($errors['terms'])): ?><p class="field__error"><?= e($errors['terms']) ?></p><?php endif; ?>
