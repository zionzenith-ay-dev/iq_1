<?php
/** IQSkool — POST /handlers/content-approve: review someone else's lesson, question or lab — approve and publish, or ask for changes with a note. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('author');
$kind = (string) ($_POST['kind'] ?? '');
$id = (string) ($_POST['id'] ?? '');
$r = cnt_review($user, $kind, $id, ($_POST['decision'] ?? '') === 'approve' ? 'approve' : 'changes', (string) ($_POST['note'] ?? ''));
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('author.reviewed') : $r['error']);
redirect((['lesson' => '/author/lessons', 'item' => '/author/items', 'lab' => '/author/labs'][$kind] ?? '/author') . '?id=' . rawurlencode($id));
