<?php
/**
 * IQSkool — Pricing (/pricing-v2, PL-079; live since PL-080): Free (onboarding), Pro, Elite and Genius, each priced for
 * the learner's class category (Elementary, Junior Secondary, Senior Secondary, A-Level) from the price book
 * (cat_prices.level_code; billing_price()). Terms: 3 months at the list price, 6 months −10%, 12 months −20%.
 * The class category and term pickers are radio buttons (CSS shows the matching price and Choose button), so the page
 * works without JavaScript. "Choose" adds the plan for that class category to the cart (/handlers/cart).
 * Right sidebar (collapsible): the Family & school builder — a plan per student plus add-ons, group discount on the
 * plans (templates/partials/group-builder.php → /handlers/group-plan → /group-plan). /pricing keeps every fee table.
 * PL-082: Elite is Recommended and Genius Special; the builder starts closed; a Super plan footnote (reserved, $250 a
 * year, every class category) under the plans; the add-ons are also in one modal with an accordion list.
 * PL-083: "Choose Super" adds plan.super to the cart (annual only: checkout offers 12 months alone).
 * PL-084: Super is a column in the compare table; the add-ons modal is a checklist (each tick goes straight into the
 * cart, addons.js → /handlers/cart action=addons); the Family & school builder is a tab fixed to the right edge.
 * Roles: public · Step 0.6 · Spec: docs/billing.md §1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

/** Page keys for the class categories => StudyMate level codes (price book level_code). */
const PV2_LEVELS = ['el' => 'elementary', 'jr' => 'middle-school', 'sr' => 'high-school', 'al' => 'a-level'];
const PV2_TERMS = [3 => 0, 6 => 10, 12 => 20];   // months => discount %
const PV2_PLANS = ['pro', 'elite', 'genius'];

/** [plan][level key][months] => amount for the whole term (kobo), from the price book; null when not for sale. */
function pv2_prices(): array
{
    $out = [];
    foreach (PV2_PLANS as $code) {
        foreach (PV2_LEVELS as $lv => $level) {
            foreach (array_keys(PV2_TERMS) as $n) {
                $p = site_safe(fn () => billing_price("plan.$code", $n, $level), null);
                $out[$code][$lv][$n] = $p === null ? null : (int) $p['amount_minor'];
            }
        }
    }
    return $out;
}

public_page(['key' => 'pricing', 'title' => t('pricingv2.meta.title'), 'description' => t('pricingv2.meta.description'), 'js' => ['group-plan', 'addons']],
    function (): void { $p = 'pricingv2'; $prices = pv2_prices(); $shop = cart_can_shop(); ?>
<section class="section pv2"><div class="container container--wide">
  <div class="pv2-layout">
  <div class="pv2-main">
  <header class="pv2-head">
    <p class="pv2-eyebrow"><?= e(t("$p.eyebrow")) ?></p>
    <h1><?= e(t("$p.title")) ?></h1>
    <p class="pv2-lead"><?= e(t("$p.lead")) ?></p>
  </header>

  <?php foreach (array_keys(PV2_LEVELS) as $i => $lv): ?><input class="pv2-radio" type="radio" name="pv2-level" id="pv2-lv-<?= e($lv) ?>" value="<?= e($lv) ?>"<?= $i === 0 ? ' checked' : '' ?>><?php endforeach; ?>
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
    <?php foreach (PV2_PLANS as $code): $pl = t_list("$p.plans.$code"); $rec = $code === 'elite'; $spec = $code === 'genius'; ?>
    <article class="pv2-card pv2-card--<?= e($code) ?><?= $rec ? ' pv2-card--rec' : '' ?><?= $spec ? ' pv2-card--special' : '' ?>">
      <?php if ($rec): ?><p class="pv2-card__badge"><?= e(t("$p.recommended")) ?></p><?php elseif ($spec): ?><p class="pv2-card__badge pv2-card__badge--special"><?= icon('sparkle') ?> <?= e(t("$p.special")) ?></p><?php endif; ?>
      <p class="pv2-card__tag"><?= e($pl['tagline']) ?></p>
      <h2 class="pv2-card__name"><?= e($pl['name']) ?></h2>
      <div class="pv2-card__price">
        <?php foreach (PV2_LEVELS as $lv => $level): foreach (PV2_TERMS as $n => $off): $total = $prices[$code][$lv][$n]; if ($total === null) { continue; } $pm = intdiv($total, $n); ?>
          <p class="pv2-price pv2-price--<?= e($lv) ?>-<?= $n ?>"><span class="pv2-card__amount"><?= money_html($pm) ?></span><small><?= e(t("$p.per_month")) ?></small>
            <span class="pv2-price__billed"><?= t("$p.billed", ['total' => money_html($total), 'n' => $n]) ?></span></p>
        <?php endforeach; endforeach; ?>
      </div>
      <ul class="pv2-card__list"><?php foreach ($pl['features'] as $f): ?><li><?= icon('check') ?> <?= e($f) ?></li><?php endforeach; ?></ul>
      <?php foreach (PV2_LEVELS as $lv => $level): ?>
        <?php if ($shop): ?>
        <form class="pv2-cta pv2-cta--<?= e($lv) ?>" method="post" action="/handlers/cart"><?= csrf_field() ?>
          <input type="hidden" name="action" value="plan"><input type="hidden" name="plan" value="plan.<?= e($code) ?>"><input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="return" value="/cart">
          <button class="btn <?= $rec ? 'btn--primary' : 'btn--secondary' ?> pv2-card__cta" type="submit" aria-label="<?= e(t("$p.choose_label", ['plan' => $pl['name'], 'level' => t("$p.levels.$lv.name")])) ?>"><?= e(t("$p.choose", ['plan' => $pl['name']])) ?></button>
        </form>
        <?php else: ?>
        <p class="pv2-cta pv2-cta--<?= e($lv) ?> pv2-card__ask"><?= e(t('billing.ask_parent')) ?></p>
        <?php endif; ?>
      <?php endforeach; ?>
    </article>
    <?php endforeach; ?>
  </div>
  <ul class="pv2-trust"><?php foreach (t_list("$p.trust") as $tr): ?><li><?= icon('check') ?> <?= e($tr) ?></li><?php endforeach; ?></ul>
  <?php $sp = t_list("$p.super"); ?>
  <aside class="pv2-super" aria-labelledby="pv2-super">
    <div class="pv2-super__head">
      <p class="pv2-super__eyebrow"><?= icon('star') ?> <?= e($sp['eyebrow']) ?></p>
      <h2 id="pv2-super"><?= e($sp['name']) ?></h2>
      <?php $superPrice = site_safe(fn () => billing_price('plan.super', 12), null);   // PL-083: annual only ?>
      <p class="pv2-super__price"><strong><?= $superPrice !== null ? money_html((int) $superPrice['amount_minor']) : e($sp['price']) ?></strong> <span><?= e($sp['period']) ?></span></p>
    </div>
    <div class="pv2-super__body">
      <p><?= e($sp['text']) ?></p>
      <ul><?php foreach ($sp['points'] as $pt): ?><li><?= icon('check') ?> <?= e($pt) ?></li><?php endforeach; ?></ul>
      <?php if ($shop && $superPrice !== null): ?>
      <form class="pv2-super__cta" method="post" action="/handlers/cart"><?= csrf_field() ?>
        <input type="hidden" name="action" value="plan"><input type="hidden" name="plan" value="plan.super"><input type="hidden" name="return" value="/cart">
        <button class="btn btn--light" type="submit"><?= e($sp['cta']) ?></button> <small><?= e($sp['note']) ?></small>
      </form>
      <?php elseif ($shop): ?>
      <p class="pv2-super__cta"><a class="btn btn--light" href="/contact?topic=super-plan"><?= e($sp['ask']) ?></a></p>
      <?php else: ?>
      <p class="pv2-super__cta pv2-card__ask"><?= e(t('billing.ask_parent')) ?></p>
      <?php endif; ?>
    </div>
  </aside>
  </div>

  <?php if ($shop) { view('partials/group-builder'); } ?>
  </div>
</div></section>

<section class="section pv2-compare" aria-labelledby="pv2-compare"><div class="container">
  <div class="section-head section-head--center"><h2 id="pv2-compare"><?= e(t("$p.compare_title")) ?></h2><p><?= e(t("$p.compare_lead")) ?></p></div>
  <div class="table-wrap pv2-table-wrap" tabindex="0" role="region" aria-label="<?= e(t('pricingv2.compare_title')) ?>">
    <table class="pv2-table">
      <thead><tr><th scope="col"><?= e(t("$p.feature")) ?></th>
        <?php foreach (['free', 'pro', 'elite', 'genius'] as $code): ?><th scope="col"<?= $code === 'elite' ? ' class="is-rec"' : '' ?>><?= e(t("$p.plans.$code.name")) ?></th><?php endforeach; ?>
        <th scope="col" class="is-super"><?= e(t("$p.super.name")) ?> <small><?= e(t("$p.super.compare_note")) ?></small></th></tr></thead>
      <tbody>
      <?php foreach (t_list("$p.rows") as $row): ?>
        <tr><th scope="row"><?= e($row['label']) ?></th>
          <?php foreach ($row['cells'] as $i => $c): ?><td<?= $i === 2 ? ' class="is-rec"' : ($i === 4 ? ' class="is-super"' : '') ?>><?php if ($c === 'yes'): ?><span class="pv2-yes"><?= icon('check') ?><span class="visually-hidden"><?= e(t("$p.yes")) ?></span></span><?php elseif ($c === 'no'): ?><span class="pv2-no" aria-hidden="true">—</span><span class="visually-hidden"><?= e(t("$p.no")) ?></span><?php else: ?><?= e($c) ?><?php endif; ?></td><?php endforeach; ?></tr>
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
  <div class="pv2-addons__more">
    <?php view('partials/modal', ['id' => 'pv2-addons-modal', 'trigger' => t("$p.addons_open"), 'title' => t("$p.addons_modal_title"), 'variant' => 'primary',
        'body' => function () use ($p, $shop): void { ?>
      <?php if ($shop): $lists = site_safe(fn () => cart_addon_lists(), ['techkids' => [], 'ednet' => [], 'resource' => []]); ?>
      <form class="pv2-acc pv2-picks" method="post" action="/handlers/cart" data-addons data-adding="<?= e(t("$p.addons_adding")) ?>" data-error="<?= e(t("$p.addons_error")) ?>">
        <?= csrf_field() ?><input type="hidden" name="action" value="addons"><input type="hidden" name="return" value="/pricing-v2#pv2-addons">
        <p class="pv2-acc__lead"><?= e(t("$p.addons_pick_lead")) ?></p>
        <?php $first = true; foreach ($lists as $group => $rows): if ($rows === []) { continue; } ?>
        <details class="pv2-acc__item" name="pv2-addon"<?= $first ? ' open' : '' ?>>
          <summary><span class="pv2-addon__icon" aria-hidden="true"><?= icon(['techkids' => 'code', 'ednet' => 'briefcase', 'resource' => 'folder'][$group]) ?></span><span class="pv2-acc__name"><strong><?= e(t("$p.addons_groups.$group")) ?></strong><small><?= e(t("$p.addons_count", ['n' => count($rows)])) ?></small></span><?= icon('chevron', 'pv2-acc__chev') ?></summary>
          <fieldset class="pv2-picks__list"><legend class="visually-hidden"><?= e(t("$p.addons_groups.$group")) ?></legend>
            <?php foreach ($rows as $r): ?>
            <input type="hidden" name="shown[]" value="<?= e($r['key']) ?>">
            <label class="pv2-pick"><input type="checkbox" name="pick[]" value="<?= e($r['key']) ?>"<?= $r['in'] ? ' checked' : '' ?>><span class="pv2-pick__name"><?= e($r['title']) ?><small><?= e($r['note']) ?></small></span><span class="pv2-pick__price"><?= money_html($r['amount']) ?></span></label>
            <?php endforeach; ?>
          </fieldset>
        </details>
        <?php $first = false; endforeach; ?>
        <details class="pv2-acc__item" name="pv2-addon">
          <summary><span class="pv2-addon__icon" aria-hidden="true"><?= icon('users') ?></span><span class="pv2-acc__name"><strong><?= e(t("$p.addons_groups.more")) ?></strong><small><?= e(t("$p.addons_more_note")) ?></small></span><?= icon('chevron', 'pv2-acc__chev') ?></summary>
          <ul class="pv2-picks__more">
            <?php foreach (array_slice(t_list("$p.addons"), 3) as $a): ?><li><a href="<?= e($a['url']) ?>"><?= icon($a['icon']) ?><span><strong><?= e($a['name']) ?></strong><small><?= e(t("$p.from")) ?> <?= money_html((int) $a['from']) ?> <?= e($a['unit']) ?></small></span></a></li><?php endforeach; ?>
          </ul>
        </details>
        <div class="pv2-picks__foot">
          <p class="pv2-picks__status" role="status" data-addons-status></p>
          <button class="btn btn--secondary btn--sm" type="submit" data-addons-submit><?= e(t("$p.addons_update")) ?></button>
          <a class="btn btn--primary btn--sm" href="/cart"><?= icon('cart') ?> <?= e(t("$p.addons_view_cart")) ?></a>
        </div>
      </form>
      <?php else: ?>
      <div class="pv2-acc">
        <p class="pv2-acc__lead"><?= e(t('billing.ask_parent')) ?></p>
        <?php foreach (t_list("$p.addons") as $a): ?><p><strong><?= e($a['name']) ?></strong> — <?= e($a['text']) ?></p><?php endforeach; ?>
      </div>
      <?php endif; ?>
    <?php }]); ?>
  </div>
  <p class="pv2-groups"><?= icon('list') ?> <?= e(t("$p.full_list")) ?> <a href="/pricing"><?= e(t("$p.full_list_link")) ?></a>.</p>
</div></section>
<?php });
