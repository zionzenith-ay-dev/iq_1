<?php
/** IQSkool — POST /handlers/appeal-submit: a parent appeals their child's published Olympiad result. Roles: parent · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$child = (string) ($_POST['child'] ?? '');
$position = trim((string) ($_POST['position'] ?? ''));
$r = ol_appeal_submit($user, $child, (string) ($_POST['contest'] ?? ''), ctype_digit($position) ? (int) $position : null, (string) ($_POST['reason'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('olympiad.ap_sent') : $r['error']);
redirect('/parent/child?id=' . rawurlencode($child) . '#pc-mg');
