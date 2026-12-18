<?php
/** IQSkool — GET /handlers/sponsor-impact: the sponsor's impact report as CSV (totals per school or club; counts under 5 hidden). Roles: sponsor · Step 3.x (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$user = require_role('sponsor');
$sp = sponsor_for_user($user);
if ($sp === null) {
    redirect('/sponsor');
}
$im = sponsor_impact($sp['id']);
$names = array_column(sponsor_seats($sp['id']), 'org_name', 'org_id');
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . t('console.sponsor.csv_name') . '-' . gmdate('Y-m-d') . '.csv"');
$out = fopen('php://output', 'w');
fputcsv($out, array_values(t_list('console.sponsor.impact_cols')), ',', '"', '\\');
foreach ($im['by_org'] as $oid => $r) {
    fputcsv($out, [$names[$oid] ?? '', sponsor_count($r['learners']), sponsor_count($r['lessons']), sponsor_count($r['mastered']), sponsor_count($r['entries'])], ',', '"', '\\');
}
fclose($out);
