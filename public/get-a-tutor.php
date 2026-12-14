<?php
/**
 * IQSkool — Get a Tutor (/get-a-tutor): book a tutor for any student category (Elementary, Junior High, Senior High,
 * A'Level). Hero, the four categories, the special classes (English, Yoruba, Mathematics, Science subjects, Commercial
 * subjects) with "from" hourly prices, the hourly rate table (subject × category, online and home visits), how booking
 * works, and the booking form (#book) with a live estimate (tutor-booking.js; the server prices the booking itself).
 * Posts to /handlers/tutor-booking, which stores an en_class_bookings row; the page then shows the reference and total.
 * Linked from the footer ("Get a Tutor"). Roles: public · Copy: lang/en/marketing.php (tutor)
 * Data: en_class_rates, en_class_bookings (migrations 243–244)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();   // start the session before any output (the form needs a CSRF token)
[$errors, $old] = form_state('tutor_booking');
$done = $_SESSION['tutor_booking'] ?? null;
unset($_SESSION['tutor_booking']);
$rates = tutor_class_rates_safe();
$c = 'marketing.tutor';
foreach (['subject' => TUTOR_CLASS_SUBJECTS, 'category' => TUTOR_CLASS_CATEGORIES] as $k => $allowed) {
    if (!isset($old[$k]) && in_array((string) ($_GET[$k] ?? ''), $allowed, true)) {
        $old[$k] = (string) $_GET[$k];
    }
}
$old += ['mode' => 'online', 'hours_per_week' => '2', 'weeks' => '4'];
public_page(['key' => 'get-a-tutor', 'title' => t("$c.meta.title"), 'description' => t("$c.meta.description"), 'js' => ['tutor-booking']],
    function () use ($errors, $old, $done, $rates, $c): void {
        $subjects = t_list("$c.subjects");
        $cats = t_list("$c.categories");
        $f = "$c.fields"; ?>
<section class="hero hero--tutor"><div class="container tutor-hero">
  <div class="tutor-hero__text">
    <p class="eyebrow eyebrow--pill"><?= icon('user') ?> <?= e(t("$c.eyebrow")) ?></p>
    <h1><?= e(t("$c.title")) ?></h1>
    <p class="lead"><?= e(t("$c.lead")) ?></p>
    <div class="hero__actions">
      <a class="btn btn--primary btn--lg" href="#book"><?= e(t("$c.cta")) ?></a>
      <a class="btn btn--secondary btn--lg" href="#rates"><?= e(t("$c.rates_cta")) ?></a>
    </div>
    <ul class="hero-badges"><?php foreach (t_list("$c.badges") as $b): ?><li><?= icon('check') ?><?= e($b) ?></li><?php endforeach; ?></ul>
  </div>
  <ul class="tutor-hero__subjects" aria-label="<?= e(t("$c.special_title")) ?>">
    <?php foreach ($subjects as $code => $s): $from = tutor_class_from_rate($rates, $code); ?>
      <li class="tutor-chip tutor-chip--<?= e($code) ?>"><span class="tutor-chip__icon" aria-hidden="true"><?= icon($s['icon']) ?></span><span><strong><?= e($s['title']) ?></strong><?php if ($from !== null): ?><small><?= e(t("$c.from", ['price' => format_money($from)])) ?></small><?php endif; ?></span></li>
    <?php endforeach; ?>
  </ul>
</div></section>

<section class="section" id="categories" aria-labelledby="h-cats"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-cats"><?= e(t("$c.categories_title")) ?></h2><p class="lead"><?= e(t("$c.categories_text")) ?></p></div>
  <ul class="tutor-cats">
    <?php $n = 0; foreach ($cats as $code => $cat): $n++; ?>
      <li class="card tutor-cat"><span class="tutor-cat__step"><?= $n ?></span><h3><?= e($cat['title']) ?></h3><p class="tutor-cat__ages"><?= e($cat['ages']) ?></p><p><?= e($cat['text']) ?></p>
        <a class="card__link" href="/get-a-tutor?category=<?= e($code) ?>#book"><?= e(t("$c.cta")) ?> <span aria-hidden="true">→</span></a></li>
    <?php endforeach; ?>
  </ul>
</div></section>

<section class="section section--alt" id="special-classes" aria-labelledby="h-special"><div class="container">
  <div class="section-head section-head--center"><p class="eyebrow"><?= e(t("$c.special_eyebrow")) ?></p><h2 id="h-special"><?= e(t("$c.special_title")) ?></h2><p class="lead"><?= e(t("$c.special_text")) ?></p></div>
  <ul class="tutor-subjects">
    <?php foreach ($subjects as $code => $s): $from = tutor_class_from_rate($rates, $code); ?>
      <li class="tutor-subject tutor-subject--<?= e($code) ?>">
        <span class="tutor-subject__icon" aria-hidden="true"><?= icon($s['icon']) ?></span>
        <h3><?= e($s['title']) ?></h3>
        <p><?= e($s['text']) ?></p>
        <?php if ($from !== null): ?><p class="tutor-subject__price"><?= e(t("$c.from", ['price' => format_money($from)])) ?></p><?php endif; ?>
        <a class="btn btn--secondary" href="/get-a-tutor?subject=<?= e($code) ?>#book"><?= e(t("$c.cta")) ?></a>
      </li>
    <?php endforeach; ?>
  </ul>
</div></section>

<section class="section" id="rates" aria-labelledby="h-rates"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-rates"><?= e(t("$c.rates_title")) ?></h2><p class="lead"><?= e(t("$c.rates_text")) ?></p></div>
  <?php if ($rates === []): ?>
    <p class="center"><?= e(t("$c.rates_unavailable")) ?></p>
  <?php else: ?>
    <div class="table-wrap tutor-rates">
      <table class="table">
        <caption class="visually-hidden"><?= e(t("$c.rates_title")) ?></caption>
        <thead><tr><th scope="col"><?= e(t("$c.subject")) ?></th><?php foreach ($cats as $cat): ?><th scope="col"><?= e($cat['title']) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
          <?php foreach ($subjects as $code => $s): ?>
            <tr><th scope="row"><?= e($s['title']) ?></th>
              <?php foreach (array_keys($cats) as $cat): $r = $rates[$code][$cat] ?? null; ?>
                <td><?php if ($r === null): ?><span class="muted"><?= e(t("$c.not_offered")) ?></span><?php else: ?><span class="tutor-rate"><small><?= e(t("$c.online")) ?></small><strong><?= e(format_money($r['online'] ?? 0)) ?></strong></span><span class="tutor-rate tutor-rate--home"><small><?= e(t("$c.home")) ?></small><?= e(format_money($r['home'] ?? 0)) ?></span><?php endif; ?></td>
              <?php endforeach; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="tutor-note"><?= icon('info') ?><?= e(t("$c.rates_proposed")) ?></p>
  <?php endif; ?>
</div></section>

<section class="section section--alt"><div class="container">
  <?php view('partials/section-head', ['title' => t("$c.how_title")]); view('partials/steps', ['items' => t_list("$c.how")]); ?>
</div></section>

<section class="section" id="book" aria-labelledby="h-book"><div class="container tutor-book">
  <div class="tutor-book__intro">
    <h2 id="h-book"><?= e(t("$c.book_title")) ?></h2>
    <p class="lead"><?= e(t("$c.book_text")) ?></p>
    <?php if (is_array($done)): ?>
      <div class="card qfit-done" role="status">
        <span class="qfit-done__icon" aria-hidden="true"><?= icon('check') ?></span>
        <h3><?= e(t("$c.done_title")) ?></h3>
        <p><?= e(t("$c.done_text", ['ref' => (string) $done['reference']])) ?></p>
        <p class="qfit-done__ref"><?= e((string) $done['reference']) ?></p>
        <p><?= e(t("$c.done_summary", ['subject' => (string) ($subjects[$done['subject_code']]['title'] ?? ''), 'category' => (string) ($cats[$done['category']]['title'] ?? ''),
            'mode' => t("$c." . $done['mode']), 'hours' => (string) ((int) $done['hours_per_week'] * (int) $done['weeks']), 'per_week' => (string) $done['hours_per_week'], 'weeks' => (string) $done['weeks']])) ?></p>
        <p><strong><?= e(t("$c.done_total", ['total' => format_money((int) $done['total_minor']), 'rate' => format_money((int) $done['hourly_rate_minor'])])) ?></strong></p>
      </div>
    <?php endif; ?>
    <div class="tutor-estimate card" data-estimate aria-live="polite">
      <p class="tutor-estimate__label"><?= e(t("$c.estimate")) ?></p>
      <p class="tutor-estimate__total" data-estimate-total>—</p>
      <p class="tutor-estimate__line" data-estimate-line data-template="<?= e(t("$c.estimate_line")) ?>"><?= e(t("$c.estimate_hint")) ?></p>
    </div>
  </div>
  <form class="form card tutor-form" method="post" action="/handlers/tutor-booking" novalidate data-rates="<?= e((string) json_encode($rates)) ?>">
    <?= csrf_field() ?>
    <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
    <div class="form-grid">
      <?php
        view('partials/field', ['name' => 'subject', 'label' => t("$f.subject"), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true,
            'options' => ['' => t("$c.choose")] + array_map(fn ($s) => $s['title'], $subjects)]);
        view('partials/field', ['name' => 'category', 'label' => t("$f.category"), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true,
            'options' => ['' => t("$c.choose")] + array_map(fn ($x) => $x['title'], $cats)]);
      ?>
    </div>
    <fieldset class="choice-cards<?= isset($errors['mode']) ? ' field--error' : '' ?>">
      <legend><?= e(t("$f.mode")) ?></legend>
      <?php foreach (TUTOR_CLASS_MODES as $mode): ?>
        <label class="choice-card"><input type="radio" name="mode" value="<?= e($mode) ?>"<?= ($old['mode'] ?? '') === $mode ? ' checked' : '' ?> required><span><?= icon($mode === 'online' ? 'monitor' : 'home') ?><strong><?= e(t("$c.$mode")) ?></strong></span></label>
      <?php endforeach; ?>
      <?php if (isset($errors['mode'])): ?><p class="field__error"><?= e($errors['mode']) ?></p><?php endif; ?>
    </fieldset>
    <div class="form-grid">
      <?php
        view('partials/field', ['name' => 'hours_per_week', 'label' => t("$f.hours_per_week"), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true,
            'options' => array_combine(range(1, 10), array_map('strval', range(1, 10)))]);
        view('partials/field', ['name' => 'weeks', 'label' => t("$f.weeks"), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true,
            'options' => array_combine(range(1, 24), array_map('strval', range(1, 24)))]);
        view('partials/field', ['name' => 'student_name', 'label' => t("$f.student_name"), 'errors' => $errors, 'old' => $old, 'required' => true]);
        view('partials/field', ['name' => 'contact_name', 'label' => t("$f.contact_name"), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']);
        view('partials/field', ['name' => 'contact_email', 'label' => t("$f.contact_email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']);
        view('partials/field', ['name' => 'contact_phone', 'label' => t("$f.contact_phone"), 'type' => 'tel', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'tel']);
      ?>
    </div>
    <?php
      view('partials/field', ['name' => 'area', 'label' => t("$f.area"), 'errors' => $errors, 'old' => $old, 'hint' => t("$c.area_hint"), 'autocomplete' => 'address-level2']);
      view('partials/field', ['name' => 'preferred_times', 'label' => t("$f.preferred_times"), 'errors' => $errors, 'old' => $old]);
      view('partials/field', ['name' => 'notes', 'label' => t("$f.notes"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]);
    ?>
    <button class="btn btn--primary btn--lg" type="submit"><?= e(t("$c.submit")) ?></button>
  </form>
</div></section>
<section class="section section--tight"><div class="container"><?php view('partials/faq-link', ['topic' => 'home']); ?></div></section>
<?php
    });
