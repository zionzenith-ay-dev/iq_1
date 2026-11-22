<?php
/** IQSkool — POST /handlers/collection-save: create, add to, remove from or delete a resource collection. Roles: teacher · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('teacher');
$return = (string) ($_POST['return'] ?? '');
$back = preg_match('#^/teach/(collections|resource)(\?[A-Za-z0-9=%:/._&-]*)?$#', $return) ? $return : '/teach/collections';
$r = ws_collection_save($user, $_POST);
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('teach.col_saved') : $r['error']);
redirect($back);
