<?php
/** IQSkool — POST /handlers/appraisal-self-save: save or submit the educator's self-review. Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$id = (string) ($_POST['id'] ?? '');
$submit = ($_POST['action'] ?? '') === 'submit';
$result = appraisal_self_save($user, $id, $_POST, $submit);
$a = $result['ok'] ? appraisal_get($id) : null;
flash($result['ok'] ? 'success' : 'error', $result['ok'] ? t(!$submit ? 'appraisal.saved' : ($a && $a['cycle_kind'] === 'self' ? 'appraisal.completed' : 'appraisal.submitted')) : $result['error']);
redirect('/teach/appraisal?id=' . rawurlencode($id));
