<?php
/**
 * IQSkool — POST /handlers/parent-approval: a parent approves (teacher sees progress; class_link consent recorded) or
 * declines (child leaves the class) a class that added their child. Fields: class, child, decision=approve|decline.
 * Roles: parent · Step 1.5 · includes/parent_functions.php parent_approval_decide()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('parent');
$approve = ($_POST['decision'] ?? '') === 'approve';
$child = parent_child($user, (string) ($_POST['child'] ?? ''));
if ($child === null || !parent_approval_decide($user, (string) ($_POST['class'] ?? ''), (string) $child['id'], $approve)) {
    flash('error', t('parent.ap_missing'));
} else {
    flash('success', t($approve ? 'parent.ap_approved' : 'parent.ap_declined', ['child' => $child['display_name']]));
}
redirect('/parent/approvals');
