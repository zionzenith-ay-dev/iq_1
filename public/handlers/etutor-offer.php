<?php
/** IQSkool — POST /handlers/etutor-offer: create or update a direct eTutoring class; action save, open or close. Roles: teacher, tutor · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher', 'tutor');
$r = etutor_offer_save($user, $_POST);
$back = '/teach/etutor' . (isset($_POST['id']) && $_POST['id'] !== '' ? '?edit=' . rawurlencode((string) $_POST['id']) : '') . '#et-class-form';
if (!$r['ok']) {
    form_fail('etutor_offer', $r['errors'], $_POST, $back);
}
flash('success', t('etutor.class_saved_' . (in_array($_POST['action'] ?? '', ['open', 'close'], true) ? $_POST['action'] : 'save')));
redirect('/teach/etutor#et-classes');
