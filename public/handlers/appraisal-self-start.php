<?php
/** IQSkool — POST /handlers/appraisal-self-start: start (or reopen) a private self-appraisal. Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$id = appraisal_self_start($user['id']);
flash('success', t('appraisal.self_started'));
redirect('/teach/appraisal?id=' . $id);
