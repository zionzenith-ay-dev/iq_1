<?php
/**
 * IQSkool — mentoring (/tutor/mentoring): premium per-hour mentoring for special students, open only to platinum and gold
 * EdNet tutors an admin has approved. Apply; once approved, create programmes (audience, hourly rate, session length,
 * places), schedule sessions within the hours each family bought, and complete them with notes — each completed session
 * is paid from escrow after the family's dispute window. Roles: tutor · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/mentoring', function (array $user): void {
    [$errors, $old] = form_state('mentoring-offer');
    $mentor = mentoring_mentor($user['id']);
    $elig = market_eligibility($user['id']);
    $tierOk = $elig['eligible'] && in_array($elig['tier'], (array) config('payments.mentoring_tiers'), true);
    $approved = $mentor !== null && $mentor['status'] === 'approved';
    $offers = $approved ? mentoring_offers_for($user['id']) : [];
    $subs = $approved ? mentoring_subs_for_tutor($user['id']) : [];
    $upcoming = $approved ? mentoring_upcoming_for_tutor($user['id']) : [];
    $edit = $approved && isset($_GET['edit']) ? mentoring_own_offer($user['id'], (string) $_GET['edit']) : null;
    $form = $old !== [] ? $old : ($edit !== null ? $edit + ['hourly_rate' => (int) $edit['hourly_rate_minor'] / 100] : []);
    $minutes = array_combine(MENTORING_MINUTES, array_map(fn ($m) => t('mentoring.minutes_n', ['n' => $m]), MENTORING_MINUTES)); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.tutor_title')) ?></h2><p class="muted"><?= e(t('mentoring.tutor_lead', ['min' => format_money((int) config('payments.mentoring_rate_min_minor')), 'max' => format_money((int) config('payments.mentoring_rate_max_minor'))])) ?></p>
    <p><span class="chip"><?= e(t('mentoring.your_tier', ['tier' => $elig['tier'] ? t('market.tiers.' . $elig['tier']) : t('mentoring.no_tier')])) ?></span>
      <?php if ($mentor): ?><span class="chip"><?= e(t('mentoring.mentor_statuses.' . $mentor['status'])) ?></span><?php endif; ?></p>
    <?php if ($mentor && $mentor['review_note']): ?><p class="muted"><?= e(t('mentoring.review_note', ['note' => $mentor['review_note']])) ?></p><?php endif; ?>
    <?php if (!$tierOk && !$approved): ?><p class="alert alert--info"><?= e(t('mentoring.not_eligible')) ?> <a href="/tutor/listing"><?= e(t('mentoring.see_eligibility')) ?></a></p><?php endif; ?>
    <?php if ($tierOk && ($mentor === null || $mentor['status'] === 'rejected')): ?>
      <form class="form" method="post" action="/handlers/mentoring-apply"><?= csrf_field() ?>
        <fieldset class="field"><legend><?= e(t('mentoring.specialisms')) ?></legend>
          <?php foreach (t_list('mentoring.audiences') as $k => $label): ?><label class="check"><input type="checkbox" name="specialisms[]" value="<?= e($k) ?>"> <?= e($label) ?></label><?php endforeach; ?></fieldset>
        <?php view('partials/field', ['name' => 'statement', 'label' => t('mentoring.statement'), 'type' => 'textarea', 'errors' => [], 'old' => [], 'required' => true, 'hint' => t('mentoring.statement_hint')]); ?>
        <button class="btn btn--primary" type="submit"><?= e(t('mentoring.apply')) ?></button></form>
    <?php elseif ($mentor && $mentor['status'] === 'pending'): ?><p><?= e(t('mentoring.pending_note')) ?></p><?php endif; ?></section>

  <?php if ($approved): ?>
  <section class="panel" id="programme"><h2 class="panel__title"><?= e(t($edit ? 'mentoring.edit_programme' : 'mentoring.new_programme')) ?></h2>
    <form class="form" method="post" action="/handlers/mentoring-offer"><?= csrf_field() ?><?php if ($edit): ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif; ?>
      <?php
        view('partials/field', ['name' => 'title', 'label' => t('mentoring.title'), 'errors' => $errors, 'old' => $form, 'required' => true]);
        view('partials/field', ['name' => 'audience', 'label' => t('mentoring.audience'), 'type' => 'select', 'options' => array_intersect_key(t_list('mentoring.audiences'), array_flip(MENTORING_OFFER_AUDIENCES)), 'errors' => $errors, 'old' => $form]);
        view('partials/field', ['name' => 'subject', 'label' => t('mentoring.subject'), 'errors' => $errors, 'old' => $form]);
      ?>
      <fieldset class="field"><legend><?= e(t('mentoring.areas_title')) ?></legend><p class="field__hint"><?= e(t('mentoring.areas_hint')) ?></p>
        <?php $picked = isset($form['areas']) ? (is_array($form['areas']) ? $form['areas'] : mentoring_offer_areas($form)) : ['academic'];
        foreach (t_list('mentoring.areas') as $ak => $a): ?><label class="check"><input type="checkbox" name="areas[]" value="<?= e($ak) ?>"<?= in_array($ak, $picked, true) ? ' checked' : '' ?>> <?= e($a['title']) ?> <small class="muted">— <?= e($a['text']) ?></small></label><?php endforeach; ?>
        <?php if (isset($errors['areas'])): ?><p class="field__error"><?= e($errors['areas']) ?></p><?php endif; ?></fieldset>
      <?php
        view('partials/field', ['name' => 'summary', 'label' => t('mentoring.summary'), 'errors' => $errors, 'old' => $form, 'hint' => t('mentoring.summary_hint'), 'maxlength' => 140]);
        view('partials/field', ['name' => 'description', 'label' => t('mentoring.description'), 'type' => 'textarea', 'errors' => $errors, 'old' => $form, 'required' => true, 'hint' => t('mentoring.description_hint')]);
        view('partials/field', ['name' => 'hourly_rate', 'label' => t('mentoring.hourly_rate'), 'type' => 'number', 'errors' => $errors, 'old' => $form, 'required' => true]);
        view('partials/field', ['name' => 'session_minutes', 'label' => t('mentoring.session_minutes'), 'type' => 'select', 'options' => $minutes, 'errors' => $errors, 'old' => $form + ['session_minutes' => '60']]);
        view('partials/field', ['name' => 'max_mentees', 'label' => t('mentoring.max_mentees'), 'type' => 'number', 'errors' => $errors, 'old' => $form + ['max_mentees' => '5']]);
        view('partials/field', ['name' => 'status', 'label' => t('mentoring.status'), 'type' => 'select', 'options' => t_list('mentoring.offer_statuses'), 'errors' => $errors, 'old' => $form + ['status' => 'open']]);
      ?>
      <button class="btn btn--primary" type="submit"><?= e(t('mentoring.save')) ?></button></form>
    <?php if ($offers !== []): ?><ul class="list-plain">
      <?php foreach ($offers as $o): ?><li class="row-card"><span><strong><?= e($o['title']) ?></strong> · <?= e(t('mentoring.audiences.' . $o['audience'])) ?><br>
        <?php foreach (mentoring_offer_areas($o) as $ak): ?><span class="chip"><?= e(t('mentoring.areas.' . $ak . '.title')) ?></span> <?php endforeach; ?><br>
        <small class="muted"><?= e(t('mentoring.per_hour', ['amount' => format_money((int) $o['hourly_rate_minor'])])) ?> · <?= e(t('mentoring.mentees_n', ['n' => $o['mentees'], 'max' => $o['max_mentees']])) ?></small></span>
        <span><span class="chip"><?= e(t('mentoring.offer_statuses.' . $o['status'])) ?></span> <a class="btn btn--ghost btn--sm" href="/tutor/mentoring?edit=<?= e($o['id']) ?>#programme"><?= e(t('mentoring.edit')) ?></a></span></li><?php endforeach; ?></ul><?php endif; ?></section>

  <section class="panel" id="mentees"><h2 class="panel__title"><?= e(t('mentoring.mentees')) ?></h2>
    <?php if ($subs === []): ?><p class="muted"><?= e(t('mentoring.no_mentees')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($subs as $s): $sid = substr($s['id'], -8); $left = mentoring_minutes_bought($s) - (int) $s['minutes_done'] - (int) $s['minutes_booked']; ?>
      <li class="row-card row-card--block"><p><strong><?= e((string) $s['learner_name']) ?></strong> · <?= e($s['title']) ?> <span class="chip"><?= e(t('mentoring.statuses.' . $s['status'])) ?></span>
          <a class="btn btn--secondary btn--sm" href="/tutor/growth-plan?sub=<?= e($s['id']) ?>"><?= icon('target') ?> <?= e(t('mentoring.plan_open')) ?></a></p>
        <p class="muted"><?= e(t('mentoring.hours_used', ['used' => round((int) $s['minutes_done'] / 60, 1), 'booked' => round((int) $s['minutes_booked'] / 60, 1), 'of' => (int) $s['hours_per_month'] * (int) $s['months']])) ?> · <?= e(t('market.ends', ['date' => format_date((string) $s['ends_on'])])) ?></p>
        <?php if ($s['needs_note']): ?><p><strong><?= e(t('mentoring.needs_note')) ?>:</strong> <?= e($s['needs_note']) ?></p><?php endif; ?>
        <?php if ($s['status'] === 'active' && $left > 0): ?>
        <form class="report-controls" method="post" action="/handlers/mentoring-session"><?= csrf_field() ?><input type="hidden" name="action" value="schedule"><input type="hidden" name="subscription_id" value="<?= e($s['id']) ?>">
          <div class="field"><label for="sd-<?= e($sid) ?>"><?= e(t('tutoring.date')) ?></label><input id="sd-<?= e($sid) ?>" type="date" name="date" required></div>
          <div class="field"><label for="st-<?= e($sid) ?>"><?= e(t('tutoring.time')) ?></label><input id="st-<?= e($sid) ?>" type="time" name="time" required></div>
          <div class="field"><label for="sm-<?= e($sid) ?>"><?= e(t('mentoring.session_minutes')) ?></label><select id="sm-<?= e($sid) ?>" name="minutes"><?php foreach ($minutes as $mv => $mlabel): ?><option value="<?= e($mv) ?>"<?= (int) $mv === (int) $s['session_minutes'] ? ' selected' : '' ?>><?= e($mlabel) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="sp-<?= e($sid) ?>"><?= e(t('tutoring.topic')) ?></label><input id="sp-<?= e($sid) ?>" name="topic" maxlength="160" required></div>
          <div class="field"><label for="sl-<?= e($sid) ?>"><?= e(t('tutoring.link')) ?></label><input id="sl-<?= e($sid) ?>" type="url" name="meeting_link" maxlength="300"></div>
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('mentoring.schedule')) ?></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul></section>

  <section class="panel" id="sessions"><h2 class="panel__title"><?= e(t('mentoring.upcoming')) ?></h2>
    <?php if ($upcoming === []): ?><p class="muted"><?= e(t('mentoring.no_upcoming')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($upcoming as $x): $started = strtotime($x['starts_at'] . ' UTC') <= time(); ?>
      <li class="row-card row-card--block"><p><strong><?= e(tutoring_local($x['starts_at'])) ?></strong> · <?= e((string) $x['learner_name']) ?> · <?= e($x['topic']) ?> · <?= e(t('mentoring.minutes_n', ['n' => $x['minutes']])) ?></p>
        <?php if ($started): ?><form class="inline-form" method="post" action="/handlers/mentoring-session"><?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="id" value="<?= e($x['id']) ?>">
          <div class="field"><label for="cn-<?= e($x['id']) ?>"><?= e(t('tutoring.notes_label')) ?></label><input id="cn-<?= e($x['id']) ?>" name="notes" minlength="10" maxlength="1000" required></div>
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('mentoring.complete')) ?></button></form>
        <?php else: ?><form class="inline-form" method="post" action="/handlers/mentoring-session"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($x['id']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('tutoring.cancel')) ?></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>
<?php });
