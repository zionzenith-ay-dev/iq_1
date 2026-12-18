<?php
/** IQSkool — POST /handlers/appraisal-evidence-add: add evidence to an appraisal (educator or appraiser). Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$id = (string) ($_POST['id'] ?? '');
$result = appraisal_evidence_add($user, $id, $_POST);
flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t('appraisal.evidence_added') : $result['error']);
$a = appraisal_get($id);
redirect($a && appraisal_access($user, $a) === 'appraiser' ? '/school/appraisal/review?id=' . rawurlencode($id) : '/teach/appraisal?id=' . rawurlencode($id));
