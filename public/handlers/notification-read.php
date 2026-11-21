<?php
/** IQSkool — POST /handlers/notification-read: mark one notification (id) or all (all=1) as read. Own notifications only. Roles: all signed-in · Step 1.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
notify_mark_read($user, ($_POST['all'] ?? '') === '1' ? null : (string) ($_POST['id'] ?? ''));
flash('success', t('account.nc_marked'));
redirect('/notifications');
