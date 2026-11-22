<?php
/** IQSkool — POST /handlers/resource-contribute: share a resource for EdNet review. Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$r = ws_contribute($user, $_POST);
if (!$r['ok']) {
    form_fail('resource-contribute', $r['errors'], $_POST, '/teach/resource?contribute=1');
}
flash('success', t('teach.rc_done'));
redirect('/teach/resource?key=res:' . $r['id']);
