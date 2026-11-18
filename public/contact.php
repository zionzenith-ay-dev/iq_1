<?php
/**
 * IQSkool — contact page (/contact): waitlist/pilot, partnerships, questions, privacy requests.
 * Form posts to /handlers/contact-submit. ?topic= preselects a topic.
 * Roles: public · Step 0.6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();   // start the session before any output (forms need a CSRF token)
[$errors, $old] = form_state('contact');
$topics = t_list('marketing.contact.topics');
$old['topic'] ??= array_key_exists($_GET['topic'] ?? '', $topics) ? $_GET['topic'] : 'waitlist';

public_page(['key' => 'contact', 'title' => t('marketing.contact.meta.title'), 'description' => t('marketing.contact.meta.description')], function () use ($errors, $old, $topics): void {
    $f = 'marketing.contact.fields'; ?>
<section class="section"><div class="container grid grid--2">
  <div>
    <h1><?= e(t('marketing.contact.title')) ?></h1>
    <p class="lead"><?= e(t('marketing.contact.intro')) ?></p>
    <?php if (!feature_on('site.contact_form')): ?>
      <div class="alert alert--warning"><?= e(t('marketing.contact.disabled')) ?></div>
    <?php else: ?>
    <form class="form" method="post" action="/handlers/contact-submit" novalidate>
      <?= csrf_field() ?>
      <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
      <?php
        view('partials/field', ['name' => 'name', 'label' => t("$f.name"), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']);
        view('partials/field', ['name' => 'email', 'label' => t("$f.email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']);
        view('partials/field', ['name' => 'phone', 'label' => t("$f.phone"), 'type' => 'tel', 'errors' => $errors, 'old' => $old, 'autocomplete' => 'tel']);
        view('partials/field', ['name' => 'topic', 'label' => t("$f.topic"), 'type' => 'select', 'options' => $topics, 'errors' => $errors, 'old' => $old, 'required' => true]);
        view('partials/field', ['name' => 'message', 'label' => t("$f.message"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true]);
      ?>
      <button class="btn btn--primary btn--lg" type="submit"><?= e(t('common.actions.send')) ?></button>
    </form>
    <?php endif; ?>
  </div>
  <aside class="card card--feature">
    <h2 class="card__title"><?= e(t('marketing.contact.other_ways')) ?></h2>
    <p><strong><?= e(t('marketing.contact.email')) ?>:</strong> <a href="mailto:<?= e(config('app.support_email')) ?>"><?= e(config('app.support_email')) ?></a></p>
    <p><strong><?= e(t('marketing.contact.whatsapp')) ?>:</strong> <a href="https://wa.me/<?= e(config('app.whatsapp')) ?>" rel="noopener"><?= e(config('app.support_phone')) ?></a></p>
    <p class="muted"><?= e(t('marketing.contact.hours')) ?></p>
  </aside>
</div></section>
<?php });
