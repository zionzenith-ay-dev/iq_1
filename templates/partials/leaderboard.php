<?php
/** Public leaderboard table: rank, first name, score, award. Vars: $rows (ol_leaderboard), $caption. Step 3.1 */
declare(strict_types=1); ?>
<div class="table-wrap"><table class="table"><caption><?= e($caption) ?></caption>
  <thead><tr><th scope="col"><?= e(t('olympiad.lb_rank')) ?></th><th scope="col"><?= e(t('olympiad.lb_name')) ?></th><th scope="col"><?= e(t('olympiad.lb_score')) ?></th><th scope="col"><?= e(t('olympiad.lb_award')) ?></th></tr></thead>
  <tbody><?php foreach ($rows as $r): ?><tr><td><?= e((string) $r['rank']) ?></td><th scope="row"><?= e($r['name']) ?></th><td><?= e(rtrim(rtrim(number_format($r['score'], 1), '0'), '.')) ?></td><td><?= $r['award'] ? e(t('olympiad.award_' . $r['award'])) : '—' ?></td></tr><?php endforeach; ?></tbody>
</table></div>
