<?php
/**
 * IQSkool — tutor home (/tutor): marketplace eligibility (appraisal rank and required courses), tier perks,
 * learners and earnings at a glance. Roles: tutor · Step 4.x · includes/marketplace_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor', function (array $user): void {
    $e = market_refresh_tutor($user['id']);
    $pending = (int) (db_one("SELECT COALESCE(SUM(amount_minor), 0) AS s FROM en_payouts WHERE tutor_user_id = ? AND status IN ('pending','approved')", [$user['id']])['s'] ?? 0);
    $published = (int) (db_one("SELECT COUNT(*) AS n FROM en_tutor_subjects WHERE tutor_user_id = ? AND status = 'published'", [$user['id']])['n'] ?? 0);
    $catalog = cpd_catalog();
    $upcoming = tutoring_upcoming_for_tutor($user['id']);
    $reviews = tutoring_reviews($user['id']); ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><?= e(t('market.home_title')) ?></p>
      <h2 class="panel__title"><?= e($e['eligible'] ? t('market.eligible', ['tier' => t('market.tiers.' . $e['tier'])]) : t('market.not_eligible')) ?></h2>
      <p class="muted"><?= e(t('market.home_lead')) ?></p></div>
    <?php if ($e['tier']): ?><span class="chip chip--<?= e($e['tier']) ?>"><?= icon('medal') ?> <?= e(t('market.tier_short.' . $e['tier'])) ?></span><?php endif; ?>
  </section>
  <section class="stats">
    <div class="stat"><p class="stat__label"><?= e(t('market.stats_learners')) ?></p><p class="stat__value"><?= e(count(market_active_bookings($user['id']))) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('market.stats_subjects')) ?></p><p class="stat__value"><?= e($published) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('market.stats_pending')) ?></p><p class="stat__value"><?= e(format_money($pending)) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('tutoring.stats_upcoming')) ?></p><p class="stat__value"><?= e(count($upcoming)) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('tutoring.stats_rating')) ?></p><p class="stat__value"><?= e($reviews['average'] === null ? '—' : $reviews['average'] . ' / 5') ?></p></div>
  </section>
  <?php if ($upcoming): ?><section class="panel"><h2 class="panel__title"><?= e(t('tutoring.upcoming')) ?></h2><ul class="list-plain">
    <?php foreach (array_slice($upcoming, 0, 4) as $s): ?><li class="row-card"><span><strong><?= e(tutoring_local($s['starts_at'])) ?></strong> · <?= e($s['learner_name']) ?> · <?= e($s['topic']) ?></span><a class="btn btn--secondary btn--sm" href="/tutor/sessions"><?= e(t('tutoring.sessions_title')) ?></a></li><?php endforeach; ?>
  </ul></section><?php endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('market.criteria')) ?></h2>
    <ul class="criteria">
      <li><?= icon($e['score'] !== null ? 'check' : 'alert', $e['score'] !== null ? 'is-met' : 'is-missing') ?><span><?= e(t('market.c_appraisal')) ?><br>
        <small class="muted"><?= e($e['score'] !== null ? t('market.score', ['score' => $e['score'], 'rank' => $e['rank'], 'total' => $e['total'], 'pct' => $e['percentile']]) : t('market.no_score')) ?></small></span></li>
      <li><?= icon($e['tier'] ? 'check' : 'alert', $e['tier'] ? 'is-met' : 'is-missing') ?><span><?= e(t('market.c_rank')) ?></span></li>
      <li><?= icon($e['courses_missing'] === [] ? 'check' : 'alert', $e['courses_missing'] === [] ? 'is-met' : 'is-missing') ?><span><?= e(t('market.c_courses', ['list' => implode(', ', array_map(fn ($s) => $catalog[$s]['title'] ?? $s, MARKET_REQUIRED_COURSES))])) ?>
        <?php foreach ($e['courses_missing'] as $s): ?><br><a href="/courses/course?slug=<?= e($s) ?>"><?= e(t('market.take_course')) ?>: <?= e($catalog[$s]['title'] ?? $s) ?></a><?php endforeach; ?></span></li>
    </ul>
    <?php foreach ($e['reasons'] as $r): ?><p class="alert alert--warning"><?= e(t('market.reasons.' . $r)) ?></p><?php endforeach; ?>
    <?php if ($e['tier']): ?>
      <h3><?= e(t('market.perks')) ?></h3>
      <ul class="feature-list">
        <li class="feature-list__item"><?= icon('star') ?><span><?= e(t('market.perk_royalty', ['pct' => (int) config('payments.royalty_share_bps.' . $e['tier']) / 100])) ?></span></li>
        <li class="feature-list__item"><?= icon('wallet') ?><span><?= e(t('market.perk_fee', ['pct' => (int) config('payments.tutoring_fee_bps.' . $e['tier']) / 100])) ?></span></li>
        <li class="feature-list__item"><?= icon('users') ?><span><?= e(t('market.perk_max', ['n' => MARKET_MAX_STUDENTS[$e['tier']]])) ?></span></li>
      </ul>
    <?php endif; ?>
    <p class="form-actions"><a class="btn btn--primary" href="/tutor/listing"><?= e(t('market.listing_title')) ?></a> <a class="btn btn--secondary" href="/tutor/subjects"><?= e(t('market.subjects_title')) ?></a></p>
  </section>
<?php });
