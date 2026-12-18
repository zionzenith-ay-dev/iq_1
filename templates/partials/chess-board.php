<?php
/**
 * IQSkool — chess board (no JavaScript needed). Variables:
 *   $state    position from chess_parse()          $color   'w'|'b' — the learner's side (board shown from it)
 *   $select   URL prefix to choose a piece ("…&from=")   $from  selected square name or ''
 *   $action   handler URL for the move               $hidden ['name' => value] fields posted with the move
 *   $active   bool — the learner may move now        $last   last move ("e2e4") or null
 * Own pieces with legal moves are links that select them; the selected piece's legal targets are submit buttons.
 * Every square has a spoken label ("e4, black pawn"); a typed-move field follows for keyboard and screen-reader users.
 */
$glyph = ['K' => '♔', 'Q' => '♕', 'R' => '♖', 'B' => '♗', 'N' => '♘', 'P' => '♙', 'k' => '♚', 'q' => '♛', 'r' => '♜', 'b' => '♝', 'n' => '♞', 'p' => '♟'];
$legal = $active ? chess_legal($state) : [];
$movable = [];
foreach ($legal as $m) {
    $movable[$m[0]][] = $m[1];
}
$fromIdx = $from !== '' ? chess_sq($from) : -1;
$targets = $fromIdx >= 0 ? array_unique($movable[$fromIdx] ?? []) : [];
$lastSq = $last ? [chess_sq(substr($last, 0, 2)), chess_sq(substr($last, 2, 2))] : [];
$order = $color === 'w' ? range(0, 63) : range(63, 0, -1);
$label = fn (int $i): string => chess_name($i) . ', ' . ($state['b'][$i] === '.' ? t('mindgames.empty') : t('mindgames.piece_' . $state['b'][$i]));
?>
<form class="chess-wrap" method="post" action="<?= e($action) ?>"><?= csrf_field() ?>
  <?php foreach ($hidden as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
  <?php if ($fromIdx >= 0): ?><input type="hidden" name="from" value="<?= e($from) ?>"><?php endif; ?>
  <div class="chess" role="group" aria-label="<?= e(t('mindgames.board')) ?>">
    <?php foreach ($order as $i): $p = $state['b'][$i]; $dark = (intdiv($i, 8) + $i % 8) % 2 === 1;
        $cls = 'chess__sq ' . ($dark ? 'is-dark' : 'is-light') . (in_array($i, $lastSq, true) ? ' is-last' : '') . ($i === $fromIdx ? ' is-selected' : '');
        $coord = chess_name($i); ?>
      <?php if (in_array($i, $targets, true)): ?>
        <button class="<?= e($cls) ?> is-target" type="submit" name="to" value="<?= e($coord) ?>" aria-label="<?= e(t('mindgames.go_square', ['square' => $label($i)])) ?>"><?= $p === '.' ? '<span class="chess__dot" aria-hidden="true"></span>' : e($glyph[$p]) ?></button>
      <?php elseif (isset($movable[$i]) && $i !== $fromIdx): ?>
        <a class="<?= e($cls) ?> is-movable" href="<?= e($select . $coord) ?>" aria-label="<?= e(t('mindgames.select_square', ['piece' => t('mindgames.piece_' . $p), 'square' => $coord])) ?>"><?= e($glyph[$p]) ?></a>
      <?php else: ?>
        <span class="<?= e($cls) ?>" role="img" aria-label="<?= e($label($i)) ?>"><?= $p === '.' ? '' : e($glyph[$p]) ?></span>
      <?php endif; ?>
    <?php endforeach; ?>
  </div>
  <p class="chess__files" aria-hidden="true"><?php foreach ($color === 'w' ? range('a', 'h') : range('h', 'a') as $f): ?><span><?= e($f) ?></span><?php endforeach; ?></p>
  <?php if ($active): ?>
    <p class="muted"><?= e($fromIdx >= 0 ? t('mindgames.pick_target', ['square' => $from]) : t('mindgames.pick_piece')) ?>
      <?php if ($fromIdx >= 0): ?><a href="<?= e(substr($select, 0, (int) strrpos($select, '&'))) ?>"><?= e(t('mindgames.cancel')) ?></a><?php endif; ?></p>
    <div class="form form--inline"><div class="field"><label class="field__label" for="chess-move"><?= e(t('mindgames.type_move')) ?></label>
      <input class="field__input" id="chess-move" name="move" inputmode="text" autocomplete="off" pattern="[a-hA-H][1-8][a-hA-H][1-8][qrbnQRBN]?" aria-describedby="chess-move-hint">
      <p class="field__hint" id="chess-move-hint"><?= e(t('mindgames.type_move_hint')) ?></p></div>
      <div class="form-actions"><button class="btn btn--secondary btn--sm" type="submit"><?= e(t('mindgames.move')) ?></button></div></div>
  <?php endif; ?>
</form>
