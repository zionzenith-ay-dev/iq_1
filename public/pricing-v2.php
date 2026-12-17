<?php
/**
 * IQSkool — Pricing v2 (/pricing-v2, PL-079): a static proposal for the next pricing structure. It reads nothing from the
 * database, is noindex and is not in the nav; the live prices stay on /pricing (price book). Plans: Free (onboarding),
 * Standard, Pro, Elite and Genius, each priced for the learner's class category (Elementary, Junior Secondary, Senior
 * Secondary, A-Level). Terms: 3 months at the list price, 6 months −10%, 12 months −20%.
 * The class category and term pickers are radio buttons (CSS shows the matching price), so the page works without
 * JavaScript. Then a short comparison table and the add-ons with "from" prices.
 * Roles: public · Step 0.6 · Spec: docs/billing.md §1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

/** Proposed monthly list prices in kobo (3-month term), per plan and class category. Not in the price book yet. */
const PV2_PRICES = [
    'standard' => ['el' => 250000, 'jr' => 300000, 'sr' => 350000, 'al' => 400000],
    'pro' => ['el' => 400000, 'jr' => 450000, 'sr' => 550000, 'al' => 650000],
    'elite' => ['el' => 600000, 'jr' => 650000, 'sr' => 750000, 'al' => 900000],
    'genius' => ['el' => 850000, 'jr' => 900000, 'sr' => 1050000, 'al' => 1250000],
];
const PV2_TERMS = [3 => 0, 6 => 10, 12 => 20];   // months => discount %

public_page(['key' => 'pricing', 'title' => t('pricingv2.meta.title'), 'description' => t('pricingv2.meta.description'), 'noindex' => true],
    function (): void { $p = 'pricingv2'; ?>
<section class="section pv2"><div class="container">
  <p class="pv2-proposal"><?= icon('info') ?> <?= e(t("$p.proposal")) ?> <a href="/pricing"><?= e(t("$p.proposal_link")) ?></a>.</p>
  <header class="pv2-head">
    <p class="pv2-eyebrow"><?= e(t("$p.eyebrow")) ?></p>
    <h1><?= e(t("$p.title")) ?></h1>
    <p class="pv2-lead"><?= e(t("$p.lead")) ?></p>
  </header>

  <?php foreach (array_keys(t_list("$p.levels")) as $i => $lv): ?><input class="pv2-radio" type="radio" name="pv2-level" id="pv2-lv-<?= e($lv) ?>" value="<?= e($lv) ?>"<?= $i === 0 ? ' checked' : '' ?>><?php endforeach; ?>
  <?php foreach (array_keys(PV2_TERMS) as $i => $n): ?><input class="pv2-radio" type="radio" name="pv2-term" id="pv2-t-<?= $n ?>" value="<?= $n ?>"<?= $i === 0 ? ' checked' : '' ?>><?php endforeach; ?>

  <div class="pv2-bar">
    <div class="pv2-seg pv2-seg--level" role="group" aria-label="<?= e(t("$p.level_label")) ?>">
      <?php foreach (t_list("$p.levels") as $lv => $l): ?>
        <label class="pv2-seg__opt pv2-seg__opt--<?= e($lv) ?>" for="pv2-lv-<?= e($lv) ?>"><strong><?= e($l['name']) ?></strong><small><?= e($l['ages']) ?></small></label>
      <?php endforeach; ?>
    </div>
    <div class="pv2-seg pv2-seg--term" role="group" aria-label="<?= e(t("$p.term_label")) ?>">
      <?php foreach (PV2_TERMS as $n => $off): ?>
        <label class="pv2-seg__opt pv2-seg__opt--t<?= $n ?>" for="pv2-t-<?= $n ?>"><strong><?= e(t("$p.terms.$n")) ?></strong><?php if ($off > 0): ?><small class="pv2-save"><?= e(t("$p.save", ['pct' => $off])) ?></small><?php endif; ?></label>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="pv2-plans">
    <?php $free = t_list("$p.plans.free"); ?>
    <article class="pv2-card pv2-card--free">
      <p class="pv2-card__tag"><?= icon('gift') ?> <?= e($free['tagline']) ?></p>
      <h2 class="pv2-card__name"><?= e($free['name']) ?></h2>
      <p class="pv2-card__price"><span class="pv2-card__amount"><?= e(t("$p.free_price")) ?></span> <small><?= e(t("$p.free_period")) ?></small></p>
      <ul class="pv2-card__list"><?php foreach ($free['features'] as $f): ?><li><?= icon('check') ?> <?= e($f) ?></li><?php endforeach; ?></ul>
      <a class="btn btn--secondary pv2-card__cta" href="/start"><?= e(t("$p.free_cta")) ?></a>
    </article>
    <?php foreach (PV2_PRICES as $code => $byLevel): $pl = t_list("$p.plans.$code"); $rec = $code === 'pro'; ?>
    <article class="pv2-card pv2-card--<?= e($code) ?><?= $rec ? ' pv2-card--rec' : '' ?>">
      <?php if ($rec): ?><p class="pv2-card__badge"><?= e(t("$p.recommended")) ?></p><?php endif; ?>
      <p class="pv2-card__tag"><?= e($pl['tagline']) ?></p>
      <h2 class="pv2-card__name"><?= e($pl['name']) ?></h2>
      <div class="pv2-card__price">
        <?php foreach ($byLevel as $lv => $monthly): foreach (PV2_TERMS as $n => $off): $pm = (int) round($monthly * (100 - $off) / 100); ?>
          <p class="pv2-price pv2-price--<?= e($lv) ?>-<?= $n ?>"><span class="pv2-card__amount"><?= money_html($pm) ?></span><small><?= e(t("$p.per_month")) ?></small>
            <span class="pv2-price__billed"><?= t("$p.billed", ['total' => money_html($pm * $n), 'n' => $n]) ?></span></p>
        <?php endforeach; endforeach; ?>
      </div>
      <ul class="pv2-card__list"><?php foreach ($pl['features'] as $f): ?><li><?= icon('check') ?> <?= e($f) ?></li><?php endforeach; ?></ul>
      <a class="btn <?= $rec ? 'btn--primary' : 'btn--secondary' ?> pv2-card__cta" href="/pricing#plans"><?= e(t("$p.choose", ['plan' => $pl['name']])) ?></a>
    </article>
    <?php endforeach; ?>
  </div>
  <ul class="pv2-trust"><?php foreach (t_list("$p.trust") as $tr): ?><li><?= icon('check') ?> <?= e($tr) ?></li><?php endforeach; ?></ul>
</div></section>

<section class="section pv2-compare" aria-labelledby="pv2-compare"><div class="container">
  <div class="section-head section-head--center"><h2 id="pv2-compare"><?= e(t("$p.compare_title")) ?></h2><p><?= e(t("$p.compare_lead")) ?></p></div>
  <div class="table-wrap pv2-table-wrap">
    <table class="pv2-table">
      <thead><tr><th scope="col"><?= e(t("$p.feature")) ?></th>
        <?php foreach (['free', 'standard', 'pro', 'elite', 'genius'] as $code): ?><th scope="col"<?= $code === 'pro' ? ' class="is-rec"' : '' ?>><?= e(t("$p.plans.$code.name")) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
      <?php foreach (t_list("$p.rows") as $row): ?>
        <tr><th scope="row"><?= e($row['label']) ?></th>
          <?php foreach ($row['cells'] as $i => $c): ?><td<?= $i === 2 ? ' class="is-rec"' : '' ?>><?php if ($c === 'yes'): ?><span class="pv2-yes"><?= icon('check') ?><span class="visually-hidden"><?= e(t("$p.yes")) ?></span></span><?php elseif ($c === 'no'): ?><span class="pv2-no" aria-hidden="true">—</span><span class="visually-hidden"><?= e(t("$p.no")) ?></span><?php else: ?><?= e($c) ?><?php endif; ?></td><?php endforeach; ?></tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div></section>

<section class="section pv2-addons" aria-labelledby="pv2-addons"><div class="container">
  <div class="section-head section-head--center"><h2 id="pv2-addons"><?= e(t("$p.addons_title")) ?></h2><p><?= e(t("$p.addons_lead")) ?></p></div>
  <ul class="pv2-addon-grid">
    <?php foreach (t_list("$p.addons") as $a): ?>
      <li><a class="pv2-addon" href="<?= e($a['url']) ?>"><span class="pv2-addon__icon" aria-hidden="true"><?= icon($a['icon']) ?></span>
        <span><strong><?= e($a['name']) ?></strong><br><small><?= e(t("$p.from")) ?> <?= money_html((int) $a['from']) ?> <?= e($a['unit']) ?></small></span></a></li>
    <?php endforeach; ?>
  </ul>
  <p class="pv2-groups"><?= icon('users') ?> <?= e(t("$p.groups")) ?> <a href="/pricing#plans"><?= e(t("$p.groups_link")) ?></a></p>
</div></section>
<?php });
