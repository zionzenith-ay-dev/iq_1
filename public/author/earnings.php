<?php
/** IQSkool — earnings (/author/earnings): sales of my eBooks with my share, tutor-subject royalties, payouts. Roles: author · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/earnings', function (array $user): void {
    $e = author_earnings($user); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('wallet') ?> <?= e(t('author.earnings_title')) ?></h2>
    <p class="muted"><?= e(t('author.earnings_lead')) ?></p>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('author.gross')) ?></p><p class="stat__value"><?= e(format_money($e['gross'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('author.your_share', ['pct' => $e['share_bps'] / 100])) ?></p><p class="stat__value"><?= e(format_money($e['share'])) ?></p></div>
    </div>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.sales')) ?></h2>
    <?php if ($e['sales'] === []): ?><p class="muted"><?= e(t('author.none')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('author.item')) ?></th><th class="num"><?= e(t('author.sold')) ?></th><th class="num"><?= e(t('author.gross')) ?></th></tr></thead>
      <tbody><?php foreach ($e['sales'] as $s): ?><tr><td><?= e($s['title']) ?></td><td class="num"><?= e($s['sold']) ?></td><td class="num"><?= e(format_money((int) $s['gross'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.royalties')) ?></h2>
    <?php if ($e['royalties'] === []): ?><p class="muted"><?= e(t('author.none')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('author.period')) ?></th><th class="num"><?= e(t('author.learners')) ?></th><th class="num"><?= e(t('author.amount')) ?></th></tr></thead>
      <tbody><?php foreach ($e['royalties'] as $r): ?><tr><td><?= e($r['period']) ?></td><td class="num"><?= e($r['learners']) ?></td><td class="num"><?= e(format_money((int) $r['amount'])) ?></td></tr><?php endforeach; ?></tbody></table><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.payouts')) ?></h2>
    <?php if ($e['payouts'] === []): ?><p class="muted"><?= e(t('author.none')) ?></p><?php else: view('partials/earnings', ['payouts' => $e['payouts'], 'showTutor' => false]); endif; ?>
  </section>
<?php });
