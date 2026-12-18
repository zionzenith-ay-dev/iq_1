<?php
/**
 * IQSkool — admin: eTutoring add-on pricing (/admin/etutor-pricing): the monthly price per learner for each class cohort
 * band, private online classes and the special-needs charge; the educator shares by tier (class cap, own students,
 * assigned students, registered-only students on the plan and the add-on, and for how many months); the bonus rule. New
 * prices apply to places requested from now on. Roles: admin · Step 4.x · docs/etutor-payouts.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/etutor-pricing', function (array $user): void {
    $prices = etutor_prices(true);
    $rates = etutor_rates(true);
    $bonus = (array) config('payments.etutor_bonus');
    $pct = fn ($bps) => rtrim(rtrim(number_format((int) $bps / 100, 2, '.', ''), '0'), '.'); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('tag') ?> <?= e(t('etutor.pricing_title')) ?></h2><p class="muted"><?= e(t('etutor.pricing_lead')) ?></p>
    <p><a href="/teach/etutor"><?= e(t('etutor.pricing_see_hub')) ?></a></p></section>
  <form class="form" method="post" action="/handlers/etutor-pricing" novalidate><?= csrf_field() ?>
  <section class="panel" aria-labelledby="pp-h"><h2 class="panel__title" id="pp-h"><?= e(t('etutor.prices_title')) ?></h2>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('etutor.prices_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('etutor.price_item')) ?></th><th scope="col"><?= e(t('etutor.price_kind')) ?></th><th scope="col" class="num"><?= e(t('etutor.price_month')) ?></th></tr></thead>
      <tbody><?php foreach ($prices as $code => $p): ?>
        <tr><td><label for="pr-<?= e($code) ?>"><?= e($p['label']) ?></label></td><td><?= e(t('etutor.price_kinds.' . $p['kind'])) ?></td>
          <td class="num"><input class="input-sm" id="pr-<?= e($code) ?>" name="price[<?= e($code) ?>]" type="number" min="0" step="100" value="<?= e((string) ((int) $p['monthly_price_minor'] / 100)) ?>" required></td></tr>
      <?php endforeach; ?></tbody></table></div></section>
  <section class="panel" aria-labelledby="pr-h"><h2 class="panel__title" id="pr-h"><?= e(t('etutor.rates_title')) ?></h2><p class="muted"><?= e(t('etutor.rates_lead')) ?></p>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('etutor.rates_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('etutor.rate_tier')) ?></th><th scope="col"><?= e(t('etutor.rate_max')) ?></th><th scope="col"><?= e(t('etutor.rate_own')) ?></th><th scope="col"><?= e(t('etutor.rate_assigned')) ?></th>
        <th scope="col"><?= e(t('etutor.rate_reg_plan')) ?></th><th scope="col"><?= e(t('etutor.rate_reg_addon')) ?></th><th scope="col"><?= e(t('etutor.rate_reg_months')) ?></th></tr></thead>
      <tbody><?php foreach ($rates as $tier => $r): $lbl = t('etutor.tier_' . $tier); ?>
        <tr><th scope="row"><?= e($lbl) ?></th>
          <?php foreach (['max_students' => '1', 'own_bps' => '0.5', 'assigned_bps' => '0.5', 'register_plan_bps' => '0.5', 'register_addon_bps' => '0.5', 'register_months' => '1'] as $f => $step): $isPct = str_ends_with($f, '_bps'); ?>
          <td><label class="visually-hidden" for="rt-<?= e($tier . $f) ?>"><?= e(t('etutor.rate_field.' . $f)) ?> — <?= e($lbl) ?></label>
            <input class="input-sm" id="rt-<?= e($tier . $f) ?>" name="rate[<?= e($tier) ?>][<?= e($f) ?>]" type="number" min="0" step="<?= e($step) ?>" value="<?= e($isPct ? $pct($r[$f]) : (string) $r[$f]) ?>" required><?= $isPct ? ' %' : '' ?></td>
          <?php endforeach; ?></tr>
      <?php endforeach; ?></tbody></table></div>
    <p class="field__hint"><?= e(t('etutor.bonus_rule', ['every' => (int) $bonus['every_months'], 'pct' => (int) $bonus['bonus_bps'] / 100, 'rating' => (int) $bonus['min_rating_pct'], 'min' => (int) $bonus['min_ratings']])) ?></p>
    <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('etutor.pricing_save')) ?></button></p></section>
  </form>
<?php });
