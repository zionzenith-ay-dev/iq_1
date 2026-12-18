<?php
/** Upgrade panel shown on learner pages that need a higher plan. Vars: $user, $item, $plan, $profile */
declare(strict_types=1);
$tierName = ucfirst((string) $item['requires']);
?>
<section class="panel panel--empty plan-gate">
  <?= icon('lock', 'panel__empty-icon') ?>
  <h2><?= e(t('billing.gate_title', ['tier' => $tierName])) ?></h2>
  <p class="muted"><?= e(t('billing.gate_lead', ['plan' => $plan['name'], 'page' => $item['label'], 'tier' => $tierName])) ?></p>
  <?php if (!empty($user['is_child']) || ($profile && $profile['user_id'] !== $user['id']) || ($profile && auth_age((int) $profile['birth_year'], (int) $profile['birth_month']) < (int) config('auth.adult_age'))): ?>
    <p><strong><?= e(t('billing.gate_child')) ?></strong></p><p class="field__hint"><?= e(t('billing.gate_parent')) ?></p>
  <?php else: ?>
    <a class="btn btn--primary" href="/checkout?type=plan&amp;code=plan.<?= e($item['requires']) ?>&amp;months=3&amp;learner[]=<?= e($profile['id'] ?? '') ?>"><?= e(t('billing.gate_adult')) ?></a>
  <?php endif; ?>
</section>
