<?php
/** IQSkool — POST /handlers/moderation: safeguarding approves or removes a held EdNet post. Roles: safeguarding · Step 3.4 (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('safeguarding');
$ok = sg_moderation_decide($user, (string) ($_POST['id'] ?? ''), (string) ($_POST['decision'] ?? ''));
flash($ok ? 'success' : 'error', t($ok ? 'console.mod.decided' : 'console.mod.failed'));
redirect('/safeguarding/moderation');
