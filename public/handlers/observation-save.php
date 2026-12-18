<?php
/** IQSkool — POST /handlers/observation-save: record a lesson observation for an appraisal. Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$id = (string) ($_POST['id'] ?? '');
$result = appraisal_observation_add($user, $id, $_POST);
flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t('appraisal.observation_saved') : $result['error']);
redirect($result['ok'] ? '/school/appraisal/review?id=' . rawurlencode($id) : '/school/appraisal/observe?id=' . rawurlencode($id));
