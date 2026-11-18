<?php
/** IQSkool — POST /handlers/tutor-listing-save: save the tutoring listing; going live needs marketplace eligibility. Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$result = market_listing_save($user, $_POST);
if (!$result['ok']) {
    form_fail('listing', $result['errors'], $_POST, '/tutor/listing');
}
flash('success', t('market.saved'));
redirect('/tutor/listing');
