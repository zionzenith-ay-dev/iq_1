<?php
/**
 * "Plan for" menus (PL-075): the student's class category (Elementary, Middle School, High School, A-Level, each with its
 * usual ages) and the student's age (4–19). A StudyMate subscription opens one class category, so the plan is bought
 * for one. With JavaScript, choosing an age picks the matching category (pricing.js). Used on /pricing (after the 3 / 6 /
 * 12 months toggle) and in the cart's plan card.
 * Vars: $id (prefix for the field ids), $level (code or null), $age (int or null), $hint? (true shows the line under the menus)
 */
declare(strict_types=1);
$pf = 'marketing.pricing.for';
?>
<div class="plan-for__fields">
  <div class="field plan-for__field">
    <label for="<?= e($id) ?>-level"><?= icon('book') ?> <?= e(t("$pf.level")) ?></label>
    <select id="<?= e($id) ?>-level" name="level" data-plan-level>
      <option value=""><?= e(t("$pf.level_any")) ?></option>
      <?php foreach (SM_LEVEL_AGES as $code => [$min, $max]): ?>
        <option value="<?= e($code) ?>" data-min="<?= $min ?>" data-max="<?= $max ?>"<?= $code === $level ? ' selected' : '' ?>><?= e(t("etutor.level_$code") . ' · ' . t("$pf.ages", ['min' => $min, 'max' => $max])) ?></option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="field plan-for__field plan-for__field--age">
    <label for="<?= e($id) ?>-age"><?= icon('user') ?> <?= e(t("$pf.age")) ?></label>
    <select id="<?= e($id) ?>-age" name="age" data-plan-age>
      <option value=""><?= e(t("$pf.age_any")) ?></option>
      <?php for ($a = CART_AGE_MIN; $a <= CART_AGE_MAX; $a++): ?>
        <option value="<?= $a ?>" data-level="<?= e(sm_level_for_age($a)) ?>"<?= $a === $age ? ' selected' : '' ?>><?= e(t("$pf.age_n", ['n' => $a])) ?></option>
      <?php endfor; ?>
    </select>
  </div>
</div>
<?php if (!empty($hint)): ?><p class="plan-for__hint field__hint"><?= icon('info') ?> <?= e(t("$pf.hint")) ?></p><?php endif; ?>
