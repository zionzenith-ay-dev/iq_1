<?php
/** IQSkool — POST /handlers/post-create: start a thread or reply in an EdNet community. Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$slug = (string) ($_POST['c'] ?? '');
$r = connect_post_create($user, $slug, (string) ($_POST['body'] ?? ''), (string) ($_POST['parent'] ?? ''));
if (!$r['ok']) {
    flash('error', $r['error']);
} else {
    flash('success', t($r['pending'] ? 'teach.cn_posted_pending' : 'teach.cn_posted'));
}
redirect(connect_community($slug) !== null ? '/teach/connect?c=' . rawurlencode($slug) : '/teach/connect');
