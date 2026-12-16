<?php
/**
 * IQSkool — specialists for a family (PL-075): the last section of /parent/etutoring (#specialists; /parent/mentoring
 * redirects here). Step 1 is the compulsory special-kid onboarding (#onboarding): the parent asks for a session with the
 * child (needs such as ADHD, dyslexia or dyscalculia, concerns, free times); a specialist schedules it, evaluates the
 * child with the parent and maps a weekly schedule, then recommends subject-specific or general learning programmes.
 * Step 2 is the programmes: premium one-to-one mentoring by approved platinum and gold EdNet tutors, billed per hour
 * (hours per month × 1 or 3 months), paid upfront and held in escrow. Special-needs programmes can be booked only for a
 * child whose onboarding is completed. Vars: $user
 */
declare(strict_types=1);
$onboarding = [];
foreach (billing_payable_learners($user) as $lid => $ln) {
    $onboarding[$lid] = ['name' => $ln, 'row' => onboarding_for_learner((string) $lid)];
}
$onboarded = array_keys(array_filter($onboarding, fn (array $x): bool => ($x['row']['status'] ?? '') === 'completed'));
$o_ = 'onboarding';
[$errors, $old] = form_state('special-onboarding');
?>
<section class="specialists-desk" id="specialists" aria-labelledby="h-specialists">
  <header class="section-head"><h2 id="h-specialists"><?= icon('heart') ?> <?= e(t("$o_.section_title")) ?></h2><p class="lead"><?= e(t("$o_.section_lead")) ?></p></header>
  <ol class="specialists-steps" aria-label="<?= e(t("$o_.steps_label")) ?>">
    <li class="specialists-steps__step specialists-steps__step--now"><strong>1</strong> <?= e(t("$o_.step1_short")) ?></li>
    <li class="specialists-steps__step"><strong>2</strong> <?= e(t("$o_.step2_short")) ?></li>
  </ol>
  <section class="panel onboarding" id="onboarding" aria-labelledby="h-onboarding">
    <h3 class="panel__title" id="h-onboarding"><?= icon('clipboard') ?> <?= e(t("$o_.step1_title")) ?> <span class="chip chip--loss"><?= e(t("$o_.compulsory")) ?></span></h3>
    <p class="muted"><?= e(t("$o_.lead")) ?></p>
    <ul class="onboarding__what"><?php foreach (t_list("$o_.what") as $w): ?><li><?= icon('check') ?> <?= e($w) ?></li><?php endforeach; ?></ul>
    <?php if ($onboarding === []): ?><p><a class="btn btn--primary" href="/children/add"><?= e(t('child.add_cta')) ?></a></p><?php endif; ?>
    <?php $ask = []; foreach ($onboarding as $lid => $x): $r = $x['row']; if ($r === null) { $ask[$lid] = $x['name']; continue; } ?>
      <article class="onboarding__child onboarding__child--<?= e($r['status']) ?>">
        <p class="onboarding__head"><strong><?= e($x['name']) ?></strong> <span class="chip<?= $r['status'] === 'completed' ? ' chip--win' : '' ?>"><?= e(t("$o_.statuses." . $r['status'])) ?></span></p>
        <p class="muted"><small><?= e(implode(' · ', array_map(fn ($n) => t("$o_.needs.$n"), $r['needs']))) ?></small></p>
        <?php if ($r['status'] === 'requested'): ?><p><?= e(t("$o_.waiting", ['slots' => onboarding_slot_text($r['availability'])])) ?></p>
        <?php elseif ($r['status'] === 'scheduled'): ?><p><?= icon('calendar') ?> <?= e(t("$o_.booked", ['when' => tutoring_local((string) $r['scheduled_at']), 'who' => (string) $r['specialist_name']])) ?>
          <?php if ($r['meeting_link']): ?> <a class="btn btn--primary btn--sm" href="<?= e($r['meeting_link']) ?>" rel="noopener" target="_blank"><?= e(t('tutoring.join')) ?></a><?php endif; ?></p>
        <?php else: $m = $r['schedule_map']; ?>
          <dl class="onboarding__map">
            <div><dt><?= e(t("$o_.map_slots")) ?></dt><dd><?= e(onboarding_slot_text((array) ($m['slots'] ?? []))) ?></dd></div>
            <div><dt><?= e(t("$o_.map_rhythm")) ?></dt><dd><?= e(t("$o_.rhythm", ['n' => (int) ($m['per_week'] ?? 0), 'min' => (int) ($m['minutes'] ?? 0)])) ?></dd></div>
            <div><dt><?= e(t("$o_.map_track")) ?></dt><dd><?= e(t("$o_.tracks." . $r['track'])) ?></dd></div>
          </dl>
          <details><summary><?= e(t("$o_.evaluation_by", ['who' => (string) $r['specialist_name']])) ?></summary><p><?= nl2br(e((string) $r['evaluation'])) ?></p></details>
        <?php endif; ?>
        <?php if (in_array($r['status'], ['requested', 'scheduled'], true)): ?>
          <form class="inline-form" method="post" action="/handlers/special-onboarding"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($r['id']) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t("$o_.cancel")) ?><span class="visually-hidden"> · <?= e($x['name']) ?></span></button></form>
        <?php endif; ?>
      </article>
    <?php endforeach; ?>
    <?php if ($ask !== []): ?>
    <form class="form onboarding__form" method="post" action="/handlers/special-onboarding"><?= csrf_field() ?><input type="hidden" name="action" value="request">
      <h4><?= e(t("$o_.request_title")) ?></h4>
      <?php view('partials/field', ['name' => 'learner', 'label' => t('market.child'), 'type' => 'select', 'options' => $ask, 'errors' => $errors, 'old' => $old]); ?>
      <fieldset class="check-grid"><legend><?= e(t("$o_.needs_label")) ?></legend>
        <?php foreach (ONBOARDING_NEEDS as $n): ?><label class="check"><input type="checkbox" name="needs[]" value="<?= e($n) ?>"<?= in_array($n, (array) ($old['needs'] ?? []), true) ? ' checked' : '' ?>> <?= e(t("$o_.needs.$n")) ?></label><?php endforeach; ?>
        <?php if (isset($errors['needs'])): ?><p class="field__error"><?= e($errors['needs']) ?></p><?php endif; ?></fieldset>
      <fieldset class="slot-grid"><legend><?= e(t("$o_.slots_label")) ?></legend>
        <table class="slot-grid__table"><thead><tr><th scope="col"><span class="visually-hidden"><?= e(t("$o_.day")) ?></span></th><?php foreach (ONBOARDING_PARTS as $p): ?><th scope="col"><?= e(t("$o_.parts.$p")) ?></th><?php endforeach; ?></tr></thead>
          <tbody><?php foreach (ONBOARDING_DAYS as $d): ?><tr><th scope="row"><?= e(t("$o_.days.$d")) ?></th><?php foreach (ONBOARDING_PARTS as $p): ?>
            <td><label class="slot-grid__cell"><input type="checkbox" name="availability[]" value="<?= e("{$d}_{$p}") ?>"<?= in_array("{$d}_{$p}", (array) ($old['availability'] ?? []), true) ? ' checked' : '' ?>><span class="visually-hidden"><?= e(t("$o_.days.$d") . ' ' . t("$o_.parts.$p")) ?></span></label></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
        <?php if (isset($errors['availability'])): ?><p class="field__error"><?= e($errors['availability']) ?></p><?php endif; ?></fieldset>
      <?php view('partials/field', ['name' => 'concerns', 'label' => t("$o_.concerns"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'maxlength' => 800, 'hint' => t("$o_.concerns_hint")]); ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= icon('calendar') ?> <?= e(t("$o_.request_cta")) ?></button></div>
      <p class="field__hint"><?= icon('shield') ?> <?= e(t("$o_.privacy")) ?></p>
    </form>
    <?php endif; ?>
  </section>
<?php
    $children = billing_payable_learners($user);
    $audience = in_array($_GET['audience'] ?? '', MENTORING_AUDIENCES, true) ? (string) $_GET['audience'] : '';
    $offers = mentoring_browse($audience);
    $subs = mentoring_subs_for_payer($user['id']);
    $hours = array_combine((array) config('payments.mentoring_hours'), array_map(fn ($h) => t('mentoring.hours_n', ['n' => $h]), (array) config('payments.mentoring_hours')));
    $months = array_combine((array) config('payments.mentoring_months'), array_map(fn ($m) => t_count('mentoring.months_n', (int) $m), (array) config('payments.mentoring_months'))); ?>
  <section class="panel"><h3 class="panel__title"><?= icon('heart') ?> <?= e(t('onboarding.step2_title')) ?></h3><p class="muted"><?= e(t('mentoring.family_lead')) ?></p>
    <form class="report-controls" method="get" action="/parent/etutoring#specialists">
      <?php view('partials/field', ['name' => 'audience', 'label' => t('mentoring.audience'), 'type' => 'select', 'options' => ['' => t('mentoring.all_audiences')] + t_list('mentoring.audiences'), 'errors' => [], 'old' => ['audience' => $audience]]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('market.search')) ?></button></form>
    <p class="field__hint"><?= icon('shield') ?> <?= e(t('mentoring.safeguard_note')) ?></p></section>

  <?php if ($subs !== []): ?>
  <section class="panel"><h3 class="panel__title"><?= e(t('mentoring.my_subs')) ?></h3><ul class="list-plain">
    <?php foreach ($subs as $s): ?>
      <li class="row-card row-card--block"><p><strong><?= e($s['title']) ?></strong> · <?= e((string) $s['learner_name']) ?> — <?= e($s['tutor_name']) ?>
        <span class="chip"><?= e(t('mentoring.statuses.' . $s['status'])) ?></span></p>
        <p class="muted"><?= t_money('mentoring.plan_line', ['rate' => (int) $s['hourly_rate_minor'], 'total' => (int) $s['total_minor']], ['hours' => $s['hours_per_month'], 'months' => $s['months']]) ?>
          <?php if ($s['status'] !== 'pending_payment'): ?> · <?= e(t('mentoring.hours_used', ['used' => round((int) $s['minutes_done'] / 60, 1), 'booked' => round((int) $s['minutes_booked'] / 60, 1), 'of' => (int) $s['hours_per_month'] * (int) $s['months']])) ?><?php endif; ?></p>
        <?php if ($s['status'] === 'pending_payment'): ?><div class="topic-row__actions">
          <a class="btn btn--primary btn--sm" href="/checkout?type=mentoring&amp;booking=<?= e($s['id']) ?>"><?= e(t('market.pay_now')) ?></a>
          <form method="post" action="/handlers/mentoring-subscribe"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($s['id']) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('mentoring.cancel_request')) ?></button></form></div>
        <?php else: ?>
          <?php foreach (mentoring_sessions($s['id']) as $x): $future = strtotime($x['starts_at'] . ' UTC') > time(); ?>
            <p><?= e(tutoring_local($x['starts_at'])) ?> · <?= e(t('mentoring.minutes_n', ['n' => $x['minutes']])) ?> · <?= e($x['topic']) ?> <span class="chip"><?= e(t('tutoring.statuses.' . $x['status'])) ?></span>
              <?php if ($x['status'] === 'scheduled' && $future): ?><?php if ($x['meeting_link']): ?> <a class="btn btn--primary btn--sm" href="<?= e($x['meeting_link']) ?>" rel="noopener" target="_blank"><?= e(t('tutoring.join')) ?></a><?php endif; ?>
                <form class="inline-form" method="post" action="/handlers/mentoring-session"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($x['id']) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('tutoring.cancel')) ?></button></form><?php endif; ?></p>
            <?php if ($x['status'] === 'completed' && $x['notes']): ?><p class="muted"><strong><?= e(t('tutoring.notes_label')) ?>:</strong> <?= e($x['notes']) ?></p><?php endif; ?>
          <?php endforeach; ?>
          <div class="topic-row__actions"><a class="btn btn--secondary btn--sm" href="/parent/growth-plan?sub=<?= e($s['id']) ?>"><?= icon('target') ?> <?= e(t('mentoring.plan_view')) ?></a> <a class="btn btn--ghost btn--sm" href="/parent/escrow"><?= e(t('mentoring.see_escrow')) ?></a></div>
        <?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>

  <section aria-label="<?= e(t('mentoring.programmes')) ?>">
    <?php if ($offers === []): ?><p class="panel muted"><?= e(t('mentoring.no_programmes')) ?></p><?php endif; ?>
    <?php if ($children === [] && $offers !== []): ?><p class="panel"><a class="btn btn--primary" href="/children/add"><?= e(t('child.add_cta')) ?></a></p><?php endif; ?>
    <?php foreach ($offers as $o): $full = (int) $o['mentees'] >= (int) $o['max_mentees']; $fid = substr($o['id'], -8);
      $kids = $o['audience'] === 'special_needs' ? array_intersect_key($children, array_flip($onboarded)) : $children; ?>
      <article class="panel tutor-card">
        <div class="tutor-card__head"><h4><?= e($o['title']) ?></h4><span><span class="chip chip--<?= e($o['tier']) ?>"><?= icon('medal') ?> <?= e(t('market.tiers.' . $o['tier'])) ?></span>
          <span class="chip"><?= e(t('mentoring.audiences.' . $o['audience'])) ?></span><?php if ($o['audience'] === 'special_needs'): ?> <span class="chip chip--draw"><?= icon('lock') ?> <?= e(t('onboarding.first_chip')) ?></span><?php endif; ?></span></div>
        <p><strong><?= e($o['tutor_name']) ?></strong><?= $o['headline'] ? ' — ' . e($o['headline']) : '' ?></p>
        <p class="muted"><?= e(mb_strimwidth((string) $o['description'], 0, 360, '…')) ?></p>
        <?php if (($oa = mentoring_offer_areas($o)) !== []): ?><p><?php foreach ($oa as $ak): ?><span class="chip"><?= e(t('mentoring.areas.' . $ak . '.title')) ?></span> <?php endforeach; ?></p><?php endif; ?>
        <p><strong><?= t_money('mentoring.per_hour', ['amount' => (int) $o['hourly_rate_minor']]) ?></strong> · <?= e(t('mentoring.session_len', ['n' => $o['session_minutes']])) ?><?= $o['subject'] ? ' · ' . e($o['subject']) : '' ?>
          · <?= e(t('mentoring.places', ['n' => max(0, (int) $o['max_mentees'] - (int) $o['mentees'])])) ?></p>
        <?php if (!$full && $kids !== []): ?>
        <form class="report-controls" method="post" action="/handlers/mentoring-subscribe"><?= csrf_field() ?><input type="hidden" name="offer" value="<?= e($o['id']) ?>">
          <div class="field"><label for="ml-<?= e($fid) ?>"><?= e(t('market.child')) ?></label><select id="ml-<?= e($fid) ?>" name="learner"><?php foreach ($kids as $cid => $cn): ?><option value="<?= e($cid) ?>"><?= e($cn) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="mh-<?= e($fid) ?>"><?= e(t('mentoring.hours_per_month')) ?></label><select id="mh-<?= e($fid) ?>" name="hours"><?php foreach ($hours as $hv => $hl): ?><option value="<?= e($hv) ?>"><?= e($hl) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="mm-<?= e($fid) ?>"><?= e(t('mentoring.months')) ?></label><select id="mm-<?= e($fid) ?>" name="months"><?php foreach ($months as $mv => $mlabel): ?><option value="<?= e($mv) ?>"><?= e($mlabel) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="mn-<?= e($fid) ?>"><?= e(t('mentoring.needs_note')) ?></label><input id="mn-<?= e($fid) ?>" name="note" maxlength="800"></div>
          <button class="btn btn--primary" type="submit"><?= e(t('mentoring.subscribe')) ?></button></form>
        <?php elseif ($full): ?><p class="muted"><?= e(t('mentoring.full')) ?></p>
        <?php elseif ($children !== []): ?><p class="alert alert--info"><?= icon('lock') ?> <?= e(t('onboarding.book_after')) ?> <a href="#onboarding"><?= e(t('onboarding.book_after_cta')) ?></a></p><?php endif; ?>
      </article>
    <?php endforeach; ?></section>
?>
</section>
