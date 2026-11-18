<?php
/** IQSkool — POST /handlers/logout: end the session everywhere in this browser. Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$wasChild = !empty($_SESSION['is_child']);
auth_logout();
session_boot();
flash('success', t($wasChild ? 'child.signed_out' : 'auth.login.signed_out'));
redirect($wasChild ? '/child-login' : '/login');
