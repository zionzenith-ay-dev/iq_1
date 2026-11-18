<?php
/**
 * IQSkool — POST /handlers/child-login: check a child's PIN or pictures on a trusted device, then start a child
 * session on the learner dashboard. Rate-limited per device; 5 wrong tries lock the profile and email the guardians.
 * Step 0.7b · docs/auth-guide.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$device = device_current();
$child = (string) ($_POST['child'] ?? '');
$back = '/child-login?child=' . rawurlencode($child);
if ($device === null) {
    redirect('/child-login');
}
if (!rate_limit('child-login:' . $device['id'], 30 * (int) config('auth.rate_limit_scale', 1), 900)) {
    form_fail('child-login', ['secret' => t('child.locked')], [], $back);
}
$result = child_attempt_login($device, $child, $_POST);
if (!$result['ok']) {
    if ($result['error'] === 'device') {
        redirect('/child-login');
    }
    form_fail('child-login', ['secret' => t($result['error'] === 'locked' ? 'child.locked' : 'child.wrong')], [], $back);
}
child_login_session($result['profile']);
flash('success', t('child.welcome', ['name' => $result['profile']['display_name']]));
redirect('/learn');
