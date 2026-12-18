<?php
/** IQSkool — POST /handlers/etutor-subscribe: ask for a place in a direct eTutoring class (then pay at checkout), or cancel a place still waiting for payment. Roles: parent, learner · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent', 'learner');
$home = $user['active_role'] === 'parent' ? '/parent/etutoring' : '/learn/etutoring';
if (($_POST['action'] ?? '') === 'cancel') {
    $ok = etutor_subscription_cancel($user, (string) ($_POST['id'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'etutor.place_cancelled' : 'etutor.err_place'));
    redirect($home);
}
$learner = (string) ($_POST['learner'] ?? '');
$r = etutor_subscribe($user, (string) ($_POST['offer'] ?? ''), $learner, (int) ($_POST['months'] ?? 1));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect($home);
}
if (billing_can_pay_for($user, $learner)) {
    redirect('/checkout?type=etutoring&booking=' . rawurlencode($r['id']));
}
flash('success', t('etutor.ask_parent_class'));
redirect($home);
