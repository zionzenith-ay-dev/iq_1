<?php
/**
 * IQSkool — POST /handlers/subscription-change: change a child's plan or term. Plans are prepaid, so this goes to
 * checkout for the new plan for the same child; the new plan starts once paid. Roles: guardians, adults · Step 0.9
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$to = empty($user['is_child']) ? billing_change_url($user, (string) ($_POST['subscription'] ?? ''), (string) ($_POST['code'] ?? ''), (int) ($_POST['months'] ?? 0)) : null;
if ($to === null) {
    flash('error', t('billing.change_invalid'));
    redirect('/account/billing');
}
redirect($to);
