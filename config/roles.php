<?php
/**
 * IQSkool — roles: how accounts map to the dashboard roles the app uses (session role names), which roles are staff
 * (two-step sign-in required), and the order roles appear in the role switcher. Permissions themselves are decided in
 * code by can() (includes/authz_functions.php) from these roles and the relationship to the learner.
 * Spec: docs/roles.md · docs/auth.md
 */
declare(strict_types=1);

return [
    // acc_users.role_primary → dashboard role
    'primary' => ['guardian' => 'parent', 'learner' => 'learner', 'teacher' => 'teacher', 'tutor' => 'tutor', 'school_admin' => 'school',
                  'judge' => 'judge', 'sponsor' => 'sponsor', 'creator' => 'author'],
    // acc_staff_roles.role → dashboard role (all staff sign in with a second step)
    'staff' => ['admin' => 'admin', 'game_manager' => 'game-manager', 'exam_manager' => 'exam-manager', 'author' => 'author',
                'safeguarding' => 'safeguarding', 'support' => 'support', 'finance' => 'finance'],
    // org_memberships.role → dashboard role
    'membership' => ['owner' => 'parent', 'guardian' => 'parent', 'teacher' => 'teacher', 'appraiser' => 'teacher', 'school_admin' => 'school', 'tutor' => 'tutor'],
    // 'specialist' is not stored: approved mentors with the special-needs specialism get it (auth_user_roles(), PL-075)
    // Role switcher order (most privileged first)
    'order' => ['admin', 'safeguarding', 'support', 'finance', 'game-manager', 'exam-manager', 'author', 'school', 'teacher', 'tutor', 'specialist', 'judge', 'sponsor', 'parent', 'learner'],
];
