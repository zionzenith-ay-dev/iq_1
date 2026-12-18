<?php
/**
 * IQSkool — POST /handlers/class-login: step=code remembers a valid class code; step=pictures checks the learner's
 * picture password (lockout after 5 tries) and starts a learner session. Public · Step 0.7
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$ip = bin2hex(client_ip_hash());
if (($_POST['step'] ?? '') === 'code') {
    $class = rate_limit('class-code:' . $ip, 30, 900) ? class_by_code((string) ($_POST['code'] ?? '')) : null;
    if ($class === null) {
        form_fail('class-login', ['code' => t('classroom.bad_code')], ['code' => (string) ($_POST['code'] ?? '')], '/class-login');
    }
    $_SESSION['class_login'] = $class['code'];
    redirect('/class-login');
}
$class = isset($_SESSION['class_login']) ? class_by_code((string) $_SESSION['class_login']) : null;
$learner = (string) ($_POST['learner'] ?? '');
if ($class === null) {
    redirect('/class-login');
}
$r = rate_limit('class-login:' . $ip, 60, 900) ? class_attempt_login($class, $learner, $_POST) : ['ok' => false, 'error' => 'locked'];
if (!$r['ok']) {
    form_fail('class-login', ['secret' => t($r['error'] === 'locked' ? 'classroom.is_locked' : 'classroom.wrong')], [], '/class-login?learner=' . rawurlencode($learner));
}
child_login_session($r['profile']);
redirect('/learn');
