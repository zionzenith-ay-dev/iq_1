<?php
/** IQSkool — incidents (/safeguarding/incidents): every case with owner, actions and referrals. Roles: safeguarding · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/safeguarding/incidents', function (array $user): void {
    $status = (string) ($_GET['status'] ?? '');
    $rows = sg_cases(['status' => $status]);
    $statuses = (array) trans_raw('safety.case_statuses'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('clipboard') ?> <?= e(t('safety.incidents_title')) ?></h2>
    <p class="muted"><?= e(t('safety.incidents_lead')) ?></p>
    <form class="inline-form" method="get" action="/safeguarding/incidents">
      <?php view('partials/field', ['name' => 'status', 'label' => t('safety.status'), 'type' => 'select', 'errors' => [], 'old' => ['status' => $status], 'options' => ['' => t('safety.all')] + $statuses]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('safety.filter')) ?></button>
    </form>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('safety.no_cases')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $c): ?>
      <li class="row-card"><span><span class="chip"><?= e($statuses[$c['status']]) ?></span> <strong><?= e((string) $c['summary']) ?></strong>
        <br><small class="muted"><?= e(t('safety.opened')) ?> <?= e(format_date($c['opened_at'])) ?> · <?= e(t('safety.owner')) ?>: <?= e((string) ($c['owner_name'] ?? '—')) ?>
          · <?= e($c['actions']) ?> <?= e(mb_strtolower(t('safety.timeline'))) ?> · <?= e(t('safety.referrals')) ?>: <?= e($c['referrals']) ?><?= $c['outcome'] ? ' · ' . e(t('safety.outcomes.' . $c['outcome'])) : '' ?></small></span>
        <?php if ($c['report_id']): ?><a href="/safeguarding/reports?id=<?= e($c['report_id']) ?>"><?= e(t('safety.view')) ?><span class="visually-hidden"> — <?= e((string) $c['summary']) ?></span></a><?php endif; ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
<?php });
