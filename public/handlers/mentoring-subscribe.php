<?php
/** IQSkool — POST /handlers/mentoring-subscribe: a parent asks for mentoring (hours per month × months) and goes to checkout, or cancels a request still waiting for payment. Roles: parent · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
if (($_POST['action'] ?? '') === 'cancel') {
    $ok = mentoring_subscription_cancel($user, (string) ($_POST['id'] ?? ''));
    flash($ok ? 'success' : 'error', t($ok ? 'mentoring.cancelled' : 'mentoring.err_not_found'));
    redirect('/parent/etutoring#specialists');
}
$r = mentoring_subscribe($user, (string) ($_POST['offer'] ?? ''), (string) ($_POST['learner'] ?? ''), (int) ($_POST['hours'] ?? 0), (int) ($_POST['months'] ?? 0), (string) ($_POST['note'] ?? ''));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect('/parent/etutoring#specialists');
}
redirect('/checkout?type=mentoring&booking=' . rawurlencode($r['id']));
