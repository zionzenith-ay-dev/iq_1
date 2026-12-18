<?php
/** IQSkool — POST /handlers/logout: end the session everywhere in this browser. Step 0.7 · PL-078: works from a stale page too */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

// Signing out from a page with an old token (another tab, the back button) still signs out: it changes nothing else,
// so a same-site request is enough (PL-078; before, a stale page could leave the person stuck on a 419).
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' || !(csrf_verify() || request_same_origin())) {
    require_post();
}
$wasChild = !empty($_SESSION['is_child']);
auth_logout();
session_boot();
flash('success', t($wasChild ? 'child.signed_out' : 'auth.login.signed_out'));
redirect($wasChild ? '/child-login' : '/login');
