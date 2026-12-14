<?php
/**
 * IQSkool — Q-fit Academy club registration (/q-fit-academy/register): separate from IQSkool account sign-up. A parent
 * or guardian picks one of the two physical locations (Akobo or University of Ibadan — ?location= preselects it) and a
 * track (chess, taekwondo or both), then gives the child's name, date of birth and experience and their own contact
 * details, and consents. Posts to /handlers/qfit-register, which stores a qf_registrations row; the page then shows the
 * reference. No payment is taken.
 * Roles: public · Copy: lang/en/marketing.php (qfit.register) · Data: qf_registrations (migration 242)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

csrf_token();   // start the session before any output (the form needs a CSRF token)
[$errors, $old] = form_state('qfit_register');
$done = $_SESSION['qfit_registration'] ?? null;
unset($_SESSION['qfit_registration']);
$locations = qfit_locations();
if (!isset($old['location']) && isset($locations[(string) ($_GET['location'] ?? '')])) {
    $old['location'] = (string) $_GET['location'];
}
$r = 'marketing.qfit.register';
public_page(['key' => 'qfit-register', 'title' => t("$r.meta.title"), 'description' => t("$r.meta.description")], function () use ($errors, $old, $done, $locations, $r): void {
    $f = "$r.fields"; ?>
<section class="qfit-subhero qfit-subhero--register"><div class="container">
  <p class="eyebrow"><a href="/q-fit-academy"><?= icon('belt') ?> Q-fit Academy</a> › <?= e(t("$r.eyebrow")) ?></p>
  <h1><?= e(t("$r.title")) ?></h1>
  <p class="lead"><?= e(t("$r.lead")) ?></p>
</div></section>
<section class="section"><div class="container qfit-register">
  <?php if (is_array($done)): ?>
    <div class="card qfit-done" role="status">
      <span class="qfit-done__icon" aria-hidden="true"><?= icon('check') ?></span>
      <h2><?= e(t("$r.done_title")) ?></h2>
      <p><?= e(t("$r.done_text", ['ref' => (string) $done['ref'], 'location' => (string) ($locations[$done['location']]['name'] ?? '')])) ?></p>
      <p class="qfit-done__ref"><?= e((string) $done['ref']) ?></p>
      <a class="btn btn--secondary" href="/q-fit-academy"><?= icon('belt') ?> Q-fit Academy</a>
    </div>
  <?php endif; ?>
  <form class="form qfit-form card" method="post" action="/handlers/qfit-register" novalidate>
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <p class="qfit-form__note"><?= icon('info') ?><span><?= e(t("$r.note")) ?> <a href="<?= feature_on('auth.registration') ? '/register' : '/contact?topic=waitlist' ?>"><?= e(t("$r.signup")) ?></a></span></p>
    <fieldset class="choice-cards<?= isset($errors['location']) ? ' field--error' : '' ?>"<?= isset($errors['location']) ? ' aria-describedby="err-location"' : '' ?>>
      <legend><?= e(t("$r.location_legend")) ?></legend>
      <?php foreach ($locations as $code => $loc): ?>
        <label class="choice-card"><input type="radio" name="location" value="<?= e($code) ?>"<?= ($old['location'] ?? '') === $code ? ' checked' : '' ?> required><span><?= icon('pin') ?><strong><?= e($loc['name']) ?></strong><small><?= e($loc['area']) ?></small></span></label>
      <?php endforeach; ?>
      <?php if (isset($errors['location'])): ?><p class="field__error" id="err-location"><?= e($errors['location']) ?></p><?php endif; ?>
    </fieldset>
    <fieldset class="choice-cards choice-cards--3<?= isset($errors['programme']) ? ' field--error' : '' ?>"<?= isset($errors['programme']) ? ' aria-describedby="err-programme"' : '' ?>>
      <legend><?= e(t("$r.programme_legend")) ?></legend>
      <?php foreach (t_list("$r.programme") as $code => $label): ?>
        <label class="choice-card"><input type="radio" name="programme" value="<?= e($code) ?>"<?= ($old['programme'] ?? '') === $code ? ' checked' : '' ?> required><span><?= icon(['chess' => 'chess', 'taekwondo' => 'belt', 'both' => 'star'][$code]) ?><strong><?= e($label) ?></strong></span></label>
      <?php endforeach; ?>
      <?php if (isset($errors['programme'])): ?><p class="field__error" id="err-programme"><?= e($errors['programme']) ?></p><?php endif; ?>
    </fieldset>
    <h2 class="qfit-form__title"><?= e(t("$r.child_title")) ?></h2>
    <div class="form-grid">
      <?php
        view('partials/field', ['name' => 'child_name', 'label' => t("$f.child_name"), 'errors' => $errors, 'old' => $old, 'required' => true]);
        view('partials/field', ['name' => 'child_dob', 'label' => t("$f.child_dob"), 'type' => 'date', 'errors' => $errors, 'old' => $old, 'required' => true,
            'hint' => t("$r.age_hint", ['min' => (string) config('qfit.min_age'), 'max' => (string) config('qfit.max_age')])]);
      ?>
    </div>
    <?php view('partials/field', ['name' => 'experience', 'label' => t("$f.experience"), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true, 'options' => t_list("$r.experience")]); ?>
    <h2 class="qfit-form__title"><?= e(t("$r.guardian_title")) ?></h2>
    <div class="form-grid">
      <?php
        view('partials/field', ['name' => 'guardian_name', 'label' => t("$f.guardian_name"), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']);
        view('partials/field', ['name' => 'guardian_phone', 'label' => t("$f.guardian_phone"), 'type' => 'tel', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'tel']);
      ?>
    </div>
    <?php
      view('partials/field', ['name' => 'guardian_email', 'label' => t("$f.guardian_email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']);
      view('partials/field', ['name' => 'preferred_days', 'label' => t("$f.preferred_days"), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'options' => t_list("$r.days")]);
      view('partials/field', ['name' => 'notes', 'label' => t("$f.notes"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]);
      view('partials/form-field', ['name' => 'consent', 'label' => t("$r.consent"), 'type' => 'checkbox', 'errors' => $errors, 'old' => $old, 'required' => true]);
    ?>
    <button class="btn btn--primary btn--lg" type="submit"><?= e(t("$r.submit")) ?></button>
  </form>
</div></section>
<?php });
