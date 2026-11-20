<?php
/** IQSkool — POST /handlers/admin-price-save: change a price (closes the old price row, starts a new one now). Roles: admin · Step 0.10 · docs/billing.md §1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
$naira = trim((string) ($_POST['naira'] ?? ''));
$r = ctype_digit($naira) ? admin_price_save($staff, (string) ($_POST['price'] ?? ''), (int) $naira * 100) : ['ok' => false, 'error' => t('admin.bad_price')];
flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('admin.price_saved') : $r['error']);
redirect('/admin/catalog');
