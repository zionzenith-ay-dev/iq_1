<?php
/**
 * IQSkool — verifiable parental consent (SG-02). One place that records consent with the policy version, method and
 * time, keeps a granted/revoked event trail (cns_consent_events), answers "is consent active?", and withdraws it.
 * Used by adding a child (guardian's own account), the guardian email link, school-as-agent class sign-up, the
 * safeguarding console, and authz_has_consent().
 * Spec: docs/safeguarding-and-child-safety.md §2 (SG-02) · docs/privacy-engineering.md · docs/DATABASE.md §5.3
 */
declare(strict_types=1);

/** How consent was verified (matches the cns_consents.method CHECK). */
const CONSENT_METHODS = ['card_check', 'otp_verified_phone', 'school_agent', 'id_check', 'guardian_email_link', 'guardian_account'];

/** The policy a guardian agrees to: the children's privacy notice, else the general one. Null when none is published. */
function consent_policy_id(): ?string
{
    $p = db_one("SELECT id FROM cns_policy_versions WHERE policy = 'children_privacy' AND published_at <= UTC_TIMESTAMP() ORDER BY published_at DESC LIMIT 1")
        ?? db_one("SELECT id FROM cns_policy_versions WHERE policy = 'privacy' AND published_at <= UTC_TIMESTAMP() ORDER BY published_at DESC LIMIT 1");
    return $p['id'] ?? null;
}

/** The active consent for a learner and scope, or null. */
function consent_active(string $learnerId, string $scope = 'account'): ?array
{
    return db_one('SELECT * FROM cns_consents WHERE learner_id = ? AND scope = ? AND revoked_at IS NULL ORDER BY granted_at DESC LIMIT 1', [$learnerId, $scope]);
}

/**
 * Record consent. $actorUserId is the guardian (or the school staff member acting as agent). Returns the consent ID —
 * the existing one when consent for that scope is already active — or null when no policy is published or the
 * method is unknown. Safe inside a caller's transaction.
 */
function consent_grant(string $learnerId, string $orgId, string $actorUserId, string $method, string $scope = 'account'): ?string
{
    if (!in_array($method, CONSENT_METHODS, true) || !preg_match('/^[a-z_]{2,60}$/', $scope)) {
        return null;
    }
    $existing = consent_active($learnerId, $scope);
    if ($existing !== null) {
        return (string) $existing['id'];
    }
    $policy = consent_policy_id();
    if ($policy === null) {
        app_log('error', 'consent_no_policy', ['learner' => $learnerId]);
        return null;
    }
    $id = uuid7();
    db_exec('INSERT INTO cns_consents (id, org_id, learner_id, guardian_user_id, scope, policy_version_id, method, granted_at) VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP(3))',
        [$id, $orgId, $learnerId, $actorUserId, $scope, $policy, $method]);
    db_exec("INSERT INTO cns_consent_events (id, consent_id, event, actor_user_id) VALUES (?, ?, 'granted', ?)", [uuid7(), $id, $actorUserId]);
    return $id;
}

/** Withdraw a consent. Features that need it stop at once. Returns false when it was not active. */
function consent_revoke(string $consentId, string $actorUserId): bool
{
    $n = db_exec('UPDATE cns_consents SET revoked_at = UTC_TIMESTAMP(3) WHERE id = ? AND revoked_at IS NULL', [$consentId]);
    if ($n === 0) {
        return false;
    }
    db_exec("INSERT INTO cns_consent_events (id, consent_id, event, actor_user_id) VALUES (?, ?, 'revoked', ?)", [uuid7(), $consentId, $actorUserId]);
    $c = db_one('SELECT learner_id, scope, org_id FROM cns_consents WHERE id = ?', [$consentId]);
    emit_event('consent.revoked', 'learner', (string) $c['learner_id'], ['scope' => $c['scope']], $c['org_id']);
    return true;
}

/** Every consent record for a learner, newest first, with its policy and events. */
function consent_records(string $learnerId): array
{
    $rows = db_all('SELECT c.*, v.policy, v.version FROM cns_consents c LEFT JOIN cns_policy_versions v ON v.id = c.policy_version_id
                    WHERE c.learner_id = ? ORDER BY c.granted_at DESC', [$learnerId]);
    foreach ($rows as &$r) {
        $r['events'] = db_all('SELECT event, actor_user_id, created_at FROM cns_consent_events WHERE consent_id = ? ORDER BY created_at', [$r['id']]);
    }
    unset($r);
    return $rows;
}
