<?php
/** IQSkool — sponsor home (/sponsor): who you sponsor, seats funded and in use, schools reached, prizes, and shortcuts. Totals only, no child data. Roles: sponsor · Step 3.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/sponsor', function (array $user): void {
    $sp = sponsor_for_user($user);
    if ($sp === null) {
        view('partials/empty-state', ['text' => t('console.sponsor.none')]);
        return;
    }
    $im = sponsor_impact($sp['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e($sp['name']) ?></h2>
    <p><span class="chip chip--gold"><?= e(t('console.sponsor.tier.' . $sp['tier'])) ?></span><?php if ($sp['season_name']): ?> <span class="chip"><?= e(t('console.sponsor.season', ['name' => $sp['season_name']])) ?></span><?php endif; ?></p>
    <p class="muted"><?= e(t('console.sponsor.lead')) ?></p>
    <div class="stats stats--small">
      <?php foreach (['seats', 'used', 'orgs', 'learners', 'prizes'] as $k): ?><div class="stat"><p class="stat__label"><?= e(t('console.sponsor.stats.' . $k)) ?></p><p class="stat__value"><?= e($k === 'learners' ? sponsor_count($im[$k]) : number_format($im[$k])) ?></p></div><?php endforeach; ?>
      <div class="stat"><p class="stat__label"><?= e(t('console.sponsor.stats.prize_value')) ?></p><p class="stat__value"><?= e(format_money($im['prize_value'])) ?></p></div></div></section>
  <div class="grid grid--3">
    <a class="panel link-card" href="/sponsor/seats"><h3><?= icon('building') ?> <?= e(t('console.sponsor.seats_title')) ?></h3><p class="muted"><?= e(t('console.sponsor.seats_lead')) ?></p></a>
    <a class="panel link-card" href="/sponsor/prizes"><h3><?= icon('trophy') ?> <?= e(t('console.sponsor.prizes_title')) ?></h3><p class="muted"><?= e(t('console.sponsor.prizes_lead')) ?></p></a>
    <a class="panel link-card" href="/sponsor/impact"><h3><?= icon('chart') ?> <?= e(t('console.sponsor.impact_title')) ?></h3><p class="muted"><?= e(t('console.sponsor.impact_lead')) ?></p></a></div>
<?php });
