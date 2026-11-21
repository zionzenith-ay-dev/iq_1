<?php
/**
 * Stepper for multi-step flows (sign-up, checkout, placement). Vars: $steps (list of labels), $current (0-based index
 * of the step in progress), $label? (nav label). Done steps show a tick, the current step has aria-current="step",
 * and screen readers hear "Step 2 of 4". Step 0.5
 */
declare(strict_types=1);
$steps = array_values($steps ?? []);
$current = max(0, min(count($steps) - 1, (int) ($current ?? 0)));
?>
<nav class="stepper" aria-label="<?= e($label ?? t('common.stepper.label')) ?>">
  <ol>
    <?php foreach ($steps as $i => $s): $state = $i < $current ? 'done' : ($i === $current ? 'current' : 'todo'); ?>
      <li class="stepper__step stepper__step--<?= $state ?>"<?= $state === 'current' ? ' aria-current="step"' : '' ?>>
        <span class="stepper__num" aria-hidden="true"><?= $state === 'done' ? icon('check') : e($i + 1) ?></span>
        <span class="stepper__label"><span class="visually-hidden"><?= e(t('common.stepper.step', ['n' => $i + 1, 'total' => count($steps)])) ?><?= $state === 'done' ? ', ' . e(t('common.stepper.done')) : '' ?>: </span><?= e($s) ?></span>
      </li>
    <?php endforeach; ?>
  </ol>
</nav>
