<?php
/** IQSkool — Olympiad prizes (/sponsor/prizes): the sponsor's prizes by contest with value, status and the winner's public name. Roles: sponsor · Step 3.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/sponsor/prizes', function (array $user): void {
    $sp = sponsor_for_user($user);
    $rows = $sp ? sponsor_prizes($sp['id']) : []; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.sponsor.prizes_title')) ?></h2><p class="muted"><?= e(t('console.sponsor.prizes_lead')) ?></p>
    <?php if ($rows !== []): ?><p><strong><?= e(t('console.sponsor.pool', ['amount' => format_money(array_sum(array_column($rows, 'value_minor')))])) ?></strong></p><?php endif; ?>
    <?php view('partials/table', ['caption' => t('console.sponsor.prizes_title'), 'captionHidden' => true, 'scroll' => true, 'empty' => t($sp ? 'console.sponsor.prizes_none' : 'console.sponsor.none'), 'rowHeader' => 'contest',
        'columns' => ['contest' => t('console.sponsor.prize_cols.contest'), 'place' => t('console.sponsor.prize_cols.place'), 'prize' => t('console.sponsor.prize_cols.prize'), 'value' => [t('console.sponsor.prize_cols.value'), 'num'],
                      'status' => t('console.sponsor.prize_cols.status'), 'winner' => t('console.sponsor.prize_cols.winner')],
        'rows' => array_map(fn ($p) => ['contest' => $p['contest'], 'place' => $p['place_label'], 'prize' => $p['description'], 'value' => format_money((int) $p['value_minor']),
                                       'status' => console_label('console.sponsor.prize_statuses', (string) $p['status']), 'winner' => $p['winner_public_name']], $rows)]); ?></section>
<?php });
