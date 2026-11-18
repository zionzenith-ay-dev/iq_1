<?php
/** IQSkool — POST /handlers/appraisal-manager-save: the appraiser saves ratings and summary, or signs the review. Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$id = (string) ($_POST['id'] ?? '');
$sign = ($_POST['action'] ?? '') === 'sign';
$result = appraisal_manager_save($user, $id, $_POST, $sign);
flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t($sign ? 'appraisal.signed' : 'appraisal.saved') : $result['error']);
redirect('/school/appraisal/review?id=' . rawurlencode($id));
