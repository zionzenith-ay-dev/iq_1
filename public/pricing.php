<?php
/**
 * IQSkool — Pricing (/pricing). The page heading is for screen readers only (PL-068: no intro or currency menu above the
 * banner; only a bare currency menu, PL-069). First a banner: the subscription covers StudyMate and MindGames; TechKids, the Resource Hub and EdNet (EdTech)
 * are premium add-ons. The footer's currency menu still converts prices (payment is always in naira). Then one row: Pro, Elite and Genius (per learner), then a group card whose mini tabs switch
 * between Family, Family Plus, Teacher Pro and School. Under the plans, the Free onboarding plan has its own card (PL-079:
 * StudyMate outlines only, 5 MindGames a week in any 2 games) with Start free → /start. The plan controls sit in one row.
 * Prices come from the price book (cat_prices) — never hard-coded. Tenure toggle: 3 / 6 / 12 months, then "Plan for" (PL-075):
 * the student's class category and age (partials/plan-for.php; ?level=&age= without JavaScript). "Choose this plan" sends
 * both to the cart, and checkout keeps the category on the child's profile — StudyMate opens that category only.
 * The mini tabs are radio buttons (CSS shows the chosen panel), so they work without JavaScript.
 * After the plans: two tabs (#course-fees, PL-074; radio buttons, so they work without JavaScript):
 *  - TechKids course fees — every TechKids course with its own one-off fee from the price book (cat_products kind
 *    course_addon, code techkids.<slug>, via techkids_courses()). Each row has a Select button that puts the course in
 *    the cart (/handlers/cart → /cart → /checkout?type=cart); a bar under the table shows what is selected.
 *  - Resources (#resource-prices) — IQSkool's own eBooks, eWorkbooks, Ed-tools and software from rs_items (rh_catalogue()),
 *    each a one-off purchase with Add to cart, or "Included in <plan>". A Type filter and a Sort menu (?rtype=…&rsort=…)
 *    work without JavaScript; pricing.js filters and sorts in place and opens this tab for #resource-prices links.
 * PL-077: the two-card banner (subscription + premium add-ons) is back above the plans. The course
 * fee table shows 8 rows, then a Show all toggle. Pro carries a "Recommended" badge; a trust row sits under the plans (checkbox + label, no JavaScript needed).
 * Then the premium add-ons (#add-ons, PL-069): TechKids (jumps to the fee table), EdNet courses (a pop-up order form,
 * partials/offer-form.php in partials/modal.php) and the Resource Hub (jumps to the Resources tab, PL-074).
 * Then a short tutoring section (#tutoring): Get a Tutor per hour, eTutor group and private classes per month, and
 * special-learner training (special-needs class per month, mentoring per hour) — "from" prices via tutoring_from_prices().
 * PL-081: kept as "Pricing v1" for reference (listed on the developer dashboard, noindex, out of the sitemap); /pricing-v2 is
 * the live page. Course-fee, resource and tutoring links still open their sections here.
 * Roles: public · Step 0.6 · Spec: docs/billing.md §1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

const FEE_ROWS_SHOWN = 8;   // course fee rows shown before "Show all" (PL-076; a CSS-only toggle, so it works without JavaScript)

$plans = catalog_plans_safe((string) config('app.region'));
$individual = array_values(array_filter($plans, fn ($p) => $p['kind'] === 'plan' && $p['code'] !== 'plan.free' && !in_array($p['code'], BILLING_ANNUAL_PLANS, true)));   // PL-083: v1 stays as it was (no Super)
$bulk = array_values(array_filter($plans, fn ($p) => $p['kind'] !== 'plan'));
$fees = array_values(array_filter(site_safe(fn () => techkids_courses(), []), fn ($c) => techkids_fee_label($c['fee_minor'] ?? null) !== ''));
csrf_token();   // start the session before any output (the Select buttons post a CSRF token)
$cart = cart();
$support = tutoring_from_prices();
$ednet = site_safe(fn () => cpd_price_list(), []);
$catalogue = site_safe(fn () => rh_catalogue(), []);
$resources = array_filter($catalogue, fn (array $r): bool => $r['price'] !== null);
// Resources tab: filter by type and sort, without JavaScript too (PL-074)
$rTypes = array_unique(array_column($catalogue, 'category_name', 'category'));
$rType = isset($_GET['rtype']) && isset($rTypes[(string) $_GET['rtype']]) ? (string) $_GET['rtype'] : '';
$rSort = in_array($_GET['rsort'] ?? '', ['price_asc', 'price_desc', 'title'], true) ? (string) $_GET['rsort'] : 'featured';
$rRows = array_values(array_filter($catalogue, fn (array $r): bool => $rType === '' || $r['category'] === $rType));
$priceOf = fn (array $r): int => $r['price'] ?? PHP_INT_MAX;
if ($rSort === 'price_asc') { usort($rRows, fn ($a, $b) => $priceOf($a) <=> $priceOf($b)); }
if ($rSort === 'price_desc') { usort($rRows, fn ($a, $b) => ($b['price'] ?? -1) <=> ($a['price'] ?? -1)); }
if ($rSort === 'title') { usort($rRows, fn ($a, $b) => strcasecmp($a['title'], $b['title'])); }
$rTab = $rType !== '' || $rSort !== 'featured';
$rPos = array_flip(array_keys($catalogue));   // featured order, for sorting back in pricing.js
// "Plan for" (PL-075): the student's class category and age, after the 3 / 6 / 12 months toggle (?level=&age=, or the cart's)
$forLevel = sm_level_param($_GET['level'] ?? null) ?? $cart['for']['level'];
$forAge = isset($_GET['age']) && ctype_digit((string) $_GET['age']) && (int) $_GET['age'] >= CART_AGE_MIN && (int) $_GET['age'] <= CART_AGE_MAX ? (int) $_GET['age'] : $cart['for']['age'];
$forLevel ??= $forAge !== null ? sm_level_for_age($forAge) : null;
$for = ['level' => $forLevel, 'age' => $forAge];
$courseFrom = $fees !== [] ? min(array_map(fn ($c) => (int) $c['fee_minor'], $fees)) : null;

public_page(['key' => 'pricing', 'title' => t('marketing.pricing.meta.title'), 'description' => t('marketing.pricing.meta.description'), 'js' => ['pricing'], 'noindex' => true],
    function () use ($individual, $bulk, $fees, $cart, $support, $ednet, $resources, $courseFrom, $catalogue, $rTypes, $rType, $rSort, $rRows, $rTab, $rPos, $for): void { $md = 'marketing.pricing.model'; ?>
<section class="section"><div class="container">
  <h1 class="visually-hidden"><?= e(t('marketing.pricing.title')) ?></h1>
  <div class="pricing-top"><?php view('partials/currency-picker', ['bare' => true, 'id' => 'currency-select-top']); ?></div>
  <section class="pricing-model" aria-label="<?= e(t("$md.label")) ?>">
    <div class="pricing-model__card pricing-model__card--sub">
      <p class="pricing-model__eyebrow"><?= icon('repeat') ?> <?= e(t("$md.sub_eyebrow")) ?></p>
      <h2 class="pricing-model__title"><?= e(t("$md.sub_title")) ?></h2>
      <?php if (t("$md.sub_text") !== ''): ?><p><?= e(t("$md.sub_text")) ?></p><?php endif; ?>
      <ul class="pricing-model__chips"><?php foreach (t_list("$md.sub_items") as $it): ?><li><?= icon($it['icon']) ?><?= e($it['text']) ?></li><?php endforeach; ?></ul>
    </div>
    <span class="pricing-model__plus" aria-hidden="true">+</span>
    <div class="pricing-model__card pricing-model__card--add">
      <p class="pricing-model__eyebrow"><?= icon('sparkle') ?> <?= e(t("$md.add_eyebrow")) ?></p>
      <h2 class="pricing-model__title"><?= e(t("$md.add_title")) ?></h2>
      <?php if (t("$md.add_text") !== ''): ?><p><?= e(t("$md.add_text")) ?></p><?php endif; ?>
      <ul class="pricing-model__chips"><?php foreach (t_list("$md.add_items") as $it): ?><li><a href="<?= e($it['url']) ?>"><?= icon($it['icon']) ?><?= e($it['text']) ?></a></li><?php endforeach; ?></ul>
    </div>
  </section>
  <?php if ($individual === [] && $bulk === []): ?>
    <?php view('partials/empty-state', ['text' => t('marketing.pricing.unavailable')]); ?>
  <?php else: ?>
    <div class="pricing-controls">
    <div class="tenure-toggle" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="3" aria-pressed="true"><?= e(t('marketing.pricing.tenure.three')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
    <form class="plan-for" method="get" action="/pricing#plans" data-plan-for aria-labelledby="plan-for-title">
      <p class="plan-for__title" id="plan-for-title"><?= icon('users') ?> <?= e(t('marketing.pricing.for.title')) ?></p>
      <?php view('partials/plan-for', ['id' => 'plan-for', 'level' => $for['level'], 'age' => $for['age']]); ?>
      <button class="btn btn--secondary btn--sm plan-for__go" type="submit" data-plan-for-go><?= e(t('marketing.pricing.for.show')) ?></button>
    </form>
    </div>
    <p class="plan-for__note field__hint"><?= icon('info') ?> <?= e(t('marketing.pricing.for.hint')) ?></p>
    <h2 class="visually-hidden"><?= e(t('marketing.pricing.individual')) ?> · <?= e(t('marketing.pricing.bulk')) ?></h2>
    <div class="price-grid price-grid--row" id="plans">
      <?php foreach ($individual as $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => $plan['code'] === 'plan.pro', 'badge' => $plan['code'] === 'plan.pro' ? t('marketing.pricing.recommended') : null, 'for' => $for]); } ?>
      <?php if ($bulk !== []): ?>
      <fieldset class="plan-tabs">
        <legend class="visually-hidden"><?= e(t('marketing.pricing.bulk')) ?></legend>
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
            <div class="plan-tabs__panel plan-tabs__panel--<?= e($v) ?>"><?php view('partials/price-card', ['plan' => $plan, 'featured' => true, 'for' => $for]); ?></div>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>
    </div>
    <ul class="pricing-trust" aria-label="<?= e(t('marketing.pricing.trust.label')) ?>">
      <?php foreach (t_list('marketing.pricing.trust.items') as $tr): ?><li><?= icon($tr['icon']) ?> <?= e($tr['text']) ?></li><?php endforeach; ?>
    </ul>
    <?php $ob = 'marketing.pricing.onboard'; ?>
    <section class="pricing-onboard" aria-labelledby="h-onboard">
      <div class="pricing-onboard__head">
        <p class="pricing-onboard__eyebrow"><?= icon('gift') ?> <?= e(t("$ob.eyebrow")) ?></p>
        <h2 class="pricing-onboard__title" id="h-onboard"><?= e(t("$ob.title")) ?> <span class="pricing-onboard__price"><?= e(t("$ob.price")) ?></span></h2>
        <p class="pricing-onboard__lead"><?= e(t("$ob.lead")) ?> <small><?= e(t("$ob.period")) ?></small></p>
      </div>
      <ul class="pricing-onboard__list">
        <?php foreach (t_list("$ob.items") as $it): ?><li><span class="pricing-onboard__icon" aria-hidden="true"><?= icon($it['icon']) ?></span><span><strong><?= e($it['title']) ?></strong><br><?= e($it['text']) ?></span></li><?php endforeach; ?>
      </ul>
      <a class="btn btn--primary pricing-onboard__cta" href="/start"><?= e(t("$ob.cta")) ?></a>
    </section>
  <?php endif; ?>
</div></section>
<?php $ad = 'marketing.pricing.addons';
$ednetFrom = $ednet !== [] ? min(array_map(fn ($c) => $c['prices'][3], $ednet)) : null;
$resFrom = $resources !== [] ? min(array_column($resources, 'price')) : null; ?>
<section class="section addons" id="add-ons" aria-labelledby="h-addons"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-addons"><?= e(t("$ad.title")) ?></h2>
    <p class="lead"><?= e(t("$ad.lead")) ?></p>
  </div>
  <div class="addons__grid">
    <article class="addon addon--techkids">
      <span class="addon__icon" aria-hidden="true"><?= icon('terminal') ?></span>
      <h3><?= e(t("$ad.techkids.title")) ?></h3>
      <?php if ($courseFrom !== null): ?><p class="addon__price"><small><?= e(t("$ad.from")) ?></small> <strong><?= money_html($courseFrom) ?></strong> <small><?= e(t("$ad.per_course")) ?></small></p><?php endif; ?>
      <p><?= e(t("$ad.techkids.text")) ?></p>
      <div class="addon__actions"><a class="btn btn--primary" href="#course-fees"><?= e(t("$ad.techkids.cta")) ?></a>
        <a class="addon__more" href="<?= e(t("$ad.techkids.more_href")) ?>"><?= e(t("$ad.techkids.more")) ?> <span aria-hidden="true">→</span></a></div>
    </article>
    <article class="addon addon--ednet">
      <span class="addon__icon" aria-hidden="true"><?= icon('briefcase') ?></span>
      <h3><?= e(t("$ad.ednet.title")) ?></h3>
      <?php if ($ednetFrom !== null): ?><p class="addon__price"><small><?= e(t("$ad.from")) ?></small> <strong><?= money_html($ednetFrom) ?></strong> <small><?= e(t("$ad.for_3")) ?></small></p><?php endif; ?>
      <p><?= e(t("$ad.ednet.text")) ?></p>
      <div class="addon__actions">
        <?php view('partials/modal', ['id' => 'modal-ednet', 'trigger' => t("$ad.ednet.cta"), 'title' => t("$ad.ednet.modal_title"), 'variant' => 'primary',
            'body' => function () use ($ednet, $ad): void { view('partials/offer-form', ['kind' => 'course', 'items' => $ednet, 'k' => "$ad.ednet", 'ad' => $ad]); }]); ?>
        <a class="addon__more" href="<?= e(t("$ad.ednet.more_href")) ?>"><?= e(t("$ad.ednet.more")) ?> <span aria-hidden="true">→</span></a></div>
    </article>
    <article class="addon addon--resources">
      <span class="addon__icon" aria-hidden="true"><?= icon('folder') ?></span>
      <h3><?= e(t("$ad.resources.title")) ?></h3>
      <?php if ($resFrom !== null): ?><p class="addon__price"><small><?= e(t("$ad.from")) ?></small> <strong><?= money_html($resFrom) ?></strong> <small><?= e(t("$ad.resources.once")) ?></small></p><?php endif; ?>
      <p><?= e(t("$ad.resources.text")) ?></p>
      <div class="addon__actions"><a class="btn btn--primary" href="#resource-prices" data-pick-fees="resources"><?= e(t("$ad.resources.cta")) ?></a>
        <a class="addon__more" href="<?= e(t("$ad.resources.more_href")) ?>"><?= e(t("$ad.resources.more")) ?> <span aria-hidden="true">→</span></a></div>
    </article>
  </div>
  <p class="fee-table__note"><?= icon('info') ?> <?= e(t("$ad.note")) ?></p>
</div></section>
<?php if ($fees !== [] || $catalogue !== []): $f = 'marketing.pricing.fees'; $rs = "$f.res"; $shop = cart_can_shop();
$resInCart = array_column(array_filter($cart['items'] ?? [], fn ($i) => $i['kind'] === 'resource'), 'ref', 'ref'); ?>
<section class="section section--alt course-fees" id="course-fees" aria-labelledby="h-course-fees"><div class="container">
  <h2 class="visually-hidden" id="h-course-fees"><?= e(t("$f.tabs_label")) ?></h2>
  <div class="fee-tabs">
    <input class="fee-tabs__input" type="radio" name="fee-tab" id="fee-tab-courses" value="courses"<?= $rTab || $fees === [] ? '' : ' checked' ?>>
    <input class="fee-tabs__input" type="radio" name="fee-tab" id="fee-tab-resources" value="resources"<?= $rTab || $fees === [] ? ' checked' : '' ?>>
    <div class="fee-tabs__list" role="presentation">
      <?php if ($fees !== []): ?><label class="fee-tabs__tab fee-tabs__tab--courses" for="fee-tab-courses"><?= icon('terminal') ?> <?= e(t("$f.tab_courses")) ?> <span class="fee-tabs__count"><?= count($fees) ?></span></label><?php endif; ?>
      <label class="fee-tabs__tab fee-tabs__tab--resources" for="fee-tab-resources"><?= icon('folder') ?> <?= e(t("$f.tab_resources")) ?> <span class="fee-tabs__count"><?= count($catalogue) ?></span></label>
    </div>
    <hr class="tabs-rule">
    <?php if ($fees !== []): ?>
    <div class="fee-tabs__panel fee-tabs__panel--courses">
      <div class="section-head section-head--center">
        <h3 class="fee-tabs__title"><?= e(t("$f.title")) ?></h3>
        <p class="lead"><?= e(t("$f.lead")) ?></p>
      </div>
    <input class="fee-more__input visually-hidden" type="checkbox" id="fee-more"<?= count($fees) > FEE_ROWS_SHOWN ? '' : ' disabled' ?>>
    <div class="fee-table fee-table--short" role="region" aria-labelledby="h-course-fees" tabindex="0">
      <table class="table">
        <caption class="visually-hidden"><?= e(t("$f.caption", ['n' => count($fees)])) ?></caption>
        <thead><tr><th scope="col"><?= e(t("$f.cols.course")) ?></th><th scope="col"><?= e(t("$f.cols.level")) ?></th><th scope="col"><?= e(t("$f.cols.ages")) ?></th><th scope="col"><?= e(t("$f.cols.length")) ?></th><th scope="col" class="fee-table__fee"><?= e(t("$f.cols.fee")) ?></th><th scope="col" class="fee-table__select"><?= e(t("$f.cols.select")) ?></th></tr></thead>
        <tbody>
          <?php foreach ($fees as $i => $c): $in = in_array($c['slug'], $cart['courses'], true); $cls = trim(($in ? 'is-selected' : '') . ($i >= FEE_ROWS_SHOWN && !$in ? ' is-more' : '')); ?>
          <tr<?= $cls !== '' ? ' class="' . $cls . '"' : '' ?>>
            <th scope="row"><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a></th>
            <td><span class="badge badge--<?= e($c['tier']) ?>"><?= e(techkids_level_label($c)) ?></span></td>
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
    <?php if (count($fees) > FEE_ROWS_SHOWN): ?><p class="fee-more"><label class="btn btn--ghost btn--sm fee-more__btn" for="fee-more"><span class="fee-more__show"><?= icon('chevron') ?> <?= e(t("$f.show_all", ['n' => count($fees)])) ?></span><span class="fee-more__hide"><?= e(t("$f.show_less")) ?></span></label></p><?php endif; ?>
    <?php if ($cart['courses'] !== []): $sum = cart_summary(); ?>
    <div class="cart-bar" role="status">
      <span class="cart-bar__text"><?= icon('cart') ?> <?= str_replace('@@total@@', money_html($sum['total']), e(t("$f.bar", ['n' => count($sum['courses']) + ($sum['plan'] ? 1 : 0), 'total' => '@@total@@']))) ?></span>
      <a class="btn btn--primary" href="/cart"><?= e(t("$f.bar_cta")) ?> <?= icon('chevron') ?></a>
    </div>
    <?php endif; ?>
    </div>
    <?php endif; ?>
    <div class="fee-tabs__panel fee-tabs__panel--resources" id="resource-prices">
      <div class="section-head section-head--center">
        <h3 class="fee-tabs__title"><?= e(t("$rs.title")) ?></h3>
        <p class="lead"><?= e(t("$rs.lead")) ?></p>
      </div>
      <?php if ($catalogue === []): ?>
        <?php view('partials/empty-state', ['text' => t("$rs.none")]); ?>
      <?php else: ?>
      <form class="res-filter" method="get" action="/pricing#resource-prices" data-res-filter>
        <div class="field"><label for="rtype"><?= e(t("$rs.filter")) ?></label>
          <select id="rtype" name="rtype"><option value=""><?= e(t("$rs.all")) ?></option><?php foreach ($rTypes as $code => $name): ?><option value="<?= e($code) ?>"<?= $code === $rType ? ' selected' : '' ?>><?= e($name) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="rsort"><?= e(t("$rs.sort")) ?></label>
          <select id="rsort" name="rsort"><?php foreach (t_list("$rs.sorts") as $code => $label): ?><option value="<?= e($code) ?>"<?= $code === $rSort ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn--ghost btn--sm res-filter__go" type="submit"><?= e(t("$rs.apply")) ?></button>
        <p class="res-filter__count muted" data-res-count aria-live="polite"><?= e(t("$rs.caption", ['n' => count($rRows)])) ?></p>
      </form>
      <div class="fee-table" role="region" aria-label="<?= e(t("$rs.title")) ?>" tabindex="0">
        <table class="table res-table" data-res-table data-caption="<?= e(t("$rs.caption")) ?>">
          <caption class="visually-hidden"><?= e(t("$rs.caption", ['n' => count($rRows)])) ?></caption>
          <thead><tr><th scope="col"><?= e(t("$rs.cols.item")) ?></th><th scope="col"><?= e(t("$rs.cols.type")) ?></th><th scope="col"><?= e(t("$rs.cols.for")) ?></th><th scope="col" class="fee-table__fee"><?= e(t("$rs.cols.price")) ?></th><th scope="col" class="fee-table__select"><?= e(t("$rs.cols.buy")) ?></th></tr></thead>
          <tbody>
            <?php foreach ($rRows as $r): $slug = $r['slug']; $in = isset($resInCart[$slug]); ?>
            <tr data-cat="<?= e($r['category']) ?>" data-price="<?= (int) ($r['price'] ?? 0) ?>" data-title="<?= e(mb_strtolower($r['title'])) ?>" data-order="<?= (int) $rPos[$slug] ?>"<?= $in ? ' class="is-selected"' : '' ?>>
              <th scope="row"><a href="/resource-hub/item?slug=<?= e(rawurlencode($slug)) ?>"><?= e($r['title']) ?></a><?php if ($r['summary'] !== ''): ?><small class="res-table__summary"><?= e($r['summary']) ?></small><?php endif; ?></th>
              <td><span class="chip"><?= e($r['category_name']) ?></span></td>
              <td><?= e($r['audience'] === 'learner' ? t("$rs.ages", ['min' => $r['min_age'], 'max' => $r['max_age']]) : t("$rs.audiences." . $r['audience'])) ?></td>
              <td class="fee-table__fee"><?php if ($r['price'] !== null): ?><strong><?= money_html((int) $r['price']) ?></strong> <small class="muted"><?= e(t("$rs.once")) ?></small><?php if ($r['tier']): ?><small class="res-table__also"><?= e(t("$rs.also_included", ['tier' => t('common.tiers.' . $r['tier'])])) ?></small><?php endif; ?>
                <?php else: ?><span class="res-table__included"><?= e(t("$rs.included", ['tier' => t('common.tiers.' . $r['tier'])])) ?></span><?php endif; ?></td>
              <td class="fee-table__select">
                <?php if ($r['price'] === null): ?><a class="btn btn--ghost btn--sm" href="#plans"><?= e(t("$rs.see_plans")) ?></a>
                <?php elseif (!$shop): ?><span class="muted"><?= e(t("$rs.ask_parent")) ?></span>
                <?php elseif ($in): ?><a class="btn btn--sm btn--selected" href="/cart"><?= icon('check') ?> <?= e(t("$rs.in_cart")) ?></a>
                <?php else: ?>
                <form method="post" action="/handlers/cart"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="add_item"><input type="hidden" name="kind" value="resource"><input type="hidden" name="ref" value="<?= e($slug) ?>"><input type="hidden" name="months" value="0"><input type="hidden" name="return" value="/pricing#resource-prices">
                  <button class="btn btn--sm btn--primary" type="submit" aria-label="<?= e(t("$rs.add_label", ['item' => $r['title']])) ?>"><?= icon('cart') ?> <?= e(t('marketing.cart.buy.add')) ?></button>
                </form>
                <?php endif; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <p class="res-table__empty muted" data-res-empty<?= $rRows === [] ? '' : ' hidden' ?>><?= e(t("$rs.none_type")) ?></p>
      </div>
      <p class="fee-table__note"><?= icon('info') ?> <?= e(t("$rs.note")) ?></p>
      <?php endif; ?>
    </div>
  </div>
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
