<?php
/** IQSkool — POST /handlers/school-quote-request: issue an invoice for school seats (bank transfer). Roles: school (admins) · Step 2.5 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$org = school_for_admin($user, (string) ($_POST['org'] ?? ''));
if ($org === null) {
    flash('error', t('school.no_org'));
    redirect('/school');
}
$seats = trim((string) ($_POST['seats'] ?? ''));
$r = ctype_digit($seats) ? billing_school_invoice($user, $org, (int) $seats, (string) ($_POST['po'] ?? '')) : ['ok' => false, 'error' => t('school.bl_err_seats', ['min' => config('payments.school_min_seats')])];
if (!$r['ok']) {
    form_fail('school-quote', [($r['field'] ?? 'seats') => $r['error']], $_POST, '/school/billing?org=' . $org['id']);
}
flash('success', t('school.bl_sent'));
redirect('/school/billing?org=' . $org['id'] . '&invoice=' . $r['invoice']['id']);
