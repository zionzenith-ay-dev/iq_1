<?php
/** IQSkool — funded seats (/sponsor/seats): Pro seats the sponsor pays for in each school or club, with how many are in use. Roles: sponsor · Step 3.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/sponsor/seats', function (array $user): void {
    $sp = sponsor_for_user($user);
    $rows = $sp ? sponsor_seats($sp['id']) : []; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.sponsor.seats_title')) ?></h2><p class="muted"><?= e(t('console.sponsor.seats_lead')) ?></p>
    <?php view('partials/table', ['caption' => t('console.sponsor.seats_title'), 'captionHidden' => true, 'scroll' => true, 'empty' => t($sp ? 'console.sponsor.seats_none' : 'console.sponsor.none'), 'rowHeader' => 'org',
        'columns' => ['org' => t('console.sponsor.seat_cols.org'), 'type' => t('console.sponsor.seat_cols.type'), 'plan' => t('console.sponsor.seat_cols.plan'), 'seats' => [t('console.sponsor.seat_cols.seats'), 'num'],
                      'used' => [t('console.sponsor.seat_cols.used'), 'num'], 'dates' => t('console.sponsor.seat_cols.dates'), 'note' => t('console.sponsor.seat_cols.note')],
        'rows' => array_map(fn ($x) => ['org' => $x['org_name'], 'type' => console_label('console.sponsor.org_types', (string) $x['org_kind']), 'plan' => console_label('console.none', str_replace('plan.', '', (string) $x['plan_code'])),
                                       'seats' => (int) $x['seats'], 'used' => (int) $x['seats_used'], 'dates' => t('console.gm.season_dates', ['from' => format_date((string) $x['starts_on']), 'to' => format_date((string) $x['ends_on'])]), 'note' => $x['note']], $rows)]); ?></section>
<?php });
