<?php
/** IQSkool — POST /handlers/admin-layout: save which dashboards show the right sidebar (rail[] = dashboard roles that keep it). Roles: admin · PL-080 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$staff = require_role('admin');
layout_save($staff, array_values(array_filter((array) ($_POST['rail'] ?? []), 'is_string')));
flash('success', t('admin.layout_saved'));
redirect('/admin/layout');
