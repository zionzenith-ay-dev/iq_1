<?php
/** IQSkool — POST /handlers/mentoring-offer-admin: an admin sets a programme's card summary, display order and status. Roles: admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('admin');
$r = mentoring_admin_offer_update($user, (string) ($_POST['id'] ?? ''), array_intersect_key($_POST, array_flip(['summary', 'sort_order', 'status'])));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('mentoring.offer_saved') : $r['error']);
redirect('/admin/mentors#programmes');
