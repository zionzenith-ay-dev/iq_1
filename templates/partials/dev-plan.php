<?php
/**
 * Growth plan, read-only (PL-071): strength discovery, interests and hopes, focus areas, then goals, training,
 * opportunities and milestones. Used by the parent and learner views; the mentor page adds its forms around it.
 * Vars: $plan (dev_plan_decode row), $items (dev_plan_items), $learnerView? (bool: simpler words, no evidence note).
 */
declare(strict_types=1);
$learnerView = !empty($learnerView);
$top = dev_top_strengths($plan);
$prog = dev_plan_progress($items);
$labels = t_list('mentoring.score_labels'); ?>
<div class="dev-plan">
  <section class="panel"><h2 class="panel__title"><?= icon('star') ?> <?= e(t('mentoring.discovery')) ?></h2>
    <?php if ($plan['strengths'] === []): ?><p class="muted"><?= e(t('mentoring.discovery_none')) ?></p><?php else: ?>
      <?php if ($top !== []): ?><p><strong><?= e(t('mentoring.top_strengths')) ?>:</strong>
        <?php foreach ($top as $k): ?><span class="chip chip--strong"><?= e(t('mentoring.strengths.' . $k . '.title')) ?></span> <?php endforeach; ?></p><?php endif; ?>
      <ul class="list-plain strength-list">
        <?php foreach (MENTORING_STRENGTHS as $k): if (!isset($plan['strengths'][$k])) { continue; } $v = $plan['strengths'][$k]; ?>
        <li class="strength-row"><span><strong><?= e(t('mentoring.strengths.' . $k . '.title')) ?></strong><br><small class="muted"><?= e(t('mentoring.strengths.' . $k . '.text')) ?></small></span>
          <span class="strength-row__score"><meter min="0" max="5" low="2.5" high="3.5" optimum="5" value="<?= e((string) $v) ?>" aria-label="<?= e(t('mentoring.strengths.' . $k . '.title')) ?>"></meter> <small><?= e($labels[$v] ?? '') ?></small></span></li>
        <?php endforeach; ?></ul>
      <?php if (!$learnerView && $plan['strengths_note']): ?><p><strong><?= e(t('mentoring.evidence')) ?>:</strong> <?= e($plan['strengths_note']) ?></p><?php endif; ?>
    <?php endif; ?>
    <div class="grid grid--2">
      <?php if ($plan['interests']): ?><p><strong><?= e(t('mentoring.interests')) ?>:</strong> <?= e($plan['interests']) ?></p><?php endif; ?>
      <?php if ($plan['aspirations']): ?><p><strong><?= e(t('mentoring.aspirations')) ?>:</strong> <?= e($plan['aspirations']) ?></p><?php endif; ?>
    </div>
    <?php if ($plan['focus_areas'] !== []): ?><p><strong><?= e(t('mentoring.focus_areas')) ?>:</strong>
      <?php foreach ($plan['focus_areas'] as $a): ?><span class="chip"><?= e(t('mentoring.areas.' . $a . '.title')) ?></span> <?php endforeach; ?></p><?php endif; ?>
  </section>

  <section class="panel"><h2 class="panel__title"><?= icon('target') ?> <?= e(t('mentoring.plan_title')) ?></h2>
    <?php if ($prog['total'] > 0): ?><p class="muted"><?= e(t('mentoring.plan_progress', ['done' => $prog['done'], 'total' => $prog['total']])) ?></p>
      <progress class="progress" max="<?= e((string) $prog['total']) ?>" value="<?= e((string) $prog['done']) ?>"></progress><?php endif; ?>
    <div class="grid grid--2 dev-plan__kinds">
      <?php foreach (DEV_ITEM_KINDS as $kind): ?>
      <div class="dev-plan__kind"><h3><?= e(t('mentoring.kinds.' . $kind)) ?></h3>
        <?php if ($items[$kind] === []): ?><p class="muted"><?= e(t('mentoring.kind_none')) ?></p><?php endif; ?>
        <ul class="list-plain">
          <?php foreach ($items[$kind] as $it): ?>
          <li class="dev-item dev-item--<?= e($it['status']) ?>"><p><strong><?= e($it['title']) ?></strong> <span class="chip chip--<?= e($it['status']) ?>"><?= e(t('mentoring.item_statuses.' . $it['status'])) ?></span></p>
            <p class="muted"><small><?= e(t('mentoring.areas.' . $it['area'] . '.title')) ?><?= $it['provider'] ? ' · ' . e(t('mentoring.by', ['provider' => $it['provider']])) : '' ?><?= $it['due_on'] ? ' · ' . e(t('mentoring.due', ['date' => format_date((string) $it['due_on'])])) : '' ?></small></p>
            <?php if ($it['detail']): ?><p><small><?= e($it['detail']) ?></small></p><?php endif; ?>
            <?php if (!empty($itemActions)) { ($itemActions)($it); } ?></li>
          <?php endforeach; ?></ul></div>
      <?php endforeach; ?></div>
  </section>
</div>
