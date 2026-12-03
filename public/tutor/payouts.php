<?php
/**
 * IQSkool — tutor earnings (/tutor/payouts): money held in escrow for classes still to teach, classes delivered and waiting
 * for the family's dispute window, payouts and their status, subject royalties, the identity check (KYC) and the bank
 * account payouts go to.
 * Roles: tutor · Step 4.x · docs/billing.md §9e
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/payouts', function (array $user): void {
    $earn = market_earnings($user['id']);
    $totals = escrow_tutor_totals($user['id']);
    $holds = escrow_holds_for_tutor($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('escrow.tutor_title')) ?></h2><p class="muted"><?= e(t('escrow.tutor_lead', ['hours' => (int) config('payments.escrow.dispute_hours', 48)])) ?></p>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_held')) ?></p><p class="stat__value"><?= e(format_money($totals['held'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_waiting')) ?></p><p class="stat__value"><?= e(format_money($totals['waiting'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_released')) ?></p><p class="stat__value"><?= e(format_money($totals['released'])) ?></p></div>
    </div>
    <?php if ($holds !== []): ?>
    <table class="table"><caption class="visually-hidden"><?= e(t('escrow.holds')) ?></caption><thead><tr><th><?= e(t('escrow.col_for')) ?></th><th><?= e(t('escrow.col_kind')) ?></th><th class="num"><?= e(t('escrow.col_delivered')) ?></th><th class="num"><?= e(t('escrow.col_held')) ?></th><th><?= e(t('escrow.col_status')) ?></th></tr></thead><tbody>
      <?php foreach ($holds as $h): ?><tr><td><?= e((string) $h['learner_name']) ?></td><td><?= e(t('escrow.sources.' . $h['source_type'])) ?></td>
        <td class="num"><?= e(t('escrow.units.' . $h['unit'], ['n' => (int) $h['units_released'], 'of' => (int) $h['units_total']])) ?></td>
        <td class="num"><?= e(format_money(escrow_held_minor($h))) ?></td><td><span class="chip"><?= e(t('escrow.statuses.' . $h['status'])) ?></span></td></tr><?php endforeach; ?>
    </tbody></table>
    <?php endif; ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.earnings_title')) ?></h2><p class="muted"><?= e(t('market.earnings_lead')) ?></p>
    <?php view('partials/earnings', ['payouts' => $earn['payouts'], 'showTutor' => false]); ?></section>
  <?php view('partials/payout-setup', ['user' => $user, 'back' => '/tutor/payouts']); ?>
  <?php if ($earn['royalties'] !== []): ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.royalties')) ?></h2>
    <ul class="list-plain"><?php foreach ($earn['royalties'] as $r): ?>
      <li class="row-card"><span><strong><?= e($r['title']) ?></strong> · <?= e($r['period']) ?><br><small class="muted"><?= e(t('market.learners_n', ['n' => $r['learners']])) ?> · <?= e(t('market.minutes', ['n' => $r['learner_minutes']])) ?> · <?= e(t('market.share', ['pct' => (int) $r['share_bps'] / 100])) ?></small></span>
        <strong><?= e(format_money((int) $r['amount_minor'])) ?></strong></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>
<?php });
