<?php
/**
 * IQSkool — Family & school builder (PL-080), the collapsible right sidebar on /pricing-v2. A plan per student (class
 * category + Pro/Elite/Genius) with an optional TechKids course and Resource Hub item each; the group discount
 * (bil_group_discounts) is on the plans. Posts to /handlers/group-plan (op=build), which saves the group and opens
 * /group-plan?t=… to review and pay. A <details>, so it opens and closes without JavaScript; it starts closed (PL-082) until the
 * visitor opens it. PL-084: on tablets and up it is a tab fixed to the right edge of the screen (the social bar is on the
 * left) and opens as a drawer from the right. group-plan.js adds rows.
 */
declare(strict_types=1);

$b = 'pricingv2.builder';
$courses = site_safe(fn () => cart_course_catalogue(), []);
$resources = array_values(array_filter(site_safe(fn () => rh_catalogue(), []), fn ($r) => (int) ($r['price_minor'] ?? 0) > 0));
$tiers = site_safe(fn () => gp_discount_tiers(), ['family' => [], 'school' => []]);
$levels = t_list('pricingv2.level_names');
$row = function (string $i) use ($b, $courses, $resources, $levels): void { ?>
  <fieldset class="gp-row" data-gp-row>
    <legend><?= e(t("$b.student", ['n' => is_numeric($i) ? (int) $i + 1 : '#'])) ?></legend>
    <label class="gp-field gp-field--name"><span><?= e(t("$b.name")) ?></span><input type="text" name="members[<?= e($i) ?>][name]" maxlength="80" autocomplete="off"></label>
    <div class="gp-pair">
      <label class="gp-field"><span><?= e(t("$b.level")) ?></span>
        <select name="members[<?= e($i) ?>][level]"><?php foreach ($levels as $code => $name): ?><option value="<?= e($code) ?>"><?= e($name) ?></option><?php endforeach; ?></select></label>
      <label class="gp-field"><span><?= e(t("$b.tier")) ?></span>
        <select name="members[<?= e($i) ?>][tier]"><?php foreach (GP_TIERS as $tier): ?><option value="<?= e($tier) ?>"><?= e(t("pricingv2.plans.$tier.name")) ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="gp-field"><span><?= e(t("$b.techkids")) ?></span>
      <select name="members[<?= e($i) ?>][techkids]"><option value=""><?= e(t("$b.none")) ?></option>
        <?php foreach ($courses as $slug => $c): ?><option value="<?= e($slug) ?>"><?= e($c['title']) ?> · <?= e(format_money((int) $c['fee_minor'])) ?></option><?php endforeach; ?></select></label>
    <label class="gp-field"><span><?= e(t("$b.resource")) ?></span>
      <select name="members[<?= e($i) ?>][resource]"><option value=""><?= e(t("$b.none")) ?></option>
        <?php foreach ($resources as $r): ?><option value="<?= e($r['slug']) ?>"><?= e($r['title']) ?> · <?= e(format_money((int) $r['price_minor'])) ?></option><?php endforeach; ?></select></label>
  </fieldset>
<?php };
?>
<aside class="pv2-side" aria-labelledby="gp-title">
  <details class="gp" data-gp>
    <summary class="gp__toggle"><?= icon('users') ?> <span id="gp-title"><?= e(t("$b.toggle")) ?></span><?= icon('chevron', 'gp__chev') ?></summary>
    <form class="gp__form" method="post" action="/handlers/group-plan" data-gp-form data-max-family="<?= GP_MAX_MEMBERS['family'] ?>" data-max-school="<?= GP_MAX_MEMBERS['school'] ?>"><?= csrf_field() ?>
      <input type="hidden" name="op" value="build">
      <p class="gp__lead"><?= e(t("$b.lead")) ?></p>
      <fieldset class="gp-kinds"><legend><?= e(t("$b.kind")) ?></legend>
        <?php foreach (t_list("$b.kinds") as $k => $label): ?>
          <label class="gp-kind"><input type="radio" name="kind" value="<?= e($k) ?>"<?= $k === 'family' ? ' checked' : '' ?> data-gp-kind><span><?= icon($k === 'family' ? 'heart' : 'building') ?> <?= e($label) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <label class="gp-field gp-field--school" data-gp-school><span><?= e(t("$b.school_name")) ?></span><input type="text" name="school_name" maxlength="160" autocomplete="organization"></label>
      <label class="gp-field"><span><?= e(t("$b.term")) ?></span>
        <select name="term"><?php foreach ([3, 6, 12] as $n): ?><option value="<?= $n ?>"><?= e(t("pricingv2.terms.$n")) ?><?= $n > 3 ? ' · ' . e(t('pricingv2.save', ['pct' => $n === 6 ? 10 : 20])) : '' ?></option><?php endforeach; ?></select></label>
      <div class="gp-rows" data-gp-rows><?php foreach (['0', '1', '2'] as $i) { $row($i); } ?></div>
      <template data-gp-template><?php $row('__N__'); ?></template>
      <button class="btn btn--ghost btn--sm gp__add" type="button" data-gp-add hidden>+ <?= e(t("$b.add_row")) ?></button>
      <p class="gp__note"><?= e(t("$b.more_rows", ['family' => GP_MAX_MEMBERS['family'], 'school' => GP_MAX_MEMBERS['school']])) ?></p>
      <div class="gp__discounts"><strong><?= icon('tag') ?> <?= e(t("$b.discounts")) ?></strong>
        <ul><?php foreach ($tiers as $kind => $list): foreach ($list as [$min, $bps]): ?><li><?= e(t("$b.discount_$kind", ['pct' => intdiv($bps, 100), 'n' => $min])) ?></li><?php endforeach; endforeach; ?></ul>
        <small><?= e(t("$b.addons_note")) ?></small></div>
      <button class="btn btn--primary btn--block" type="submit"><?= e(t("$b.submit")) ?></button>
    </form>
  </details>
</aside>
