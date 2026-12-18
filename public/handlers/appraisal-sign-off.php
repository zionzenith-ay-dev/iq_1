<?php
/** IQSkool — POST /handlers/appraisal-sign-off: the educator acknowledges the signed review (final sign-off). Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$id = (string) ($_POST['id'] ?? '');
$result = appraisal_acknowledge($user, $id, (string) ($_POST['comment'] ?? ''));
flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t('appraisal.acknowledged') : $result['error']);
redirect('/teach/appraisal?id=' . rawurlencode($id));
