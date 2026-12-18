<?php
/** IQSkool — POST /handlers/etutor-pricing: admins change the eTutoring add-on prices and the educator shares by tier (new places only; paid places keep their terms). Roles: admin · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('admin');
$r = etutor_pricing_save($user, (array) ($_POST['price'] ?? []), (array) ($_POST['rate'] ?? []));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('etutor.pricing_saved') : $r['error']);
redirect('/admin/etutor-pricing');
