<?php
/**
 * IQSkool — the educator’s eTutor hub (/teach/etutor): registration links to share with students and families (optionally pointing to
 * a plan or one of your classes), the students who joined through them, your eTutoring classes (cohort, private or
 * special-needs class at the IQSkool price for the level band), what you earn by tier, eTutor earnings, and getting
 * paid (identity check and bank account). Roles: teacher, tutor · Step 2.4 · docs/CLIENT_REQUIREMENTS.md FR-EN-15–17
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/teach/etutor', function (array $user): void {
    $links = etutor_links($user['id']);
    $students = etutor_students($user['id']);
    $offers = etutor_offers($user['id']);
    $earn = etutor_earnings($user['id']);
    $editId = (string) ($_GET['edit'] ?? '');
    $edit = null;
    foreach ($offers as $o) {
        if ($o['id'] === $editId) {
            $edit = $o;
        }
    }
    [$lErr, $lOld] = form_state('etutor_link');
    [$oErr, $oOld] = form_state('etutor_offer');
    if ($oOld === [] && $edit !== null) {
        $oOld = $edit;
    }
    $tier = etutor_tier($user['id']);
    $rate = etutor_rate($tier);
    $plans = ['' => t('etutor.plan_none')] + etutor_plan_choices();
    $classChoices = ['' => t('etutor.class_none')];
    foreach ($offers as $o) {
        if ($o['status'] !== 'closed') {
            $classChoices[$o['id']] = $o['title'];
        }
    }
    $bands = ['' => t('auth.register.choose')];
    foreach (array_keys(ETUTOR_BANDS) as $b) {
        $bands[$b] = t('etutor.bands.' . $b);
    }
    $kinds = [];
    foreach (ETUTOR_KINDS as $k) {
        $kinds[$k] = t('etutor.kinds.' . $k, ['special' => format_money(etutor_band_price('jr-elem', 'special')[1])]);
    }
    $pct = fn ($bps) => rtrim(rtrim(number_format((int) $bps / 100, 2, '.', ''), '0'), '.');
    $minutes = [];
    foreach (TUTORING_MINUTES as $m) {
        $minutes[$m] = t('etutor.minutes_n', ['n' => $m]);
    }
    view('partials/etutor-head', ['role' => 'teach', 'active' => 'hub', 'educatorId' => $user['id'], 'title' => t('etutor.hub_title'), 'lead' => t('etutor.hub_lead')]); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('wallet') ?> <?= e(t('etutor.head_money')) ?></h2>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('etutor.stat_students')) ?></p><p class="stat__value"><?= e((string) count($students)) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('etutor.stat_classes')) ?></p><p class="stat__value"><?= e((string) count(array_filter($offers, fn ($o) => $o['status'] === 'open'))) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('etutor.stat_pending')) ?></p><p class="stat__value"><?= e(format_money($earn['pending'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('etutor.stat_paid')) ?></p><p class="stat__value"><?= e(format_money($earn['paid'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('etutor.stat_tier')) ?></p><p class="stat__value"><?= e(t('etutor.tier_' . $tier)) ?></p></div>
    </div>
    <p><a class="btn btn--secondary" href="/teach/etutor/classroom"><?= e(t('etutor.open_classroom')) ?></a></p>
  </section>

  <section class="panel" aria-labelledby="et-links"><h2 class="panel__title" id="et-links"><?= e(t('etutor.links_title')) ?></h2>
    <p class="muted"><?= e(t('etutor.links_lead_tier', ['plan' => $pct($rate['register_plan_bps']), 'addon' => $pct($rate['register_addon_bps']), 'months' => (int) $rate['register_months'], 'own' => $pct($rate['own_bps'])])) ?></p>
    <form class="form" method="post" action="/handlers/etutor-link" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'label', 'label' => t('etutor.link_label'), 'errors' => $lErr, 'old' => $lOld, 'required' => true, 'hint' => t('etutor.link_label_hint')]); ?>
        <?php view('partials/field', ['name' => 'plan_code', 'label' => t('etutor.link_plan'), 'type' => 'select', 'options' => $plans, 'errors' => $lErr, 'old' => $lOld]); ?>
        <?php view('partials/field', ['name' => 'offer_id', 'label' => t('etutor.link_class'), 'type' => 'select', 'options' => $classChoices, 'errors' => $lErr, 'old' => $lOld, 'hint' => t('etutor.link_class_hint')]); ?>
        <?php view('partials/field', ['name' => 'max_uses', 'label' => t('etutor.link_max'), 'type' => 'number', 'errors' => $lErr, 'old' => $lOld, 'hint' => t('etutor.optional')]); ?>
        <?php view('partials/field', ['name' => 'expires_days', 'label' => t('etutor.link_days'), 'type' => 'number', 'errors' => $lErr, 'old' => $lOld, 'hint' => t('etutor.optional')]); ?>
      </div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('etutor.link_create')) ?></button></p>
    </form>
    <?php if ($links === []): ?><p class="muted"><?= e(t('etutor.links_none')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('etutor.links_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('etutor.link_label')) ?></th><th scope="col"><?= e(t('etutor.link_url')) ?></th><th scope="col"><?= e(t('etutor.link_goes_to')) ?></th><th scope="col"><?= e(t('etutor.link_joined')) ?></th><th scope="col"><?= e(t('etutor.link_status')) ?></th></tr></thead>
      <tbody><?php foreach ($links as $l): $problem = etutor_link_problem($l); ?>
        <tr><td><?= e($l['label']) ?></td>
          <td><label class="visually-hidden" for="lk-<?= e($l['id']) ?>"><?= e(t('etutor.link_url')) ?> — <?= e($l['label']) ?></label><input id="lk-<?= e($l['id']) ?>" class="input-sm" readonly value="<?= e(etutor_join_url($l['code'])) ?>"><br><small class="muted"><?= e(t('etutor.code', ['code' => $l['code']])) ?></small></td>
          <td><?= e($l['offer_title'] ?? ($l['plan_code'] ? ($plans[$l['plan_code']] ?? $l['plan_code']) : t('etutor.goes_join'))) ?></td>
          <td><?= e((string) $l['joined']) ?><?= $l['max_uses'] !== null ? ' / ' . e((string) $l['max_uses']) : '' ?></td>
          <td><span class="chip"><?= e(t('etutor.link_' . ($problem ?? 'ok'))) ?></span>
            <form class="form form--inline" method="post" action="/handlers/etutor-link"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($l['id']) ?>"><input type="hidden" name="action" value="<?= (int) $l['active'] === 1 ? 'off' : 'on' ?>">
              <button class="btn btn--ghost btn--sm" type="submit"><?= e(t((int) $l['active'] === 1 ? 'etutor.link_turn_off' : 'etutor.link_turn_on')) ?><span class="visually-hidden"> — <?= e($l['label']) ?></span></button></form></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="et-students"><h2 class="panel__title" id="et-students"><?= e(t('etutor.students_title')) ?></h2>
    <?php if ($students === []): ?><p class="muted"><?= e(t('etutor.students_none')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('etutor.students_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('etutor.student')) ?></th><th scope="col"><?= e(t('etutor.plan')) ?></th><th scope="col"><?= e(t('etutor.mastered')) ?></th><th scope="col"><?= e(t('etutor.attended')) ?></th><th scope="col"><?= e(t('etutor.joined_on')) ?></th><th scope="col"><span class="visually-hidden"><?= e(t('etutor.actions')) ?></span></th></tr></thead>
      <tbody><?php foreach ($students as $s): ?>
        <tr><td><?= e($s['display_name']) ?></td><td><?= e($s['plan']) ?></td><td><?= e((string) $s['mastered']) ?></td><td><?= e((string) $s['attended']) ?></td>
          <td><?= e(tutoring_local($s['joined_at'], 'j M Y')) ?><?= $s['link_label'] ? '<br><small class="muted">' . e($s['link_label']) . '</small>' : '' ?></td>
          <td><form class="form form--inline" method="post" action="/handlers/etutor-student"><?= csrf_field() ?><input type="hidden" name="learner" value="<?= e($s['learner_id']) ?>"><input type="hidden" name="educator" value="<?= e($user['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('etutor.remove')) ?><span class="visually-hidden"> — <?= e($s['display_name']) ?></span></button></form></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="et-classes"><h2 class="panel__title" id="et-classes"><?= e(t('etutor.classes_title')) ?></h2>
    <p class="muted"><?= e(t('etutor.classes_lead_tier', ['tier' => t('etutor.tier_' . $tier), 'own' => $pct($rate['own_bps']), 'assigned' => $pct($rate['assigned_bps']), 'max' => (int) $rate['max_students'], 'min' => (int) config('payments.etutor_cohort_min', 5)])) ?></p>
    <div class="table-wrap"><table class="table"><caption><?= e(t('etutor.earn_table', ['tier' => t('etutor.tier_' . $tier)])) ?></caption>
      <thead><tr><th scope="col"><?= e(t('etutor.band')) ?></th><th scope="col" class="num"><?= e(t('etutor.family_pays')) ?></th><th scope="col" class="num"><?= e(t('etutor.you_own')) ?></th><th scope="col" class="num"><?= e(t('etutor.you_assigned')) ?></th></tr></thead>
      <tbody><?php foreach (etutor_earnings_table($tier) as $b => [$price, $own, $asg]): ?><tr><th scope="row"><?= e(t('etutor.bands.' . $b)) ?></th><td class="num"><?= e(format_money($price)) ?></td><td class="num"><?= e(format_money($own)) ?></td><td class="num"><?= e(format_money($asg)) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <p class="field__hint"><?= e(t('etutor.earn_hint', ['private_elem' => format_money(etutor_band_price('jr-elem', 'private')[0]), 'private_high' => format_money(etutor_band_price('sr-high', 'private')[0]), 'special' => format_money(etutor_band_price('jr-elem', 'special')[1])])) ?></p>
    <?php if (!etutor_can_teach_live($user['id'])): ?><p class="alert alert--info" role="status"><?= e(t('etutor.need_safeguarding')) ?> <a href="/courses/course?slug=safeguarding-essentials"><?= e(t('etutor.take_course')) ?></a></p><?php endif; ?>
    <?php if ($offers !== []): ?><ul class="list-plain"><?php foreach ($offers as $o): ?>
      <li class="row-card"><span><strong><?= e($o['title']) ?></strong> <span class="chip"><?= e(t('etutor.status_' . $o['status'])) ?></span><br>
        <small class="muted"><?= $o['price_band'] ? e(t('etutor.bands.' . $o['price_band'])) . ' · ' . e(t('etutor.kinds_short.' . $o['class_kind'])) . ' · ' : '' ?><?= e(t('etutor.class_line', ['subject' => $o['subject'], 'n' => $o['lessons_per_month'], 'min' => $o['lesson_minutes'], 'price' => format_money((int) $o['monthly_price_minor'])])) ?> ·
          <?= e(t('etutor.places', ['n' => $o['active_students'], 'max' => $o['max_students']])) ?><?= $o['class_kind'] === 'cohort' && $o['status'] === 'open' && (int) $o['active_students'] < (int) config('payments.etutor_cohort_min', 5) ? ' · ' . e(t('etutor.below_min', ['min' => (int) config('payments.etutor_cohort_min', 5)])) : '' ?><?= (int) $o['waiting'] > 0 ? ' · ' . e(t('etutor.waiting', ['n' => $o['waiting']])) : '' ?></small></span>
        <a class="btn btn--ghost btn--sm" href="/teach/etutor?edit=<?= e($o['id']) ?>#et-class-form"><?= e(t('etutor.edit')) ?><span class="visually-hidden"> — <?= e($o['title']) ?></span></a></li>
    <?php endforeach; ?></ul><?php endif; ?>
    <h3 id="et-class-form"><?= e(t($edit ? 'etutor.class_edit' : 'etutor.class_new')) ?></h3>
    <form class="form" method="post" action="/handlers/etutor-offer" novalidate><?= csrf_field() ?><?php if ($edit): ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif; ?>
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'title', 'label' => t('etutor.class_title'), 'errors' => $oErr, 'old' => $oOld, 'required' => true, 'hint' => t('etutor.class_title_hint')]); ?>
        <?php view('partials/field', ['name' => 'subject', 'label' => t('etutor.subject'), 'errors' => $oErr, 'old' => $oOld, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'price_band', 'label' => t('etutor.band'), 'type' => 'select', 'options' => $bands, 'errors' => $oErr, 'old' => $oOld, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'class_kind', 'label' => t('etutor.class_kind'), 'type' => 'select', 'options' => $kinds, 'errors' => $oErr, 'old' => $oOld, 'hint' => t('etutor.class_kind_hint')]); ?>
        <?php view('partials/field', ['name' => 'lessons_per_month', 'label' => t('etutor.lessons_per_month'), 'type' => 'number', 'errors' => $oErr, 'old' => $oOld, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'lesson_minutes', 'label' => t('etutor.lesson_minutes'), 'type' => 'select', 'options' => $minutes, 'errors' => $oErr, 'old' => $oOld]); ?>
        <?php view('partials/field', ['name' => 'max_students', 'label' => t('etutor.max_students'), 'type' => 'number', 'errors' => $oErr, 'old' => $oOld, 'required' => true, 'hint' => t('etutor.max_students_hint', ['max' => (int) $rate['max_students'], 'min' => (int) config('payments.etutor_cohort_min', 5)])]); ?>
        <?php view('partials/field', ['name' => 'room_url', 'label' => t('etutor.room_url'), 'type' => 'url', 'errors' => $oErr, 'old' => $oOld, 'hint' => t('etutor.room_url_hint')]); ?>
      </div>
      <?php view('partials/field', ['name' => 'description', 'label' => t('etutor.description'), 'type' => 'textarea', 'errors' => $oErr, 'old' => $oOld]); ?>
      <p class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="save"><?= e(t('etutor.save')) ?></button>
        <button class="btn btn--primary" type="submit" name="action" value="open"><?= e(t('etutor.save_open')) ?></button>
        <?php if ($edit && $edit['status'] !== 'closed'): ?><button class="btn btn--ghost" type="submit" name="action" value="close"><?= e(t('etutor.close_class')) ?></button><?php endif; ?></p>
    </form>
  </section>
  <?php view('partials/payout-setup', ['user' => $user, 'back' => '/teach/etutor']); ?>
<?php });
