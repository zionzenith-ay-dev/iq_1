<?php
/** IQSkool — tutor earnings (/tutor/payouts): monthly tutoring payouts and subject royalties. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/payouts', function (array $user): void {
    $earn = market_earnings($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.earnings_title')) ?></h2><p class="muted"><?= e(t('market.earnings_lead')) ?></p>
    <?php view('partials/earnings', ['payouts' => $earn['payouts'], 'showTutor' => false]); ?></section>
  <?php if ($earn['royalties'] !== []): ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.royalties')) ?></h2>
    <ul class="list-plain"><?php foreach ($earn['royalties'] as $r): ?>
      <li class="row-card"><span><strong><?= e($r['title']) ?></strong> · <?= e($r['period']) ?><br><small class="muted"><?= e(t('market.learners_n', ['n' => $r['learners']])) ?> · <?= e(t('market.minutes', ['n' => $r['learner_minutes']])) ?> · <?= e(t('market.share', ['pct' => (int) $r['share_bps'] / 100])) ?></small></span>
        <strong><?= e(format_money((int) $r['amount_minor'])) ?></strong></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>
<?php });
