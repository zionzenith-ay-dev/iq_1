<?php
/**
 * IQSkool — organisations (households, schools, clubs, tutor organisations) and their members.
 * Used by the school and teacher homes (step 0.8) and the admin console (step 0.10): summaries, member lists,
 * verification of new schools and clubs (schools can't buy seats until IQSkool staff verify them).
 * Spec: docs/DATABASE.md §5.2 · docs/roles.md §1 · ADR-005 (organisation tenancy)
 */
declare(strict_types=1);

const ORG_TYPES = ['household', 'school', 'club', 'tutor_org'];

function org_get(string $id): ?array
{
    return db_one('SELECT * FROM org_organizations WHERE id = ?', [$id]);
}

/** Organisations where the user holds one of $roles (active), with their role. */
function org_for_user(string $userId, array $roles = ['school_admin']): array
{
    if ($roles === []) {
        return [];
    }
    $in = implode(',', array_fill(0, count($roles), '?'));
    return db_all("SELECT o.*, m.role FROM org_memberships m JOIN org_organizations o ON o.id = m.org_id
                   WHERE m.user_id = ? AND m.status = 'active' AND m.role IN ($in) ORDER BY o.name", array_merge([$userId], $roles));
}

/** Counts for a school or club home: classes, learners in classes, teachers, open assignments, appraisal cycles open. */
function org_summary(string $orgId): array
{
    $n = fn (string $sql): int => (int) (db_one($sql, [$orgId])['n'] ?? 0);
    return [
        'classes' => $n("SELECT COUNT(*) AS n FROM cls_classes WHERE org_id = ? AND status = 'active'"),
        'learners' => $n("SELECT COUNT(DISTINCT m.member_id) AS n FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id WHERE c.org_id = ? AND c.status = 'active' AND m.member_type = 'learner'"),
        'teachers' => $n("SELECT COUNT(*) AS n FROM org_memberships WHERE org_id = ? AND role IN ('teacher', 'school_admin', 'appraiser') AND status = 'active'"),
        'assignments' => $n("SELECT COUNT(*) AS n FROM cls_assignments WHERE org_id = ? AND status = 'open'"),
        'cycles' => $n("SELECT COUNT(*) AS n FROM en_appraisal_cycles WHERE org_id = ? AND status = 'open'"),
    ];
}

/** Members of an organisation with their user details. */
function org_members(string $orgId): array
{
    return db_all("SELECT u.id, u.display_name, u.email, m.role, m.status, m.created_at FROM org_memberships m JOIN acc_users u ON u.id = m.user_id
                   WHERE m.org_id = ? AND m.status <> 'removed' ORDER BY m.role, u.display_name", [$orgId]);
}

/**
 * Organisations for the admin console, newest first. Filters: type, unverified (bool), q (name contains).
 * @return list<array>
 */
function org_list(array $filters = [], int $limit = 100): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($filters['type'] ?? '', ORG_TYPES, true)) {
        $where[] = 'o.type = ?';
        $params[] = $filters['type'];
    }
    if (!empty($filters['unverified'])) {
        $where[] = "o.verified_at IS NULL AND o.type IN ('school', 'club', 'tutor_org')";
    }
    if (trim((string) ($filters['q'] ?? '')) !== '') {
        $where[] = 'o.name LIKE ?';
        $params[] = '%' . addcslashes(trim((string) $filters['q']), '%_') . '%';
    }
    $sql = 'SELECT o.*, (SELECT COUNT(*) FROM org_memberships m WHERE m.org_id = o.id AND m.status = \'active\') AS members
            FROM org_organizations o WHERE ' . implode(' AND ', $where) . ' ORDER BY o.created_at DESC LIMIT ' . max(1, $limit);   // sql: fixed fragment
    return db_all($sql, $params);
}

/** Mark a school, club or tutor organisation as verified (or remove the mark). Staff only; audited. */
function org_set_verified(array $staff, string $orgId, bool $verified): bool
{
    $org = org_get($orgId);
    if ($org === null || $org['type'] === 'household') {
        return false;
    }
    db_exec('UPDATE org_organizations SET verified_at = ' . ($verified ? 'UTC_TIMESTAMP(3)' : 'NULL') . ' WHERE id = ?', [$orgId]);   // sql: fixed fragment
    audit($verified ? 'org.verified' : 'org.unverified', 'staff', $staff['id'], 'org', $orgId, ['name' => $org['name']], $orgId);
    return true;
}
