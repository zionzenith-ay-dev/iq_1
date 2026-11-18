<?php
/** IQSkool — POST /handlers/logout: end the session everywhere in this browser. Step 0.7 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
auth_logout();
session_boot();
flash('success', t('auth.login.signed_out'));
redirect('/login');
