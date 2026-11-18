<?php
/** IQSkool — POST /handlers/appraisal-goal-add: add a development goal (optionally linked to a course). Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$id = (string) ($_POST['id'] ?? '');
$result = appraisal_goal_add($user, $id, $_POST);
flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t('appraisal.goal_added') : $result['error']);
$a = appraisal_get($id);
redirect($a && appraisal_access($user, $a) === 'appraiser' ? '/school/appraisal/review?id=' . rawurlencode($id) : '/teach/appraisal?id=' . rawurlencode($id));
