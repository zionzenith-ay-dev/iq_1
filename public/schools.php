<?php
/**
 * IQSkool — EdNet Lab schools page (/schools): the audience page (partials/audience) and the school demo request
 * form (posts to /handlers/school-demo-request).
 * Roles: public · Step 0.6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();   // start the session before any output (forms need a CSRF token)
[$errors, $old] = form_state('school_demo');
public_page(['key' => 'schools', 'title' => t('marketing.schools.meta.title'), 'description' => t('marketing.schools.meta.description')], function () use ($errors, $old): void {
    view('partials/audience', ['key' => 'schools', 'ctaUrl' => '#demo']);
    $f = 'marketing.contact.fields'; ?>
<section class="section" id="demo"><div class="container">
  <h2><?= e(t('marketing.schools.form_title')) ?></h2>
  <form class="form" method="post" action="/handlers/school-demo-request" novalidate>
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <?php
      view('partials/field', ['name' => 'name', 'label' => t("$f.name"), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']);
      view('partials/field', ['name' => 'email', 'label' => t("$f.email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']);
      view('partials/field', ['name' => 'phone', 'label' => t("$f.phone"), 'type' => 'tel', 'errors' => $errors, 'old' => $old, 'autocomplete' => 'tel']);
      view('partials/field', ['name' => 'organisation', 'label' => t("$f.organisation"), 'errors' => $errors, 'old' => $old, 'required' => true]);
      view('partials/field', ['name' => 'role', 'label' => t("$f.role"), 'errors' => $errors, 'old' => $old, 'required' => true]);
      view('partials/field', ['name' => 'learners_count', 'label' => t("$f.learners"), 'type' => 'number', 'errors' => $errors, 'old' => $old]);
      view('partials/field', ['name' => 'message', 'label' => t("$f.message"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]);
    ?>
    <button class="btn btn--primary btn--lg" type="submit"><?= e(t('common.actions.request_demo')) ?></button>
  </form>
</div></section>
<?php });
