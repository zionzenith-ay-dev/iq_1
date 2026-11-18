<?php
/**
 * PIN and/or picture-password inputs. Works without JavaScript (one row of picture choices per step);
 * app.js turns the rows into a single tap grid. Vars: $show ('pin'|'picture'|'both'), $errors, $big (child-facing sizes)
 */
declare(strict_types=1);
$n = (int) config('auth.child.picture_length');
$pics = child_pictures();
$big = !empty($big);
?>
<?php if ($show !== 'picture'): ?>
  <div class="secret-block" data-for-method="pin">
    <div class="field<?= !empty($errors['pin']) ? ' field--error' : '' ?>">
      <label for="f-pin"><?= e(t($big ? 'child.pin_label' : 'child.pin')) ?></label>
      <input id="f-pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" autocomplete="off" maxlength="<?= e(config('auth.child.pin_max')) ?>"
             class="<?= $big ? 'pin-input' : '' ?>"<?= !empty($errors['pin']) ? ' aria-invalid="true" aria-describedby="f-pin-err"' : '' ?>>
      <?php if (!empty($errors['pin'])): ?><p class="field__error" id="f-pin-err"><?= e($errors['pin']) ?></p><?php endif; ?>
    </div>
  </div>
<?php endif; ?>
<?php if ($show !== 'pin'): ?>
  <div class="secret-block picture-pad<?= $big ? ' picture-pad--big' : '' ?>" data-for-method="picture" data-picture-pad data-length="<?= e($n) ?>" data-clear-label="<?= e(t('child.clear')) ?>">
    <?php for ($i = 1; $i <= $n; $i++): ?>
      <fieldset class="picture-step">
        <legend><?= e(t('child.picture_step', ['i' => $i])) ?></legend>
        <div class="picture-grid">
          <?php foreach ($pics as $code => [$emoji, $label]): ?>
            <label class="picture-tile"><input type="radio" name="pic<?= $i ?>" value="<?= e($code) ?>"><span aria-hidden="true"><?= $emoji ?></span><span class="visually-hidden"><?= e($label) ?></span></label>
          <?php endforeach; ?>
        </div>
      </fieldset>
    <?php endfor; ?>
    <?php if (!empty($errors['pic1'])): ?><p class="field__error"><?= e($errors['pic1']) ?></p><?php endif; ?>
  </div>
<?php endif; ?>
