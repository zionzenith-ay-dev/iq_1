<?php
/**
 * Choice field: a group of radio buttons or checkboxes in a fieldset with a legend, or a single checkbox (consent,
 * "remember me"). Text inputs, selects and textareas use partials/field.php. Vars: $name, $label (the legend, or the
 * checkbox text), $type ('radio'|'checkboxes'|'checkbox'), $options? ([value => label]), $errors, $old, $required?,
 * $hint?, $inline? (options side by side). Error and hint are tied to the group with aria-describedby. Step 0.5
 */
declare(strict_types=1);
$type = in_array($type ?? 'radio', ['radio', 'checkboxes', 'checkbox'], true) ? ($type ?? 'radio') : 'radio';
$id = 'f-' . $name; $err = $errors[$name] ?? null;
$ids = trim((!empty($hint) ? $id . '-hint ' : '') . ($err ? $id . '-err' : ''));
$describedBy = ($ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '') . ($err ? ' aria-invalid="true"' : '');
$selected = array_map('strval', (array) ($old[$name] ?? []));
if ($type === 'checkbox'): ?>
<div class="field field--check<?= $err ? ' field--error' : '' ?>">
  <label class="check" for="<?= e($id) ?>"><input id="<?= e($id) ?>" type="checkbox" name="<?= e($name) ?>" value="1"<?= !empty($old[$name]) ? ' checked' : '' ?><?= !empty($required) ? ' required' : '' ?><?= $describedBy ?>><span><?= e($label) ?></span></label>
  <?php if (!empty($hint)): ?><p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p><?php endif; ?>
  <?php if ($err): ?><p class="field__error" id="<?= e($id) ?>-err"><?= e($err) ?></p><?php endif; ?>
</div>
<?php else: $input = $type === 'radio' ? 'radio' : 'checkbox'; $field = $type === 'radio' ? $name : $name . '[]'; ?>
<fieldset class="field field--choices<?= !empty($inline) ? ' field--inline' : '' ?><?= $err ? ' field--error' : '' ?>"<?= $describedBy ?>>
  <legend><?= e($label) ?><?php if (!empty($required)): ?><span class="visually-hidden"> (<?= e(t('common.validation.required')) ?>)</span><?php endif; ?></legend>
  <?php if (!empty($hint)): ?><p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p><?php endif; ?>
  <?php $i = 0; foreach ($options ?? [] as $v => $l): $i++; ?>
    <label class="check" for="<?= e("$id-$i") ?>"><input id="<?= e("$id-$i") ?>" type="<?= $input ?>" name="<?= e($field) ?>" value="<?= e($v) ?>"<?= in_array((string) $v, $selected, true) ? ' checked' : '' ?><?= !empty($required) && $input === 'radio' ? ' required' : '' ?>><span><?= e($l) ?></span></label>
  <?php endforeach; ?>
  <?php if ($err): ?><p class="field__error" id="<?= e($id) ?>-err"><?= e($err) ?></p><?php endif; ?>
</fieldset>
<?php endif;
