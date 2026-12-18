<?php
/** IQSkool — POST /handlers/booking-create: a parent books a matched tutor (3 or 6 months), then pays at checkout. Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$result = market_booking_create($user, $_POST);
if (!$result['ok']) {
    flash('error', $result['error']);
    redirect('/parent/tutors');
}
redirect('/checkout?type=tutoring&booking=' . rawurlencode($result['booking']));
