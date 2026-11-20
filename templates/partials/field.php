<?php
/** Form field. Vars: $name, $label, $type ('text'|'email'|'tel'|'number'|'password'|'date'|'textarea'|'select'), $errors, $old, $required?, $options? ([value=>label]), $autocomplete?, $hint? */
declare(strict_types=1);
$id = 'f-' . $name; $err = $errors[$name] ?? null; $val = (string) ($old[$name] ?? ($value ?? ''));
$ids = trim((!empty($hint) ? $id . '-hint ' : '') . ($err ? $id . '-err' : ''));
$describedBy = ($ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '') . ($err ? ' aria-invalid="true"' : '');
$req = !empty($required) ? ' required' : '';
?>
<div class="field<?= $err ? ' field--error' : '' ?>">
  <label for="<?= e($id) ?>"><?= e($label) ?></label>
  <?php if (($type ?? 'text') === 'textarea'): ?>
    <textarea id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $req . $describedBy ?>><?= e($val) ?></textarea>
  <?php elseif (($type ?? 'text') === 'select'): ?>
    <select id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $req . $describedBy ?>>
      <?php foreach ($options ?? [] as $v => $l): ?><option value="<?= e($v) ?>"<?= (string) $v === $val ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
  <?php else: ?>
    <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($type ?? 'text') ?>" value="<?= e($val) ?>"<?= $req . $describedBy ?><?= !empty($autocomplete) ? ' autocomplete="' . e($autocomplete) . '"' : '' ?>>
  <?php endif; ?>
  <?php if (!empty($hint)): ?><p class="field__hint" id="<?= e($id) ?>-hint"><?= e($hint) ?></p><?php endif; ?>
  <?php if ($err): ?><p class="field__error" id="<?= e($id) ?>-err"><?= e($err) ?></p><?php endif; ?>
</div>
