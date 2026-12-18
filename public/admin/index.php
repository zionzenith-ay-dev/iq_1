<?php
/** IQSkool — admin home (/admin): accounts, sign-ups, queues by team and health. Roles: admin · Step 0.10 · docs/roles.md §3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin', function (array $user): void {
    $o = admin_overview();
    $queues = [['q_orgs', $o['orgs_unverified'], '/admin/orgs?unverified=1'], ['q_refunds', $o['refunds_waiting'], '/finance/refunds'],
               ['q_failed', $o['failed_payments_7d'], '/finance'], ['q_subjects', $o['subjects_in_review'], '/author/review'], ['q_webhooks', $o['webhook_errors'], '/admin/audit?action=billing.']]; ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('chart') ?> <?= e(t('admin.overview_title')) ?></h2>
    <p class="muted"><?= e(t('admin.overview_lead')) ?></p>
    <div class="stats stats--small">
      <?php foreach (['users' => 'stat_users', 'signups_7d' => 'stat_signups', 'learners' => 'stat_learners', 'pending_consent' => 'stat_pending_consent', 'locked' => 'stat_locked', 'deletions_due' => 'stat_deletions'] as $k => $label): ?>
        <div class="stat"><p class="stat__label"><?= e(t('admin.' . $label)) ?></p><p class="stat__value"><?= e(number_format($o[$k])) ?></p></div>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('inbox') ?> <?= e(t('admin.queues')) ?></h2>
    <ul class="list-plain"><?php foreach ($queues as [$label, $n, $href]): ?>
      <li class="row-card"><span><strong><?= e(t('admin.' . $label)) ?></strong></span><span class="row-card__actions"><span class="chip"><?= e($n) ?></span>
        <?php if ($n > 0): ?><a href="<?= e($href) ?>"><?= e(t('admin.open')) ?></a><?php endif; ?></span></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('activity') ?> <?= e(t('admin.health')) ?></h2>
    <ul class="list-plain"><?php foreach (admin_health() as $k => $ok): ?>
      <li class="row-card"><span><?= e(t('admin.health_' . $k)) ?></span><span class="chip"><?= e(t($ok ? 'admin.ok' : 'admin.problem')) ?></span></li>
    <?php endforeach; ?></ul>
    <p class="field__hint"><?= e(t('admin.migrations', ['n' => $o['migrations']])) ?></p>
  </section>
<?php });
