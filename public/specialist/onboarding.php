<?php
/**
 * IQSkool — onboarding desk (/specialist/onboarding?view=waiting|booked|done, PL-075): the compulsory special-kid
 * onboarding. Waiting: requests no specialist has taken — book the session with the parent and child (date, time, video
 * link). Booked: after the session, record the evaluation, the confirmed needs, the weekly schedule map (free slots,
 * sessions a week, minutes a session) and the recommended track (subject-specific, general learning or both); the family
 * can then book special-needs programmes. Done: the record of finished onboardings.
 * Roles: specialist · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/specialist/onboarding', function (array $user): void {
    $q = onboarding_queue($user);
    $views = ['booked' => 'scheduled', 'waiting' => 'requested', 'done' => 'completed'];
    $view = isset($views[$_GET['view'] ?? '']) ? (string) $_GET['view'] : ($q['scheduled'] !== [] ? 'booked' : 'waiting');
    $rows = $q[$views[$view]];
    $o_ = 'onboarding';
    $minutes = array_combine(MENTORING_MINUTES, array_map(fn ($m) => t('mentoring.minutes_n', ['n' => $m]), MENTORING_MINUTES)); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('clipboard') ?> <?= e(t('specialist.desk_title')) ?></h2><p class="muted"><?= e(t('specialist.desk_lead')) ?></p>
    <nav class="tabs-nav" aria-label="<?= e(t('specialist.desk_title')) ?>"><?php foreach ($views as $v => $st): ?>
      <a href="/specialist/onboarding?view=<?= e($v) ?>"<?= $v === $view ? ' aria-current="page"' : '' ?>><?= e(t("specialist.view_$v")) ?> <span class="tabs-nav__count"><?= count($q[$st]) ?></span></a><?php endforeach; ?></nav>
    <?php if ($rows === []): ?><p class="muted"><?= e(t("specialist.empty_$view")) ?></p><?php endif; ?>
  </section>
  <?php foreach ($rows as $r): $fid = substr($r['id'], -8); [$errors, $old] = form_state('onboarding-' . $r['id']);
    $age = auth_age((int) $r['birth_year'], (int) $r['birth_month']); ?>
  <article class="panel onboarding-case" id="onb-<?= e($fid) ?>" aria-labelledby="onb-h-<?= e($fid) ?>">
    <header class="onboarding-case__head">
      <h3 id="onb-h-<?= e($fid) ?>"><?= e($r['learner_name']) ?> <small class="muted"><?= e(t("$o_.age_n", ['n' => $age])) ?> · <?= e(t("$o_.parent_of", ['name' => $r['guardian_name']])) ?></small></h3>
      <span class="chip<?= $r['status'] === 'completed' ? ' chip--win' : '' ?>"><?= e(t("$o_.statuses." . $r['status'])) ?></span>
    </header>
    <dl class="onboarding__map">
      <div><dt><?= e(t("$o_.desk_needs")) ?></dt><dd><?php foreach ($r['needs'] as $n): ?><span class="chip"><?= e(t("$o_.needs.$n")) ?></span> <?php endforeach; ?></dd></div>
      <div><dt><?= e(t("$o_.desk_slots")) ?></dt><dd><?= e(onboarding_slot_text($r['availability'])) ?></dd></div>
      <?php if ($r['concerns']): ?><div><dt><?= e(t("$o_.desk_notes")) ?></dt><dd><?= e((string) $r['concerns']) ?></dd></div><?php endif; ?>
      <?php if ($r['scheduled_at']): ?><div><dt><?= e(t("$o_.session")) ?></dt><dd><?= e(tutoring_local((string) $r['scheduled_at'])) ?><?php if ($r['meeting_link']): ?> · <a href="<?= e($r['meeting_link']) ?>" rel="noopener" target="_blank"><?= e(t('tutoring.join')) ?></a><?php endif; ?></dd></div><?php endif; ?>
    </dl>
    <?php if ($r['status'] !== 'completed'): ?>
    <details class="onboarding-case__form"<?= $r['status'] === 'requested' || isset($errors['date']) ? ' open' : '' ?>><summary><?= icon('calendar') ?> <?= e(t($r['status'] === 'requested' ? "$o_.book_title" : "$o_.rebook_title")) ?></summary>
      <form class="form form--inline" method="post" action="/handlers/special-onboarding"><?= csrf_field() ?><input type="hidden" name="action" value="schedule"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
        <div class="field"><label for="d-<?= e($fid) ?>"><?= e(t('tutoring.date')) ?></label><input id="d-<?= e($fid) ?>" type="date" name="date" required value="<?= e((string) ($old['date'] ?? '')) ?>"></div>
        <div class="field"><label for="t-<?= e($fid) ?>"><?= e(t('tutoring.time')) ?></label><input id="t-<?= e($fid) ?>" type="time" name="time" required value="<?= e((string) ($old['time'] ?? '')) ?>"></div>
        <div class="field"><label for="l-<?= e($fid) ?>"><?= e(t("$o_.link")) ?></label><input id="l-<?= e($fid) ?>" type="url" name="meeting_link" placeholder="https://" value="<?= e((string) ($old['meeting_link'] ?? '')) ?>"></div>
        <div class="form-actions"><button class="btn btn--primary btn--sm" type="submit"><?= e(t("$o_.book_cta")) ?><span class="visually-hidden"> · <?= e($r['learner_name']) ?></span></button></div>
        <?php foreach (['date', 'meeting_link', 'id'] as $k): if (isset($errors[$k])): ?><p class="field__error"><?= e($errors[$k]) ?></p><?php endif; endforeach; ?>
      </form></details>
    <?php endif; ?>
    <?php if ($r['status'] === 'scheduled'): $sel = (array) ($old['slots'] ?? $r['availability']); $need = (array) ($old['needs'] ?? $r['needs']); ?>
    <details class="onboarding-case__form"<?= $errors !== [] && !isset($errors['date']) ? ' open' : '' ?>><summary><?= icon('check') ?> <?= e(t("$o_.complete_title")) ?></summary>
      <form class="form" method="post" action="/handlers/special-onboarding"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?= e($r['id']) ?>">
        <fieldset class="check-grid"><legend><?= e(t("$o_.needs_confirm")) ?></legend>
          <?php foreach (ONBOARDING_NEEDS as $n): ?><label class="check"><input type="checkbox" name="needs[]" value="<?= e($n) ?>"<?= in_array($n, $need, true) ? ' checked' : '' ?>> <?= e(t("$o_.needs.$n")) ?></label><?php endforeach; ?>
          <?php if (isset($errors['needs'])): ?><p class="field__error"><?= e($errors['needs']) ?></p><?php endif; ?></fieldset>
        <?php view('partials/field', ['name' => 'evaluation', 'label' => t("$o_.evaluation"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true, 'maxlength' => 2000, 'hint' => t("$o_.evaluation_hint")]); ?>
        <fieldset class="slot-grid"><legend><?= e(t("$o_.map_slots")) ?></legend>
          <table class="slot-grid__table"><thead><tr><th scope="col"><span class="visually-hidden"><?= e(t("$o_.day")) ?></span></th><?php foreach (ONBOARDING_PARTS as $p): ?><th scope="col"><?= e(t("$o_.parts.$p")) ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php foreach (ONBOARDING_DAYS as $d): ?><tr><th scope="row"><?= e(t("$o_.days.$d")) ?></th><?php foreach (ONBOARDING_PARTS as $p): ?>
              <td><label class="slot-grid__cell"><input type="checkbox" name="slots[]" value="<?= e("{$d}_{$p}") ?>"<?= in_array("{$d}_{$p}", $sel, true) ? ' checked' : '' ?>><span class="visually-hidden"><?= e(t("$o_.days.$d") . ' ' . t("$o_.parts.$p")) ?></span></label></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
          <?php if (isset($errors['slots'])): ?><p class="field__error"><?= e($errors['slots']) ?></p><?php endif; ?></fieldset>
        <div class="grid grid--3">
          <?php view('partials/field', ['name' => 'per_week', 'label' => t("$o_.per_week"), 'type' => 'select', 'options' => array_combine(range(1, 5), array_map(fn ($n) => t("$o_.per_week_n", ['n' => $n]), range(1, 5))), 'errors' => $errors, 'old' => $old + ['per_week' => 2]]); ?>
          <?php view('partials/field', ['name' => 'minutes', 'label' => t("$o_.minutes"), 'type' => 'select', 'options' => $minutes, 'errors' => $errors, 'old' => $old + ['minutes' => 45]]); ?>
          <?php view('partials/field', ['name' => 'track', 'label' => t("$o_.map_track"), 'type' => 'select', 'options' => t_list("$o_.tracks"), 'errors' => $errors, 'old' => $old + ['track' => 'both']]); ?>
        </div>
        <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t("$o_.complete_cta")) ?><span class="visually-hidden"> · <?= e($r['learner_name']) ?></span></button></div>
      </form></details>
    <?php elseif ($r['status'] === 'completed'): $m = $r['schedule_map']; ?>
      <dl class="onboarding__map onboarding__map--result">
        <div><dt><?= e(t("$o_.map_slots")) ?></dt><dd><?= e(onboarding_slot_text((array) ($m['slots'] ?? []))) ?></dd></div>
        <div><dt><?= e(t("$o_.map_rhythm")) ?></dt><dd><?= e(t("$o_.rhythm", ['n' => (int) ($m['per_week'] ?? 0), 'min' => (int) ($m['minutes'] ?? 0)])) ?></dd></div>
        <div><dt><?= e(t("$o_.map_track")) ?></dt><dd><?= e(t("$o_.tracks." . $r['track'])) ?></dd></div>
      </dl>
      <details><summary><?= e(t("$o_.evaluation")) ?></summary><p><?= nl2br(e((string) $r['evaluation'])) ?></p></details>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
<?php });
