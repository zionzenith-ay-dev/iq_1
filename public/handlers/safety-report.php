<?php
/** IQSkool — POST /handlers/safety-report: file a safety report (anyone signed in, children included). Urgent reports page the safeguarding team. Step 0.10 · SG-11 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$return = (string) ($_POST['return'] ?? '/');
$return = preg_match('#^/[A-Za-z0-9/_\-?=&.%]*$#', $return) && !str_starts_with($return, '//') ? $return : auth_home_path();
if (!rate_limit('safety:' . $user['id'], 10, 3600)) {
    flash('error', t('safety.too_many'));
    redirect($return);
}
$r = sg_report_create($user, (string) ($_POST['category'] ?? ''), (string) ($_POST['target_type'] ?? 'other'),
    isset($_POST['target_id']) ? (string) $_POST['target_id'] : null, (string) ($_POST['details'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t($r['risk'] === 'urgent' ? 'safety.thanks_urgent' : 'safety.thanks') : $r['error']);
redirect($return);
