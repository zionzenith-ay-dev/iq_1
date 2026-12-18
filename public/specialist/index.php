<?php
/**
 * IQSkool — specialist home (/specialist, PL-075): for approved mentors with the special-needs specialism. Numbers at a
 * glance (onboarding waiting, booked, children in programmes, sessions this week), the next onboarding sessions and
 * mentoring sessions, and links to the onboarding desk, mentees and programmes (/tutor/mentoring).
 * Roles: specialist · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/specialist', function (array $user): void {
    $q = onboarding_queue($user);
    $subs = array_values(array_filter(mentoring_subs_for_tutor($user['id']), fn (array $s): bool => $s['status'] === 'active'));
    $upcoming = mentoring_upcoming_for_tutor($user['id']);
    $offers = mentoring_offers_for($user['id']);
    $s = 'specialist'; ?>
  <section class="panel specialist-hero"><h2 class="panel__title"><?= icon('heart') ?> <?= e(t("$s.home_title", ['name' => $user['name']])) ?></h2><p class="muted"><?= e(t("$s.home_lead")) ?></p>
    <div class="topic-row__actions"><a class="btn btn--primary" href="/specialist/onboarding"><?= icon('clipboard') ?> <?= e(t("$s.open_desk")) ?></a>
      <a class="btn btn--secondary" href="/specialist/mentees"><?= icon('users') ?> <?= e(t("$s.open_mentees")) ?></a>
      <a class="btn btn--ghost" href="/tutor/mentoring#programme"><?= icon('briefcase') ?> <?= e(t("$s.open_programmes")) ?></a></div></section>
  <section class="stats">
    <div class="stat"><p class="stat__label"><?= e(t("$s.stat_waiting")) ?></p><p class="stat__value"><?= e(count($q['requested'])) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t("$s.stat_booked")) ?></p><p class="stat__value"><?= e(count($q['scheduled'])) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t("$s.stat_mentees")) ?></p><p class="stat__value"><?= e(count($subs)) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t("$s.stat_programmes")) ?></p><p class="stat__value"><?= e(count($offers)) ?></p></div>
  </section>
  <div class="grid grid--2">
    <section class="panel"><h2 class="panel__title"><?= icon('calendar') ?> <?= e(t("$s.next_onboarding")) ?></h2>
      <?php if ($q['scheduled'] === [] && $q['requested'] === []): ?><p class="muted"><?= e(t("$s.none_onboarding")) ?></p><?php endif; ?>
      <ul class="data-list"><?php foreach (array_slice(array_merge($q['scheduled'], $q['requested']), 0, 5) as $r): ?>
        <li class="data-list__row"><span class="data-list__main"><strong><?= e($r['learner_name']) ?></strong><small class="muted"><?= e(implode(' · ', array_map(fn ($n) => t("onboarding.needs.$n"), $r['needs']))) ?></small></span>
          <span class="data-list__meta"><?= $r['status'] === 'scheduled' ? e(tutoring_local((string) $r['scheduled_at'])) : '<span class="chip">' . e(t('onboarding.statuses.requested')) . '</span>' ?></span>
          <a class="btn btn--secondary btn--sm" href="/specialist/onboarding#onb-<?= e(substr($r['id'], -8)) ?>"><?= e(t("$s.open")) ?><span class="visually-hidden"> · <?= e($r['learner_name']) ?></span></a></li>
      <?php endforeach; ?></ul></section>
    <section class="panel"><h2 class="panel__title"><?= icon('clock') ?> <?= e(t("$s.next_sessions")) ?></h2>
      <?php if ($upcoming === []): ?><p class="muted"><?= e(t("$s.none_sessions")) ?></p><?php endif; ?>
      <ul class="data-list"><?php foreach (array_slice($upcoming, 0, 5) as $x): ?>
        <li class="data-list__row"><span class="data-list__main"><strong><?= e((string) ($x['learner_name'] ?? '')) ?></strong><small class="muted"><?= e((string) $x['topic']) ?></small></span>
          <span class="data-list__meta"><?= e(tutoring_local((string) $x['starts_at'])) ?> · <?= e(t('mentoring.minutes_n', ['n' => $x['minutes']])) ?></span></li>
      <?php endforeach; ?></ul></section>
  </div>
<?php });
