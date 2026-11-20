<?php
/**
 * Report a concern: a collapsible form that files a safety report (children and adults). Vars: $return (path to come
 * back to), $child (bool: simpler wording), $targetType?, $targetId? (what is being reported, when known).
 * Step 0.10 · docs/safeguarding-and-child-safety.md §6
 */
declare(strict_types=1);
$uid = 'rc-' . substr(md5((string) ($return ?? '') . ($targetId ?? '')), 0, 6);
?>
<details class="panel report-concern">
  <summary><?= icon('flag') ?> <?= e(t('safety.report_title')) ?></summary>
  <p class="muted"><?= e(t(!empty($child) ? 'safety.report_child_lead' : 'safety.report_lead')) ?></p>
  <form class="form" method="post" action="/handlers/safety-report"><?= csrf_field() ?>
    <input type="hidden" name="return" value="<?= e((string) ($return ?? '/')) ?>">
    <input type="hidden" name="target_type" value="<?= e((string) ($targetType ?? 'other')) ?>">
    <?php if (!empty($targetId)): ?><input type="hidden" name="target_id" value="<?= e((string) $targetId) ?>"><?php endif; ?>
    <fieldset class="role-picker"><legend><?= e(t('safety.what')) ?></legend>
      <?php foreach ((array) trans_raw('safety.categories') as $code => $label): ?>
        <label class="role-option"><input type="radio" name="category" value="<?= e($code) ?>" required><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </fieldset>
    <div class="field"><label for="<?= e($uid) ?>"><?= e(t('safety.details')) ?></label><textarea id="<?= e($uid) ?>" name="details" maxlength="4000"></textarea></div>
    <p class="field__hint"><?= e(t('safety.emergency')) ?></p>
    <button class="btn btn--primary" type="submit"><?= e(t('safety.send')) ?></button>
  </form>
</details>
