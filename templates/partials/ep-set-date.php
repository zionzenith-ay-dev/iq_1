<?php
/**
 * IQSkool — ExamPrep "Set date" pop-over (PL-081): the date of the learner's next mock attempt for one exam, and the
 * level they plan to sit. Vars: $exam (code), $plan (?array planned_for, difficulty), $next (first allowed Y-m-d),
 * $return (page to come back to), $levels (optional: code => ['ready' => bool]).
 */
declare(strict_types=1);
$levels ??= array_fill_keys(EP_DIFFICULTIES, ['ready' => true]);
$id = 'epd-' . preg_replace('/[^a-z0-9-]/', '', (string) $exam);
?>
<details class="ep-date">
  <summary class="btn btn--secondary btn--sm"><?= icon('calendar') ?> <?= e(t('examprep.set_date')) ?></summary>
  <form class="ep-date__form" method="post" action="/handlers/examprep-plan"><?= csrf_field() ?>
    <input type="hidden" name="exam" value="<?= e($exam) ?>"><input type="hidden" name="return" value="<?= e($return) ?>">
    <p class="ep-date__title"><strong><?= e(t('examprep.set_date_title')) ?></strong></p>
    <label for="<?= e($id) ?>-d"><?= e(t('examprep.set_date_label')) ?></label>
    <input id="<?= e($id) ?>-d" type="date" name="date" min="<?= e($next) ?>" max="<?= e(gmdate('Y-m-d', strtotime('+1 year'))) ?>" value="<?= e($plan['planned_for'] ?? $next) ?>" required>
    <label for="<?= e($id) ?>-l"><?= e(t('examprep.difficulty')) ?></label>
    <select id="<?= e($id) ?>-l" name="difficulty">
      <?php foreach (EP_DIFFICULTIES as $d): if (!($levels[$d]['ready'] ?? false)) { continue; } ?><option value="<?= e($d) ?>"<?= ($plan['difficulty'] ?? 'std') === $d ? ' selected' : '' ?>><?= e(t("examprep.diff.$d")) ?></option><?php endforeach; ?>
    </select>
    <p class="muted ep-date__rule"><small><?= e(t('examprep.month_rule')) ?></small></p>
    <div class="ep-date__actions"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('examprep.set_date_save')) ?></button>
      <?php if ($plan !== null): ?><button class="btn btn--ghost btn--sm" type="submit" name="clear" value="1" formnovalidate><?= e(t('examprep.set_date_clear')) ?></button><?php endif; ?></div>
  </form>
</details>
