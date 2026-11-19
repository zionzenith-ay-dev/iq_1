<?php
/** IQSkool — finance: tutor payouts (/finance/payouts): calculate monthly royalties and review pending payouts. Roles: finance, admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/payouts', function (array $user): void {
    $period = gmdate('Y-m');
    $payouts = market_all_payouts(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.finance_title')) ?></h2><p class="muted"><?= e(t('market.finance_lead')) ?></p>
    <form method="post" action="/handlers/royalties-run"><?= csrf_field() ?><input type="hidden" name="period" value="<?= e($period) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t('market.run', ['period' => $period])) ?></button></form></section>
  <section class="panel"><?php view('partials/earnings', ['payouts' => $payouts, 'showTutor' => true]); ?></section>
<?php });
