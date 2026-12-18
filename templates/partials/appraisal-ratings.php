<?php
/**
 * Ratings grid for an appraisal framework: 1–4 radio buttons per indicator and a note per domain.
 * Vars: $framework, $values (code => 1–4), $notes (domain => text), $readonly (bool), $show (extra columns: label => [code => value])
 */
declare(strict_types=1);
$levels = $framework['standards']['levels'];
$show ??= [];
?>
<p class="field__hint"><?= e(t('appraisal.levels_help')) ?></p>
<?php foreach ($framework['standards']['domains'] as $d): ?>
  <fieldset class="rating-domain">
    <legend><span class="chip"><?= e($d['code']) ?></span> <?= e($d['title']) ?></legend>
    <?php foreach ($d['indicators'] as $i): $v = (int) ($values[$i['code']] ?? 0); ?>
      <div class="rating-row">
        <p class="rating-row__text"><strong><?= e($i['code']) ?></strong> <?= e($i['text']) ?></p>
        <?php foreach ($show as $label => $vals): ?>
          <span class="rating-row__other" title="<?= e($label) ?>"><small class="muted"><?= e($label) ?></small> <?= e(isset($vals[$i['code']]) ? $vals[$i['code']] : '—') ?></span>
        <?php endforeach; ?>
        <?php if (!empty($readonly)): ?>
          <span class="rating-row__value"><?= $v ? e($v . ' · ' . $levels[$v - 1]['label']) : '—' ?></span>
        <?php else: ?>
          <div class="rating-scale" role="radiogroup" aria-label="<?= e($i['code']) ?>">
            <?php foreach ($levels as $l): ?>
              <label class="rating-scale__opt" title="<?= e($l['label'] . ': ' . $l['descriptor']) ?>"><input type="radio" name="r[<?= e($i['code']) ?>]" value="<?= e($l['value']) ?>"<?= $v === (int) $l['value'] ? ' checked' : '' ?>><span><?= e($l['value']) ?></span><span class="visually-hidden"><?= e($l['label']) ?></span></label>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
    <?php if (!empty($readonly)): ?>
      <?php if (!empty($notes[$d['code']])): ?><p class="rating-note"><?= nl2br(e($notes[$d['code']])) ?></p><?php endif; ?>
    <?php else: ?>
      <label class="visually-hidden" for="note-<?= e($d['code']) ?>"><?= e(t('appraisal.domain_note')) ?></label>
      <textarea id="note-<?= e($d['code']) ?>" name="note[<?= e($d['code']) ?>]" class="rating-note-input" placeholder="<?= e(t('appraisal.domain_note')) ?>"><?= e($notes[$d['code']] ?? '') ?></textarea>
    <?php endif; ?>
  </fieldset>
<?php endforeach; ?>
