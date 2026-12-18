<?php
/**
 * IQSkool — /parent/mentoring (PL-075): specialists are now the last section of the eTutoring page, after the child's
 * special-kid onboarding (partials/parent-specialists.php). This address sends families there (keeping ?audience=).
 * Roles: parent · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_role('parent');
$audience = in_array($_GET['audience'] ?? '', MENTORING_AUDIENCES, true) ? '?audience=' . rawurlencode((string) $_GET['audience']) : '';
redirect('/parent/etutoring' . $audience . '#specialists');
