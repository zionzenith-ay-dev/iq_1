<?php
/** IQSkool — POST /handlers/tutor-unit-complete: a learner finishes a unit of a tutor subject (counts towards royalties). Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('learner');
$profile = current_learner_profile();
if ($profile !== null && learner_has_tier($profile['id'], 'elite') && market_unit_complete($profile, (string) ($_POST['code'] ?? ''), (int) ($_POST['unit'] ?? -1))) {
    flash('success', t('market.unit_done'));
}
redirect('/learn/studymate/tutor-subjects');
