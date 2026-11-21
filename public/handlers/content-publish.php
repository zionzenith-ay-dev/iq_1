<?php
/** IQSkool — POST /handlers/content-publish: take a lesson, question or lab out of use (decision=retire); publishing itself happens on approval. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('author');
$kind = (string) ($_POST['kind'] ?? '');
$r = cnt_review($user, $kind, (string) ($_POST['id'] ?? ''), 'retire');
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('author.retired_ok') : $r['error']);
redirect(['lesson' => '/author/lessons', 'item' => '/author/items', 'lab' => '/author/labs'][$kind] ?? '/author');
