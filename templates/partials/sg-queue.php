<?php
/** Safeguarding queue panel. Vars: $rows (sg_queue), $counts (sg_queue_counts), $risk (filter), $action (form path). Step 0.10 */
declare(strict_types=1);
$fmt = fn (int $m): string => abs($m) >= 120 ? t('safety.hours', ['n' => intdiv(abs($m), 60)]) : t('safety.minutes', ['n' => abs($m)]);
$risks = (array) trans_raw('safety.risks');
?>
<section class="panel">
  <h2 class="panel__title"><?= icon('shield') ?> <?= e(t('safety.queue_title')) ?></h2>
  <p class="muted"><?= e(t('safety.queue_lead')) ?></p>
  <div class="stats stats--small">
    <?php foreach (['urgent', 'high', 'normal'] as $k): ?><div class="stat"><p class="stat__label"><?= e($risks[$k]) ?></p><p class="stat__value"><?= e($counts[$k]) ?></p></div><?php endforeach; ?>
    <div class="stat"><p class="stat__label"><?= e(t('safety.overdue')) ?></p><p class="stat__value"><?= e($counts['overdue']) ?></p></div>
  </div>
  <form class="inline-form" method="get" action="<?= e($action) ?>">
    <?php view('partials/field', ['name' => 'risk', 'label' => t('safety.risk'), 'type' => 'select', 'errors' => [], 'old' => ['risk' => $risk], 'options' => ['' => t('safety.all')] + $risks]); ?>
    <button class="btn btn--secondary" type="submit"><?= e(t('safety.filter')) ?></button>
  </form>
</section>
<section class="panel">
  <?php if ($rows === []): ?><p class="muted"><?= e(t('safety.no_reports')) ?></p><?php else: ?>
  <ul class="list-plain"><?php foreach ($rows as $r): $m = (int) $r['minutes_left']; $acted = (int) $r['actions'] > 0; ?>
    <li class="row-card sg-row sg-row--<?= e($r['risk_level']) ?>">
      <span><span class="chip"><?= e($risks[$r['risk_level']]) ?></span> <strong><?= e(t('safety.categories.' . $r['category'])) ?></strong>
        <br><small class="muted"><?= e(t('safety.reported')) ?> <?= e(format_date($r['created_at'], 'j M H:i')) ?> ·
          <?= e($acted ? t('safety.acted') . ($r['owner_name'] ? ' (' . $r['owner_name'] . ')' : '') : ($m < 0 ? t('safety.overdue_by', ['time' => $fmt($m)]) : t('safety.due_in', ['time' => $fmt($m)]))) ?></small></span>
      <a class="btn btn--<?= !$acted && ($m < 0 || $r['risk_level'] === 'urgent') ? 'primary' : 'secondary' ?> btn--sm" href="/safeguarding/reports?id=<?= e($r['id']) ?>"><?= e(t('safety.open')) ?><span class="visually-hidden"> — <?= e(t('safety.categories.' . $r['category'])) ?></span></a>
    </li>
  <?php endforeach; ?></ul><?php endif; ?>
</section>
