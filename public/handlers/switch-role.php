<?php
/** IQSkool — POST /handlers/switch-role: change the active dashboard for people with more than one role. Step 0.8 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
require_login();
$role = (string) ($_POST['role'] ?? '');
if (dashboard_switch_role($role)) {
    flash('success', t('auth.role_switched', ['role' => dashboard_role_label($role)]));
    redirect(dashboard_home_url($role));
}
redirect(auth_home_path());
