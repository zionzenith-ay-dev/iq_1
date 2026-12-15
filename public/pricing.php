<?php
/**
 * IQSkool — Pricing (/pricing). First a banner: the subscription covers StudyMate and MindGames; TechKids, the Resource
 * Hub and EdNet (EdTech) are premium add-ons. A currency menu shows approximate prices in USD, EUR, GHS, ZAR or KES
 * (templates/partials/currency-picker.php; payment is always in naira). Then one row: Pro, Elite and Genius (per learner), then a group card whose mini tabs switch
 * between Family, Family Plus, Teacher Pro and School. Free is not listed here: free users start at /start.
 * Prices come from the price book (cat_prices) — never hard-coded. Tenure toggle: 3 / 6 / 12 months.
 * The mini tabs are radio buttons (CSS shows the chosen panel), so they work without JavaScript.
 * After the plans: the course fee table (#course-fees) — every TechKids course with its own one-off fee from the price book
 * (cat_products kind course_addon, code techkids.<slug>, via techkids_courses()). Each row has a Select button that puts the
 * course in the cart (/handlers/cart → /cart → /checkout?type=cart); a bar under the table shows what is selected.
 * Then a short tutoring section (#tutoring): Get a Tutor per hour, eTutor group and private classes per month, and
 * special-learner training (special-needs class per month, mentoring per hour) — "from" prices via tutoring_from_prices().
 * Roles: public · Step 0.6 · Spec: docs/billing.md §1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$plans = catalog_plans_safe((string) config('app.region'));
$individual = array_values(array_filter($plans, fn ($p) => $p['kind'] === 'plan' && $p['code'] !== 'plan.free'));
$bulk = array_values(array_filter($plans, fn ($p) => $p['kind'] !== 'plan'));
$fees = array_values(array_filter(site_safe(fn () => techkids_courses(), []), fn ($c) => techkids_fee_label($c['fee_minor'] ?? null) !== ''));
csrf_token();   // start the session before any output (the Select buttons post a CSRF token)
$cart = cart();
$support = tutoring_from_prices();

public_page(['key' => 'pricing', 'title' => t('marketing.pricing.meta.title'), 'description' => t('marketing.pricing.meta.description')],
    function () use ($individual, $bulk, $fees, $cart, $support): void { $md = 'marketing.pricing.model'; ?>
<section class="section"><div class="container">
  <div class="pricing-head">
    <div><h1><?= e(t('marketing.pricing.title')) ?></h1>
      <p class="lead"><?= e(t('marketing.pricing.intro')) ?></p></div>
    <?php view('partials/currency-picker'); ?>
  </div>
  <section class="pricing-model" aria-label="<?= e(t("$md.label")) ?>">
    <div class="pricing-model__card pricing-model__card--sub">
      <p class="pricing-model__eyebrow"><?= icon('repeat') ?> <?= e(t("$md.sub_eyebrow")) ?></p>
      <h2 class="pricing-model__title"><?= e(t("$md.sub_title")) ?></h2>
      <p><?= e(t("$md.sub_text")) ?></p>
      <ul class="pricing-model__chips"><?php foreach (t_list("$md.sub_items") as $it): ?><li><?= icon($it['icon']) ?><?= e($it['text']) ?></li><?php endforeach; ?></ul>
    </div>
    <span class="pricing-model__plus" aria-hidden="true">+</span>
    <div class="pricing-model__card pricing-model__card--add">
      <p class="pricing-model__eyebrow"><?= icon('sparkle') ?> <?= e(t("$md.add_eyebrow")) ?></p>
      <h2 class="pricing-model__title"><?= e(t("$md.add_title")) ?></h2>
      <p><?= e(t("$md.add_text")) ?></p>
      <ul class="pricing-model__chips"><?php foreach (t_list("$md.add_items") as $it): ?><li><a href="<?= e($it['url']) ?>"><?= icon($it['icon']) ?><?= e($it['text']) ?></a></li><?php endforeach; ?></ul>
    </div>
  </section>
  <?php if ($individual === [] && $bulk === []): ?>
    <?php view('partials/empty-state', ['text' => t('marketing.pricing.unavailable')]); ?>
  <?php else: ?>
    <div class="tenure-toggle" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="3" aria-pressed="true"><?= e(t('marketing.pricing.tenure.three')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
    <h2 class="visually-hidden"><?= e(t('marketing.pricing.individual')) ?> · <?= e(t('marketing.pricing.bulk')) ?></h2>
    <div class="price-grid price-grid--row">
      <?php foreach ($individual as $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $plan['code'] === 'plan.pro']); } ?>
      <?php if ($bulk !== []): ?>
      <fieldset class="plan-tabs">
        <legend class="plan-tabs__legend"><?= e(t('marketing.pricing.bulk')) ?></legend>
        <?php foreach ($bulk as $i => $plan): $v = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)); ?>
          <input class="plan-tabs__input" type="radio" name="group-plan" id="group-<?= e($v) ?>" value="<?= e($v) ?>"<?= $i === 0 ? ' checked' : '' ?>>
        <?php endforeach; ?>
        <div class="plan-tabs__list">
          <?php foreach ($bulk as $plan): $v = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)); ?>
            <label class="plan-tabs__tab plan-tabs__tab--<?= e($v) ?>" for="group-<?= e($v) ?>"><?= e($plan['name']) ?></label>
          <?php endforeach; ?>
        </div>
        <hr class="tabs-rule">
        <div class="plan-tabs__panels">
          <?php foreach ($bulk as $plan): $v = str_replace('_', '-', substr((string) strrchr('.' . $plan['code'], '.'), 1)); ?>
            <div class="plan-tabs__panel plan-tabs__panel--<?= e($v) ?>"><?php view('partials/price-card', ['plan' => $plan, 'featured' => true]); ?></div>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>
    </div>
    <p class="pricing-free"><?= icon('gift') ?> <?= e(t('marketing.pricing.free_note')) ?> <a href="/start"><?= e(t('marketing.pricing.free_link')) ?></a></p>
  <?php endif; ?>
</div></section>
<?php if ($fees !== []): $f = 'marketing.pricing.fees'; ?>
<section class="section section--alt course-fees" id="course-fees" aria-labelledby="h-course-fees"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-course-fees"><?= e(t("$f.title")) ?></h2>
    <p class="lead"><?= e(t("$f.lead")) ?></p>
  </div>
  <div class="fee-table" role="region" aria-labelledby="h-course-fees" tabindex="0">
    <table class="table">
      <caption class="visually-hidden"><?= e(t("$f.caption", ['n' => count($fees)])) ?></caption>
      <thead><tr><th scope="col"><?= e(t("$f.cols.course")) ?></th><th scope="col"><?= e(t("$f.cols.level")) ?></th><th scope="col"><?= e(t("$f.cols.ages")) ?></th><th scope="col"><?= e(t("$f.cols.length")) ?></th><th scope="col" class="fee-table__fee"><?= e(t("$f.cols.fee")) ?></th><th scope="col" class="fee-table__select"><?= e(t("$f.cols.select")) ?></th></tr></thead>
      <tbody>
        <?php foreach ($fees as $c): $in = in_array($c['slug'], $cart['courses'], true); ?>
        <tr<?= $in ? ' class="is-selected"' : '' ?>>
          <th scope="row"><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a></th>
          <td><span class="badge badge--<?= e($c['tier']) ?>"><?= e(t('common.tiers.' . $c['tier'])) ?></span></td>
          <td><?= e($c['min_age']) ?>–<?= e($c['max_age']) ?></td>
          <td><?= $c['duration_weeks'] ? e(t('marketing.course.weeks', ['n' => $c['duration_weeks']])) : '—' ?></td>
          <td class="fee-table__fee"><strong><?= money_html((int) $c['fee_minor']) ?></strong></td>
          <td class="fee-table__select">
            <form method="post" action="/handlers/cart"><?= csrf_field() ?>
              <input type="hidden" name="action" value="<?= $in ? 'remove' : 'add' ?>"><input type="hidden" name="course" value="<?= e($c['slug']) ?>"><input type="hidden" name="return" value="/pricing#course-fees">
              <button class="btn btn--sm <?= $in ? 'btn--selected' : 'btn--primary' ?>" type="submit" aria-label="<?= e(t($in ? "$f.remove_label" : "$f.select_label", ['course' => $c['title']])) ?>"><?= icon($in ? 'check' : 'cart') ?> <?= e(t($in ? "$f.selected" : "$f.select")) ?></button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="fee-table__note"><?= icon('info') ?> <?= e(t("$f.note")) ?></p>
  <?php if ($cart['courses'] !== []): $sum = cart_summary(); ?>
  <div class="cart-bar" role="status">
    <span class="cart-bar__text"><?= icon('cart') ?> <?= str_replace('@@total@@', money_html($sum['total']), e(t("$f.bar", ['n' => count($sum['courses']) + ($sum['plan'] ? 1 : 0), 'total' => '@@total@@']))) ?></span>
    <a class="btn btn--primary" href="/cart"><?= e(t("$f.bar_cta")) ?> <?= icon('chevron') ?></a>
  </div>
  <?php endif; ?>
</div></section>
<?php endif; ?>
<?php $sp = 'marketing.pricing.support'; ?>
<section class="section support-prices" id="tutoring" aria-labelledby="h-tutoring"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-tutoring"><?= e(t("$sp.title")) ?></h2>
    <p class="lead"><?= e(t("$sp.lead")) ?></p>
  </div>
  <ul class="support-prices__grid">
    <?php foreach (t_list("$sp.items") as $code => $it): $from = $support[$it['price']] ?? null; ?>
    <li class="support-prices__item support-prices__item--<?= e($code) ?>">
      <span class="support-prices__icon" aria-hidden="true"><?= icon($it['icon']) ?></span>
      <h3><?= e($it['title']) ?></h3>
      <p class="support-prices__price"><?php if ($from !== null): ?><small><?= e(t("$sp.from")) ?></small> <strong><?= money_html($from) ?></strong><small><?= e(t("$sp." . $it['per'])) ?></small><?php else: ?><small><?= e(t('marketing.pricing.unavailable')) ?></small><?php endif; ?></p>
      <p class="support-prices__text"><?= e($it['text']) ?></p>
      <?php if (isset($it['extra']) && $support['mentoring_hour'] !== null): ?><p class="support-prices__extra"><?= icon('star') ?> <?= t_money("$sp.items.$code.extra", ['price' => $support['mentoring_hour']]) ?></p><?php endif; ?>
      <a class="support-prices__link" href="<?= e($it['href']) ?>"><?= e($it['link']) ?> <span aria-hidden="true">→</span></a>
    </li>
    <?php endforeach; ?>
  </ul>
  <p class="fee-table__note"><?= icon('info') ?> <?= e(t("$sp.note")) ?></p>
</div></section>
<section class="section"><div class="container"><?php view('partials/faq-link', ['topic' => 'pricing']); ?></div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
