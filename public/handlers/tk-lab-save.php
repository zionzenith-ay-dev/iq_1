<?php
/** IQSkool — POST /handlers/tk-lab-save: save a code-lab project (action=save) or add it to the portfolio (action=share). Roles: learner · Step 1.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$profile = current_learner_profile();
if ($profile === null || !learner_has_tier((string) $profile['id'], 'pro')) {
    redirect('/learn/techkids/lab');
}
$id = ($_POST['id'] ?? '') !== '' ? (string) $_POST['id'] : null;
if (($_POST['action'] ?? '') === 'share' && $id !== null) {
    if (tk_lab_share($profile, $id)) {
        flash('success', t('techkids.lab_shared'));
    }
    redirect('/learn/techkids/lab?id=' . rawurlencode($id));
}
$r = tk_lab_save($profile, (string) ($_POST['title'] ?? ''), (string) ($_POST['html'] ?? ''), $id);
if (!$r['ok']) {
    form_fail('tk-lab', ['html' => t('techkids.lab_errors.' . $r['error'])], $_POST, $id ? '/learn/techkids/lab?id=' . rawurlencode($id) : '/learn/techkids/lab?new=1');
}
flash('success', t('techkids.lab_saved'));
redirect('/learn/techkids/lab?id=' . rawurlencode($r['id']));
