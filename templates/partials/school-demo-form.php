<?php
/**
 * School demo request form (posts to /handlers/school-demo-request), shown in the pop-up behind "Request a school demo"
 * on /ednet (PL-069; it used to be a section of its own). Vars: $errors, $old (form state 'school_demo'), $lead?.
 */
declare(strict_types=1);
$f = 'marketing.contact.fields';
?>
<?php if (!empty($lead)): ?><p class="muted"><?= e($lead) ?></p><?php endif; ?>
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
