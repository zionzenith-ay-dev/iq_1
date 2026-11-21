<?php
/**
 * An interactive lab, drawn on the server (SVG) with plain form controls so it works without JavaScript, by keyboard
 * and with a screen reader. Vars: $lab (cnt_lab() row with config), $return (page to come back to). Answers are
 * checked by /handlers/lab-check. Step 1.1 / 1.2
 */
declare(strict_types=1);
$c = $lab['config'];
$id = 'lab-' . preg_replace('/[^a-z0-9-]/', '', (string) $lab['slug']);
?>
<div class="lab lab--<?= e($lab['engine']) ?>">
  <p class="lab__instructions"><?= e((string) $lab['instructions']) ?></p>
  <p class="lab__question" id="<?= e($id) ?>-q"><strong><?= e(cnt_lab_question($lab)) ?></strong></p>
  <form class="form" method="post" action="/handlers/lab-check"><?= csrf_field() ?>
    <input type="hidden" name="lab" value="<?= e($lab['slug']) ?>"><input type="hidden" name="return" value="<?= e((string) ($return ?? '/learn/studymate/labs')) ?>">
    <?php if ($lab['engine'] === 'fraction_bars'): ?>
      <fieldset class="lab__bar" aria-describedby="<?= e($id) ?>-q"><legend class="visually-hidden"><?= e(t('labs.shade')) ?></legend>
        <?php for ($i = 0; $i < $c['parts']; $i++): ?><label class="lab__cell"><input type="checkbox" name="cells[]" value="<?= $i ?>"><span class="visually-hidden"><?= e(t('labs.part', ['n' => $i + 1, 'of' => $c['parts']])) ?></span></label><?php endfor; ?>
      </fieldset>
    <?php elseif ($lab['engine'] === 'number_line'): ?>
      <fieldset class="lab__line" aria-describedby="<?= e($id) ?>-q"><legend class="visually-hidden"><?= e(t('labs.choose_point')) ?></legend>
        <?php for ($n = $c['min']; $n <= $c['max']; $n++): ?><label class="lab__tick"><input type="radio" name="answer" value="<?= $n ?>"><span><?= $n ?></span></label><?php endfor; ?>
      </fieldset>
    <?php else: ?>
      <?php if ($lab['engine'] === 'graph_plot'): $r = max(2, (int) $c['range']); $sc = 100 / $r; $y = fn ($x) => 100 - ($c['m'] * $x + $c['c']) * $sc; ?>
        <svg class="lab__svg" viewBox="-100 -100 200 200" role="img" aria-label="<?= e(t('labs.graph_alt', ['m' => $c['m'], 'c' => $c['c']])) ?>">
          <line x1="-100" y1="0" x2="100" y2="0" class="lab__axis"/><line x1="0" y1="-100" x2="0" y2="100" class="lab__axis"/>
          <line x1="-100" y1="<?= e(-($c['m'] * -$r + $c['c']) * $sc) ?>" x2="100" y2="<?= e(-($c['m'] * $r + $c['c']) * $sc) ?>" class="lab__plot"/>
        </svg>
      <?php elseif ($lab['engine'] === 'balance'): ?>
        <svg class="lab__svg" viewBox="0 0 200 110" role="img" aria-label="<?= e(t('labs.balance_alt', ['left' => $c['left']])) ?>">
          <polygon points="90,100 110,100 100,60" class="lab__axis"/><line x1="20" y1="60" x2="180" y2="60" class="lab__plot"/>
          <rect x="25" y="35" width="40" height="25" class="lab__weight"/><text x="45" y="52" text-anchor="middle" class="lab__label"><?= e($c['left']) ?></text>
          <rect x="135" y="35" width="40" height="25" class="lab__unknown"/><text x="155" y="52" text-anchor="middle" class="lab__label">?</text>
        </svg>
      <?php elseif ($lab['engine'] === 'circuit'): ?>
        <svg class="lab__svg" viewBox="0 0 200 120" role="img" aria-label="<?= e(t($c['series'] ? 'labs.series_alt' : 'labs.parallel_alt', ['cells' => $c['cells'], 'bulbs' => $c['bulbs']])) ?>">
          <rect x="20" y="20" width="160" height="80" class="lab__wire"/>
          <?php for ($i = 0; $i < $c['cells']; $i++): ?><line x1="<?= 30 + $i * 14 ?>" y1="92" x2="<?= 30 + $i * 14 ?>" y2="108" class="lab__plot"/><?php endfor; ?>
          <?php for ($i = 0; $i < $c['bulbs']; $i++): ?><circle cx="<?= 60 + $i * 40 ?>" cy="20" r="9" class="lab__bulb"/><?php endfor; ?>
        </svg>
      <?php endif; ?>
      <div class="field"><label for="<?= e($id) ?>-a"><?= e(t('labs.your_answer')) ?></label><input id="<?= e($id) ?>-a" name="answer" inputmode="decimal" required aria-describedby="<?= e($id) ?>-q"></div>
    <?php endif; ?>
    <button class="btn btn--primary" type="submit"><?= e(t('labs.check')) ?></button>
  </form>
</div>
