<?php
/** IQSkool — POST /handlers/library-grant: a school gives a Resource Hub item to every learner in one of its classes. Roles: school (admins) · Step 2.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('school');
$slug = (string) ($_POST['slug'] ?? '');
[$org, $class] = array_pad(explode('|', (string) ($_POST['class'] ?? ''), 2), 2, '');   // "<org id>|<class id>"
$r = rh_library_grant($user, $org, $slug, $class);
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('school.lg_done', ['n' => $r['granted'], 'skipped' => $r['skipped']]) : $r['error']);
redirect('/resource-hub/item?slug=' . rawurlencode($slug));
