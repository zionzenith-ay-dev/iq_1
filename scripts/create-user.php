<?php
/**
 * IQSkool — create or update an invited account from the command line (staff, judges, sponsors, authors, or any role).
 *
 * Usage:
 *   php scripts/create-user.php --email=a@b.com --name="Ada Lovelace" --role=staff --staff=admin[,support] [--password=...]
 *   php scripts/create-user.php --email=judge@x.org --name="Dr Ife" --role=judge
 * Roles (role_primary): guardian, teacher, tutor, school_admin, judge, creator, sponsor, staff.
 * Staff roles: admin, game_manager, exam_manager, author, safeguarding, support, finance, ml.
 * Without --password a reset link is emailed (recommended). Staff must enrol two-step verification at first sign-in.
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$opt = getopt('', ['email:', 'name:', 'role:', 'staff::', 'password::']);
$email = mb_strtolower(trim((string) ($opt['email'] ?? '')));
$name = trim((string) ($opt['name'] ?? ''));
$role = (string) ($opt['role'] ?? '');
$validRoles = ['guardian', 'teacher', 'tutor', 'school_admin', 'judge', 'creator', 'sponsor', 'staff'];
$validStaff = ['admin', 'game_manager', 'exam_manager', 'author', 'safeguarding', 'support', 'finance', 'ml'];
$staff = array_filter(explode(',', (string) ($opt['staff'] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $name === '' || !in_array($role, $validRoles, true) || array_diff($staff, $validStaff)) {
    fwrite(STDERR, "Usage: php scripts/create-user.php --email=... --name=... --role=" . implode('|', $validRoles) . " [--staff=" . implode(',', $validStaff) . "] [--password=...]\n");
    exit(2);
}
if (isset($opt['password']) && ($p = auth_password_problems((string) $opt['password'], $email)) !== []) {
    fwrite(STDERR, implode("\n", $p) . "\n");
    exit(2);
}
$user = auth_find_user_by_email($email);
$id = $user['id'] ?? uuid7();
db_tx(function () use ($user, $id, $email, $name, $role, $staff, $opt): void {
    if ($user === null) {
        db_exec("INSERT INTO acc_users (id, email, display_name, role_primary, status, email_verified_at, terms_accepted_at) VALUES (?, ?, ?, ?, 'active', CURRENT_TIMESTAMP(3), NULL)",
            [$id, $email, $name, $role]);
        db_exec('INSERT INTO acc_credentials (user_id) VALUES (?)', [$id]);
    }
    if (isset($opt['password'])) {
        db_exec('UPDATE acc_credentials SET password_hash = ?, password_set_at = CURRENT_TIMESTAMP(3) WHERE user_id = ?', [auth_hash_password((string) $opt['password']), $id]);
    }
    foreach ($staff as $s) {
        db_exec('INSERT IGNORE INTO acc_staff_roles (user_id, role) VALUES (?, ?)', [$id, $s]);
    }
});
audit('admin.user_created_cli', 'system', null, 'user', $id, ['role' => $role, 'staff' => $staff]);
if (!isset($opt['password'])) {
    auth_request_password_reset($email);
    echo "Emailed a password link to $email (valid 30 minutes).\n";
}
echo ($user === null ? 'Created' : 'Updated') . " $email ($role" . ($staff ? ' + ' . implode(',', $staff) : '') . ")\n";
