<?php
/**
 * Data table. Vars: $caption (always present; hide it visually with $captionHidden), $columns ([key => label] or
 * [key => [label, 'num']] for right-aligned numbers), $rows (list of arrays keyed like $columns; values are escaped,
 * or pass ['html' => …] for trusted markup built with e()), $empty? (text when there are no rows), $rowHeader? (key of
 * the column that names each row, rendered as <th scope="row">), $scroll? (wrap for wide tables: keyboard-scrollable
 * region). Step 0.5
 */
declare(strict_types=1);
$cols = [];
foreach ($columns as $key => $c) {
    $cols[$key] = is_array($c) ? ['label' => $c[0], 'num' => ($c[1] ?? '') === 'num'] : ['label' => $c, 'num' => false];
}
$cell = static fn (mixed $v): string => is_array($v) && isset($v['html']) ? (string) $v['html'] : e((string) ($v ?? '—'));
if (($rows ?? []) === [] && isset($empty)) {
    view('partials/empty-state', ['text' => $empty]);
    return;
}
if (!empty($scroll)): ?><div class="table-scroll" role="region" aria-label="<?= e($caption) ?>" tabindex="0"><?php endif; ?>
<table class="table">
  <caption<?= !empty($captionHidden) ? ' class="visually-hidden"' : '' ?>><?= e($caption) ?></caption>
  <thead><tr><?php foreach ($cols as $c): ?><th scope="col"<?= $c['num'] ? ' class="num"' : '' ?>><?= e($c['label']) ?></th><?php endforeach; ?></tr></thead>
  <tbody>
    <?php foreach ($rows ?? [] as $row): ?><tr>
      <?php foreach ($cols as $key => $c): $tag = ($rowHeader ?? null) === $key ? 'th' : 'td'; ?>
        <<?= $tag ?><?= $tag === 'th' ? ' scope="row"' : '' ?><?= $c['num'] ? ' class="num"' : '' ?>><?= $cell($row[$key] ?? null) ?></<?= $tag ?>>
      <?php endforeach; ?>
    </tr><?php endforeach; ?>
  </tbody>
</table>
<?php if (!empty($scroll)): ?></div><?php endif;
