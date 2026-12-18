<?php
/** IQSkool — contests (/game-manager/contests): every Olympiad contest with type, subject, status, entries, judges and open flags. Roles: game-manager · Step 2.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/game-manager/contests', function (array $user): void { ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.gm.contests_title')) ?></h2><p class="muted"><?= e(t('console.gm.contests_lead')) ?></p>
    <?php view('partials/table', ['caption' => t('console.gm.contests_title'), 'captionHidden' => true, 'scroll' => true, 'rowHeader' => 'name',
        'columns' => ['name' => t('console.gm.contest_cols.name'), 'kind' => t('console.gm.contest_cols.kind'), 'subject' => t('console.gm.contest_cols.subject'), 'starts' => t('console.gm.contest_cols.starts'),
                      'status' => t('console.gm.contest_cols.status'), 'registered' => [t('console.gm.contest_cols.registered'), 'num'], 'judges' => [t('console.gm.contest_cols.judges'), 'num'], 'flags' => [t('console.gm.contest_cols.flags'), 'num']],
        'rows' => array_map(fn ($c) => ['name' => $c['name'], 'kind' => console_label('console.none', (string) $c['kind']), 'subject' => console_label('console.none', (string) $c['subject']), 'starts' => format_date((string) $c['starts_at']),
                                       'status' => console_label('console.none', (string) $c['status']), 'registered' => (int) $c['registered'], 'judges' => (int) $c['judges'], 'flags' => (int) $c['flags']], gmc_contests())]); ?></section>
<?php });
