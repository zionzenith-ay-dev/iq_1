<?php
/** IQSkool — POST /handlers/content-submit-review: send your own lesson, question or lab draft for review. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('author');
$kind = (string) ($_POST['kind'] ?? '');
$id = (string) ($_POST['id'] ?? '');
$ok = cnt_submit($user, $kind, $id);
flash($ok ? 'success' : 'error', t($ok ? 'author.submitted' : 'author.submit_failed'));
redirect((['lesson' => '/author/lessons', 'item' => '/author/items', 'lab' => '/author/labs'][$kind] ?? '/author') . '?id=' . rawurlencode($id));
