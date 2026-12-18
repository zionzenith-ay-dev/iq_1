<?php
/** IQSkool — safety reports (/safeguarding/reports, ?id=… to act on one): details, timeline of actions, take action. Roles: safeguarding · Step 0.10 · SG-11 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/safeguarding/reports', function (array $user): void {
    $r = isset($_GET['id']) ? sg_report((string) $_GET['id']) : null;
    if ($r === null) {
        view('partials/sg-queue', ['rows' => sg_queue([], 200), 'counts' => sg_queue_counts(), 'risk' => '', 'action' => '/safeguarding']);
        return;
    }
    $risks = (array) trans_raw('safety.risks');
    $m = (int) $r['minutes_left'];
    $closed = $r['case_status'] === 'closed'; ?>
  <section class="panel">
    <p><a href="/safeguarding">← <?= e(t('safety.back')) ?></a></p>
    <h2 class="panel__title"><span class="chip"><?= e($risks[$r['risk_level']]) ?></span> <?= e(t('safety.categories.' . $r['category'])) ?></h2>
    <p class="muted"><?= e(t('safety.reported')) ?> <?= e(format_date($r['created_at'], 'j M Y H:i')) ?> UTC ·
      <?= e(t('safety.from')) ?>: <?= e(t('safety.reporter_types.' . $r['reporter_type'])) ?><?= $r['reporter_name'] !== '' ? ' — ' . e($r['reporter_name']) : '' ?>
      <?php if ($r['target_name'] !== ''): ?> · <?= e(t('safety.about')) ?>: <?= e($r['target_name']) ?><?php endif; ?>
      <?php if ($r['case_status']): ?> · <?= e(t('safety.case')) ?>: <?= e(t('safety.case_statuses.' . $r['case_status'])) ?><?php endif; ?></p>
    <?php if (!$closed && (int) count($r['actions']) === 0): ?><p class="<?= $m < 0 ? 'alert alert--error' : 'muted' ?>"><?= e($m < 0 ? t('safety.overdue_by', ['time' => intdiv(-$m, 60) . ' h ' . (-$m % 60) . ' min']) : t('safety.due_in', ['time' => intdiv($m, 60) . ' h ' . ($m % 60) . ' min'])) ?></p><?php endif; ?>
    <?php if ((string) $r['details'] !== ''): ?><blockquote class="quote"><?= nl2br(e((string) $r['details'])) ?></blockquote><?php endif; ?>
    <?php if ($r['outcome']): ?><p><strong><?= e(t('safety.outcome')) ?>:</strong> <?= e(t('safety.outcomes.' . $r['outcome'])) ?></p><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= icon('list') ?> <?= e(t('safety.timeline')) ?></h2>
    <?php if ($r['actions'] === []): ?><p class="muted"><?= e(t('safety.no_actions')) ?></p><?php endif; ?>
    <ol class="timeline"><?php foreach ($r['actions'] as $a): ?>
      <li><strong><?= e(t('safety.actions.' . $a['action'])) ?></strong> — <?= e((string) $a['staff_name']) ?> · <small class="muted"><?= e(format_date($a['created_at'], 'j M H:i')) ?></small>
        <?php if ($a['notes']): ?><br><?= nl2br(e((string) $a['notes'])) ?><?php endif; ?></li>
    <?php endforeach; ?></ol>
  </section>
  <?php if (!$closed): ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('safety.act')) ?></h2>
    <form class="form" method="post" action="/handlers/safeguarding-action"><?= csrf_field() ?><input type="hidden" name="report" value="<?= e($r['id']) ?>">
      <?php view('partials/field', ['name' => 'action', 'label' => t('safety.action'), 'type' => 'select', 'errors' => [], 'old' => [], 'options' => (array) trans_raw('safety.actions')]); ?>
      <?php view('partials/field', ['name' => 'notes', 'label' => t('safety.notes'), 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
      <?php view('partials/field', ['name' => 'outcome', 'label' => t('safety.outcome'), 'type' => 'select', 'errors' => [], 'old' => [], 'options' => ['' => '—'] + (array) trans_raw('safety.outcomes')]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('safety.record')) ?></button>
    </form>
  </section>
  <?php endif; ?>
<?php });
