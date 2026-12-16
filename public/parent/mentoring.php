<?php
/**
 * IQSkool — mentoring (/parent/mentoring?audience=): premium one-to-one mentoring by approved platinum and gold EdNet
 * tutors for children with special educational needs, gifted children, intensive exam coaching, and career or study-skills
 * mentoring. Billed per hour (hours per month × 1 or 3 months), paid upfront and held in escrow; unused hours come back.
 * Roles: parent · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/mentoring', function (array $user): void {
    $children = billing_payable_learners($user);
    $audience = in_array($_GET['audience'] ?? '', MENTORING_AUDIENCES, true) ? (string) $_GET['audience'] : '';
    $offers = mentoring_browse($audience);
    $subs = mentoring_subs_for_payer($user['id']);
    $hours = array_combine((array) config('payments.mentoring_hours'), array_map(fn ($h) => t('mentoring.hours_n', ['n' => $h]), (array) config('payments.mentoring_hours')));
    $months = array_combine((array) config('payments.mentoring_months'), array_map(fn ($m) => t_count('mentoring.months_n', (int) $m), (array) config('payments.mentoring_months'))); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.family_title')) ?></h2><p class="muted"><?= e(t('mentoring.family_lead')) ?></p>
    <form class="report-controls" method="get" action="/parent/mentoring">
      <?php view('partials/field', ['name' => 'audience', 'label' => t('mentoring.audience'), 'type' => 'select', 'options' => ['' => t('mentoring.all_audiences')] + t_list('mentoring.audiences'), 'errors' => [], 'old' => ['audience' => $audience]]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('market.search')) ?></button></form>
    <p class="field__hint"><?= icon('shield') ?> <?= e(t('mentoring.safeguard_note')) ?></p></section>

  <?php if ($subs !== []): ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.my_subs')) ?></h2><ul class="list-plain">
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

  <section><h2 class="section-title"><?= e(t('mentoring.programmes')) ?></h2>
    <?php if ($offers === []): ?><p class="panel muted"><?= e(t('mentoring.no_programmes')) ?></p><?php endif; ?>
    <?php if ($children === [] && $offers !== []): ?><p class="panel"><a class="btn btn--primary" href="/children/add"><?= e(t('child.add_cta')) ?></a></p><?php endif; ?>
    <?php foreach ($offers as $o): $full = (int) $o['mentees'] >= (int) $o['max_mentees']; $fid = substr($o['id'], -8); ?>
      <article class="panel tutor-card">
        <div class="tutor-card__head"><h3><?= e($o['title']) ?></h3><span><span class="chip chip--<?= e($o['tier']) ?>"><?= icon('medal') ?> <?= e(t('market.tiers.' . $o['tier'])) ?></span>
          <span class="chip"><?= e(t('mentoring.audiences.' . $o['audience'])) ?></span></span></div>
        <p><strong><?= e($o['tutor_name']) ?></strong><?= $o['headline'] ? ' — ' . e($o['headline']) : '' ?></p>
        <p class="muted"><?= e(mb_strimwidth((string) $o['description'], 0, 360, '…')) ?></p>
        <?php if (($oa = mentoring_offer_areas($o)) !== []): ?><p><?php foreach ($oa as $ak): ?><span class="chip"><?= e(t('mentoring.areas.' . $ak . '.title')) ?></span> <?php endforeach; ?></p><?php endif; ?>
        <p><strong><?= t_money('mentoring.per_hour', ['amount' => (int) $o['hourly_rate_minor']]) ?></strong> · <?= e(t('mentoring.session_len', ['n' => $o['session_minutes']])) ?><?= $o['subject'] ? ' · ' . e($o['subject']) : '' ?>
          · <?= e(t('mentoring.places', ['n' => max(0, (int) $o['max_mentees'] - (int) $o['mentees'])])) ?></p>
        <?php if (!$full && $children !== []): ?>
        <form class="report-controls" method="post" action="/handlers/mentoring-subscribe"><?= csrf_field() ?><input type="hidden" name="offer" value="<?= e($o['id']) ?>">
          <div class="field"><label for="ml-<?= e($fid) ?>"><?= e(t('market.child')) ?></label><select id="ml-<?= e($fid) ?>" name="learner"><?php foreach ($children as $cid => $cn): ?><option value="<?= e($cid) ?>"><?= e($cn) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="mh-<?= e($fid) ?>"><?= e(t('mentoring.hours_per_month')) ?></label><select id="mh-<?= e($fid) ?>" name="hours"><?php foreach ($hours as $hv => $hl): ?><option value="<?= e($hv) ?>"><?= e($hl) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="mm-<?= e($fid) ?>"><?= e(t('mentoring.months')) ?></label><select id="mm-<?= e($fid) ?>" name="months"><?php foreach ($months as $mv => $mlabel): ?><option value="<?= e($mv) ?>"><?= e($mlabel) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="mn-<?= e($fid) ?>"><?= e(t('mentoring.needs_note')) ?></label><input id="mn-<?= e($fid) ?>" name="note" maxlength="800"></div>
          <button class="btn btn--primary" type="submit"><?= e(t('mentoring.subscribe')) ?></button></form>
        <?php elseif ($full): ?><p class="muted"><?= e(t('mentoring.full')) ?></p><?php endif; ?>
      </article>
    <?php endforeach; ?></section>
<?php });
