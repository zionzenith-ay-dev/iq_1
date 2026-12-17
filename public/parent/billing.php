<?php
/**
 * IQSkool — parent: plans for each child (/parent/billing): current plan and end date, buy or extend Pro / Elite /
 * Genius for 3, 6 or 12 months, or a Family / Family Plus bundle. Roles: parent · Step 0.9 · docs/billing.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/billing', function (array $user): void {
    $children = child_list_for_guardian($user['id']);
    $plans = array_values(array_filter(catalog_plans('NG', ['plan']), fn ($p) => $p['code'] !== 'plan.free'));
    $bundles = catalog_plans('NG', ['bulk_plan']);
    $bundles = array_values(array_filter($bundles, fn ($p) => str_starts_with($p['code'], 'bulk.family'))); ?>
  <section class="panel panel--hero"><div><h2 class="panel__title"><?= e(t('billing.family_title')) ?></h2><p class="muted"><?= e(t('billing.family_lead')) ?></p></div></section>
  <?php if ($children === []): ?><section class="panel panel--empty"><p><?= e(t('report.no_children')) ?></p><a class="btn btn--primary" href="/children/add"><?= e(t('child.add_cta')) ?></a></section><?php endif; ?>
  <?php foreach ($children as $c): $plan = learner_plan($c['id']); ?>
    <article class="child-card">
      <span class="child-card__avatar" aria-hidden="true"><?= child_avatar($c) ?></span>
      <div class="child-card__body"><h3><?= e($c['display_name']) ?></h3>
        <p class="muted"><?= e(t('billing.current_plan')) ?>: <strong><?= e($plan['name']) ?></strong><?= $plan['expires_at'] ? ' · ' . e(t('billing.until', ['date' => format_date($plan['expires_at'])])) : '' ?></p></div>
      <div class="child-card__actions">
        <?php foreach ($plans as $p):
            $m = billing_plan_terms($p['code'])[0];   // PL-083: Super is sold for 12 months only
            $three = catalog_price($p, 'month', $m);
            $annual = in_array($p['code'], BILLING_ANNUAL_PLANS, true) || in_array($plan['product'], BILLING_ANNUAL_PLANS, true);
            $same = $annual ? $p['code'] === $plan['product'] : $p['tier'] === $plan['tier']; ?>
          <a class="btn btn--<?= $same ? 'primary' : 'secondary' ?> btn--sm" href="/checkout?type=plan&amp;code=<?= e($p['code']) ?>&amp;months=<?= e($m) ?>&amp;learner[]=<?= e($c['id']) ?>">
            <?= e(($same ? t('billing.renew') . ' ' : '') . $p['name']) ?> · <?= t_money('billing.from', ['amount' => (int) ($three['amount_minor'] ?? 0)]) ?></a>
        <?php endforeach; ?>
      </div>
    </article>
  <?php endforeach; ?>
  <?php if (count($children) >= 2): ?>
    <section class="panel"><h2 class="panel__title"><?= e(t('billing.family_bundles')) ?></h2><p class="muted"><?= e(t('billing.family_bundle_lead')) ?></p>
      <p class="form-actions"><?php foreach ($bundles as $b): $three = catalog_price($b, 'month', 3);
          if (count($children) < (int) $b['min_learners']) { continue; } ?>
        <a class="btn btn--secondary" href="/checkout?type=plan&amp;code=<?= e($b['code']) ?>&amp;months=3<?php foreach (array_slice($children, 0, (int) $b['max_learners']) as $c): ?>&amp;learner[]=<?= e($c['id']) ?><?php endforeach; ?>">
          <?= e(t('billing.buy_bundle', ['plan' => $b['name']])) ?> · <?= t_money('billing.from', ['amount' => (int) ($three['amount_minor'] ?? 0)]) ?></a>
      <?php endforeach; ?></p></section>
  <?php endif; ?>
<?php });
