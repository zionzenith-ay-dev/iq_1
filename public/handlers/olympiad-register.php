<?php
/** IQSkool — POST /handlers/olympiad-register: register for a free contest in the learner's age group. Roles: learner · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile !== null) {
    ol_register($profile, (string) ($_POST['contest'] ?? ''));
}
redirect('/learn/olympiad');
