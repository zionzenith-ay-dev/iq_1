<?php
/**
 * IQSkool — POST /handlers/portfolio-share: a guardian (or adult learner) creates or turns off the read-only TechKids
 * portfolio link (/portfolio?t=). Children cannot share their own portfolio. Step 1.3 · Spec: tk_portfolio_share_create()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$return = (string) ($_POST['return'] ?? '');
$return = in_array(strtok($return, '?'), ['/learn/techkids/portfolio', '/parent/child'], true) ? $return : '/learn/techkids/portfolio';
$profile = authz_profile((string) ($_POST['child'] ?? ''));
if ($profile === null || !tk_portfolio_can_share($user, $profile)) {
    flash('error', t('learner.portfolio_share_denied'));
    redirect($return);
}
if (!rate_limit('portfolio-share:' . $user['id'], 20, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect($return);
}
if (($_POST['action'] ?? '') === 'revoke') {
    tk_portfolio_share_revoke($user, $profile);
    flash('success', t('learner.portfolio_share_revoked'));
} else {
    $token = tk_portfolio_share_create($user, $profile, (int) ($_POST['days'] ?? 30));
    $_SESSION['portfolio_share_url'] = url('/portfolio?t=' . $token);
    flash('success', t('learner.portfolio_share_created'));
}
redirect($return . '#share');
