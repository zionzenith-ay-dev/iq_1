<?php
/** IQSkool — word lists (/game-manager/words): the child-safe game word list by length with examples, and reviewed per-band lists. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/words', function (array $user): void {
    $w = gmc_words();
    $rows = [];
    foreach ($w['by_len'] as $len => $n) {
        $rows[] = ['len' => $len, 'n' => number_format($n), 'sample' => implode(', ', array_map('strtolower', $w['sample'][$len]))];
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.words_title')) ?></h2><p class="muted"><?= e(t('console.gm.words_lead')) ?></p>
    <p><strong><?= e(t('console.gm.words_total', ['n' => number_format($w['total'])])) ?></strong></p>
    <?php view('partials/table', ['caption' => t('console.gm.words_title'), 'captionHidden' => true, 'rows' => $rows, 'rowHeader' => 'len',
        'columns' => ['len' => [t('console.gm.word_cols.len'), 'num'], 'n' => [t('console.gm.word_cols.n'), 'num'], 'sample' => t('console.gm.word_cols.sample')]]); ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.bands')) ?></h2>
    <?php if ($w['bands'] === []): ?><p class="muted"><?= e(t('console.gm.band_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($w['bands'] as $b => $n): ?><li class="row-card"><span><?= e(t('bands.names.' . $b)) ?></span><span class="chip"><?= e(number_format((int) $n)) ?></span></li><?php endforeach; ?></ul><?php endif; ?></section>
<?php });
