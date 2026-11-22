<?php
/** IQSkool — POST /handlers/educator-profile-save: save the educator profile. Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$r = connect_profile_save($user, $_POST);
if (!$r['ok']) {
    form_fail('educator-profile', $r['errors'], $_POST, '/teach/profile');
}
flash('success', t('teach.pf_saved'));
redirect('/teach/profile');
