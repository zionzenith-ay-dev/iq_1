<?php
/** IQSkool — POST /handlers/etutor-join: join an educator through their eTutor link for a child (or yourself), then go to the plan or class checkout. Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$code = etutor_code_normalise((string) ($_POST['code'] ?? ''));
if (!rate_limit('etutor-join:' . $user['id'], 30, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect('/etutor/join?code=' . rawurlencode($code));
}
$r = etutor_join($user, $code, (string) ($_POST['learner'] ?? ''), (int) ($_POST['months'] ?? 1));
if (!$r['ok']) {
    flash('error', $r['error']);
    redirect('/etutor/join?code=' . rawurlencode($code));
}
if (!empty($r['message'])) {
    flash('success', $r['message']);
}
redirect($r['redirect']);
