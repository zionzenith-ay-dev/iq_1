<?php
/** IQSkool — POST /handlers/appraisal-cycle-create: a school or club admin opens an appraisal cycle for every teacher. Step 3.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$result = appraisal_cycle_create($user['id'], $_POST);
if (!$result['ok']) {
    form_fail('cycle', $result['errors'], $_POST, '/school/appraisal/cycles');
}
flash('success', t('appraisal.cycle_created', ['n' => $result['count']]));
redirect('/school/appraisal/cycles?id=' . $result['cycle_id']);
