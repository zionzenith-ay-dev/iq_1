<?php
/**
 * ExamPrep sample questions (PL-086): IQSkool practice items in the exam's style, each with a hidden answer.
 * Used by the learner Overview page and the public exam page. Vars: $samples (from ep_samples()), $showTopic? (bool, default true)
 */
declare(strict_types=1);
?>
<ol class="ep-samples__list"><?php foreach ($samples as $q): ?>
  <li class="ep-sample"><?php if ($showTopic ?? true): ?><p class="ep-sample__topic"><?= e($q['topic']) ?></p><?php endif; ?><p class="ep-sample__q"><?= e($q['q']) ?></p>
    <ol class="ep-sample__opts" type="A"><?php foreach ($q['options'] as $o): ?><li><?= e($o) ?></li><?php endforeach; ?></ol>
    <details class="ep-sample__ans"><summary><?= e(t('examprep.samples_show')) ?></summary><p><strong><?= e(chr(65 + $q['answer']) . '. ' . ($q['options'][$q['answer']] ?? '')) ?></strong></p><?php if ($q['explain'] !== ''): ?><p><?= e($q['explain']) ?></p><?php endif; ?></details></li>
<?php endforeach; ?></ol>
