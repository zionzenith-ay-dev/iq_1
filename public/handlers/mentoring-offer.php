<?php
/** IQSkool — POST /handlers/mentoring-offer: an approved mentor creates or edits a mentoring programme. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('tutor');
$input = array_intersect_key($_POST, array_flip(['id', 'title', 'summary', 'audience', 'subject', 'description', 'hourly_rate', 'session_minutes', 'max_mentees', 'status', 'areas']));
$r = mentoring_offer_save($user, $input);
if (!$r['ok']) {
    form_fail('mentoring-offer', $r['errors'], $input, '/tutor/mentoring' . (!empty($input['id']) ? '?edit=' . rawurlencode((string) $input['id']) : '') . '#programme');
}
flash('success', t('mentoring.saved'));
redirect('/tutor/mentoring#programme');
