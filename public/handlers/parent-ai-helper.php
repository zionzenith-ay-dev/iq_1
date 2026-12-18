<?php
/** IQSkool — POST /handlers/parent-ai-helper: a guardian switches the study helper's questions on or off for a child aged 12–17. Roles: parent · Step 2.3 · SG-13 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
if (empty($user['is_child'])) {
    ai_guardian_set($user, (string) ($_POST['child'] ?? ''), ($_POST['on'] ?? '') === '1');
    flash('success', t('ai.guardian_saved'));
}
redirect(in_array($_POST['return'] ?? '', ['/parent/ai', '/parent/children'], true) ? (string) $_POST['return'] : '/parent/children');
