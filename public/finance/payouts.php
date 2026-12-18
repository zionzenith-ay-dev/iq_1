<?php
/**
 * IQSkool — finance: tutor payouts (/finance/payouts): calculate monthly royalties and eTutor class payouts, approve
 * pending payouts (escrow releases, eTutor months, royalties), then send them — one transfer per educator — through
 * the payout provider (Paystack Transfers, Kuda, or a bank file for manual upload). The person who approves cannot send.
 * Roles: finance, admin · Step 4.x · docs/paystack-integration.md §8–9
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/payouts', function (array $user): void {
    $period = gmdate('Y-m');
    $payouts = market_all_payouts();
    $flight = payouts_in_flight();
    $provider = payout_provider();
    $counts = array_count_values(array_column($payouts, 'status')); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.finance_title')) ?></h2><p class="muted"><?= e(t('market.finance_lead')) ?></p>
    <form method="post" action="/handlers/royalties-run"><?= csrf_field() ?><input type="hidden" name="period" value="<?= e($period) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t('market.run', ['period' => $period])) ?></button></form>
    <?php $last = etutor_period_shift(etutor_period(), -1); ?>
    <form method="post" action="/handlers/etutor-payouts-run"><?= csrf_field() ?><input type="hidden" name="period" value="<?= e($last) ?>">
      <button class="btn btn--secondary" type="submit"><?= e(t('etutor.run_payouts', ['period' => $last])) ?></button></form>
    <p class="field__hint"><?= e(t('etutor.run_payouts_hint')) ?></p></section>
  <section class="panel" id="send"><h2 class="panel__title"><?= e(t('escrow.send_title')) ?></h2>
    <p class="muted"><?= e(t('escrow.send_lead', ['provider' => t('escrow.providers.' . $provider)])) ?></p>
    <div class="topic-row__actions">
      <form method="post" action="/handlers/payouts"><?= csrf_field() ?><input type="hidden" name="action" value="approve">
        <button class="btn btn--secondary" type="submit"><?= e(t('escrow.approve_n', ['n' => (int) ($counts['pending'] ?? 0) + (int) ($counts['failed'] ?? 0)])) ?></button></form>
      <form method="post" action="/handlers/payouts"><?= csrf_field() ?><input type="hidden" name="action" value="send">
        <button class="btn btn--primary" type="submit"><?= e(t('escrow.send_n', ['n' => (int) ($counts['approved'] ?? 0)])) ?></button></form>
      <?php if ($provider === 'manual' && $flight !== []): ?><form method="post" action="/handlers/payouts"><?= csrf_field() ?><input type="hidden" name="action" value="bank_file">
        <button class="btn btn--ghost" type="submit"><?= e(t('escrow.bank_file')) ?></button></form><?php endif; ?>
    </div>
    <p class="field__hint"><?= e(t('escrow.two_people')) ?></p>
    <?php if ($flight !== []): ?><h3><?= e(t('escrow.in_flight')) ?></h3><ul class="list-plain">
      <?php foreach ($flight as $f): ?><li class="row-card"><span><strong><?= e($f['tutor_name']) ?></strong> · <?= e(format_money((int) $f['total'])) ?><br><small class="muted"><?= e($f['transfer_ref']) ?></small></span>
        <form class="inline-form" method="post" action="/handlers/payouts"><?= csrf_field() ?><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="ref" value="<?= e($f['transfer_ref']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('escrow.mark_paid')) ?></button></form></li><?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel"><?php view('partials/earnings', ['payouts' => $payouts, 'showTutor' => true]); ?></section>
<?php });
