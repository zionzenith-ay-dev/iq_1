<?php
/**
 * IQSkool — safeguarding: safety reports from anyone (children included), the queue with response-time targets
 * (1 hour urgent, 4 hours high, 24 hours normal), cases with every action recorded, and consent look-up and revocation.
 * Urgent reports open a case at once and page the safeguarding team by email.
 * Spec: docs/safeguarding-and-child-safety.md §6–§7 (SG-11) · runbook docs/runbooks/safeguarding-sla-breach.md
 */
declare(strict_types=1);

/** Report category => risk level. A possible risk of harm is always urgent. */
const SG_CATEGORIES = ['harm' => 'urgent', 'self_harm' => 'urgent', 'grooming' => 'urgent', 'bullying' => 'high', 'inappropriate' => 'high',
                       'privacy' => 'normal', 'other' => 'normal'];
const SG_SLA_HOURS = ['urgent' => 1, 'high' => 4, 'normal' => 24];
const SG_TARGET_TYPES = ['user', 'learner', 'content', 'message', 'game', 'tutor_session', 'resource', 'other'];
/** Actions on a report or case, recorded in sg_case_actions. */
const SG_ACTIONS = ['triage', 'note', 'escalate', 'contact_guardian', 'hide_content', 'warn', 'restrict', 'suspend', 'refer', 'close'];
const SG_OUTCOMES = ['no_concern', 'advice_given', 'content_removed', 'account_restricted', 'account_suspended', 'referred', 'duplicate'];

/**
 * File a safety report. $reporter is the signed-in user (children report as their learner profile) or null for system.
 * @return array{ok:bool, error?:string, id?:string, risk?:string}
 */
function sg_report_create(?array $reporter, string $category, string $targetType, ?string $targetId, string $details): array
{
    $details = trim($details);
    if (!isset(SG_CATEGORIES[$category])) {
        return ['ok' => false, 'error' => t('safety.bad_category')];
    }
    if (mb_strlen($details) < 3 && $category === 'other') {
        return ['ok' => false, 'error' => t('safety.say_more')];
    }
    $targetType = in_array($targetType, SG_TARGET_TYPES, true) ? $targetType : 'other';
    $targetId = $targetId !== null && preg_match('/^[0-9a-f-]{36}$/', $targetId) ? $targetId : null;
    $risk = SG_CATEGORIES[$category];
    [$rType, $rId] = $reporter === null ? ['system', null]
        : (!empty($reporter['is_child']) && !empty($reporter['learner_id']) ? ['learner', $reporter['learner_id']] : ['user', $reporter['id']]);
    $id = uuid7();
    $due = gmdate('Y-m-d H:i:s', time() + SG_SLA_HOURS[$risk] * 3600);
    db_tx(function () use ($id, $rType, $rId, $targetType, $targetId, $category, $details, $risk, $due): void {
        $caseId = null;
        if ($risk === 'urgent') {
            $caseId = uuid7();
            db_exec("INSERT INTO sg_cases (id, status, summary) VALUES (?, 'escalated', ?)", [$caseId, mb_substr(t('safety.categories.' . $category), 0, 200)]);
        }
        db_exec('INSERT INTO sg_reports (id, reporter_type, reporter_id, target_type, target_id, category, details, risk_level, due_at, case_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$id, $rType, $rId, $targetType, $targetId, $category, mb_substr($details, 0, 4000), $risk, $due, $caseId]);
        emit_event('safety.report.created', 'safety_report', $id, ['risk' => $risk]);
    });
    audit('safety.report_created', $rType, $rId, 'safety_report', $id, ['category' => $category, 'risk' => $risk]);
    if ($risk === 'urgent') {
        sg_page_team($id, $category);
    }
    return ['ok' => true, 'id' => $id, 'risk' => $risk];
}

/** Page the safeguarding team about an urgent report (email to every safeguarding staff member, plus a critical log line for on-call alerting). */
function sg_page_team(string $reportId, string $category): int
{
    app_log('critical', 'safeguarding_urgent_report', ['report' => $reportId, 'category' => $category]);
    $sent = 0;
    foreach (db_all("SELECT u.email, u.display_name FROM acc_staff_roles s JOIN acc_users u ON u.id = s.user_id WHERE s.role = 'safeguarding' AND u.status = 'active'") as $s) {
        $lines = ['An urgent safety report needs review within 1 hour.', 'Category: ' . t('safety.categories.' . $category) . '.',
                  'Open the safeguarding queue. Details are only shown inside IQSkool.'];
        if (mail_send((string) $s['email'], 'URGENT safeguarding report — IQSkool', implode("\n\n", $lines) . "\n\n" . url('/safeguarding/reports?id=' . $reportId),
            mail_html_layout('Urgent safeguarding report', $lines, url('/safeguarding/reports?id=' . $reportId), 'Open the report'))) {
            $sent++;
        }
    }
    return $sent;
}

/**
 * Reports still needing action (no case, or a case that is not closed), soonest due first, with minutes left
 * (negative = overdue). Filter: risk.
 * @return list<array>
 */
function sg_queue(array $filters = [], int $limit = 100): array
{
    $where = ["(r.case_id IS NULL OR c.status <> 'closed')"];
    $params = [];
    if (isset(SG_SLA_HOURS[$filters['risk'] ?? ''])) {
        $where[] = 'r.risk_level = ?';
        $params[] = $filters['risk'];
    }
    $sql = "SELECT r.*, c.status AS case_status, c.owner_staff_id, o.display_name AS owner_name, TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), r.due_at) AS minutes_left,
                   (SELECT COUNT(*) FROM sg_case_actions a WHERE a.case_id = r.case_id) AS actions
            FROM sg_reports r LEFT JOIN sg_cases c ON c.id = r.case_id LEFT JOIN acc_users o ON o.id = c.owner_staff_id
            WHERE " . implode(' AND ', $where) . " ORDER BY FIELD(r.risk_level, 'urgent', 'high', 'normal'), r.due_at LIMIT " . max(1, min(500, $limit));   // sql: fixed fragment
    return db_all($sql, $params);
}

/** Counts for the queue header: open by risk and overdue. */
function sg_queue_counts(): array
{
    $out = ['urgent' => 0, 'high' => 0, 'normal' => 0, 'overdue' => 0];
    foreach (sg_queue([], 500) as $r) {
        $out[$r['risk_level']]++;
        $acted = (int) $r['actions'] > 0;
        if (!$acted && (int) $r['minutes_left'] < 0) {
            $out['overdue']++;
        }
    }
    return $out;
}

/** One report with its case and the case's actions. */
function sg_report(string $id): ?array
{
    $r = db_one('SELECT r.*, c.status AS case_status, c.outcome, c.summary AS case_summary, c.owner_staff_id, c.opened_at, c.closed_at,
                        TIMESTAMPDIFF(MINUTE, UTC_TIMESTAMP(), r.due_at) AS minutes_left
                 FROM sg_reports r LEFT JOIN sg_cases c ON c.id = r.case_id WHERE r.id = ?', [$id]);
    if ($r === null) {
        return null;
    }
    $r['reporter_name'] = match ($r['reporter_type']) {
        'learner' => billing_learner_name((string) $r['reporter_id']),
        'user' => (string) (auth_find_user((string) $r['reporter_id'])['display_name'] ?? ''),
        default => t('safety.system'),
    };
    $r['target_name'] = match ($r['target_type']) {
        'learner' => $r['target_id'] ? billing_learner_name($r['target_id']) : '',
        'user' => $r['target_id'] ? (string) (auth_find_user($r['target_id'])['display_name'] ?? '') : '',
        default => '',
    };
    $r['actions'] = $r['case_id'] ? sg_case_actions((string) $r['case_id']) : [];
    return $r;
}

function sg_case_actions(string $caseId): array
{
    return db_all('SELECT a.*, u.display_name AS staff_name FROM sg_case_actions a LEFT JOIN acc_users u ON u.id = a.staff_id WHERE a.case_id = ? ORDER BY a.created_at', [$caseId]);
}

/**
 * Act on a report. The first action opens a case owned by the acting staff member. "suspend" locks the reported
 * adult account (and signs it out); "close" needs an outcome. Every action is recorded in sg_case_actions and audited.
 * @return array{ok:bool, error?:string}
 */
function sg_action(array $staff, string $reportId, string $action, string $notes = '', string $outcome = ''): array
{
    $r = db_one('SELECT r.*, c.status AS case_status FROM sg_reports r LEFT JOIN sg_cases c ON c.id = r.case_id WHERE r.id = ?', [$reportId]);
    if ($r === null) {
        return ['ok' => false, 'error' => t('safety.report_missing')];
    }
    if (!in_array($action, SG_ACTIONS, true)) {
        return ['ok' => false, 'error' => t('safety.bad_action')];
    }
    if ($r['case_status'] === 'closed') {
        return ['ok' => false, 'error' => t('safety.case_closed')];
    }
    $notes = trim($notes);
    if (in_array($action, ['note', 'refer', 'contact_guardian'], true) && mb_strlen($notes) < 3) {
        return ['ok' => false, 'error' => t('safety.notes_needed')];
    }
    if ($action === 'close' && !in_array($outcome, SG_OUTCOMES, true)) {
        return ['ok' => false, 'error' => t('safety.outcome_needed')];
    }
    if ($action === 'suspend' && !($r['target_type'] === 'user' && $r['target_id'])) {
        return ['ok' => false, 'error' => t('safety.suspend_users_only')];
    }
    db_tx(function () use ($staff, $r, $action, $notes, $outcome): void {
        $caseId = $r['case_id'];
        if ($caseId === null) {
            $caseId = uuid7();
            db_exec("INSERT INTO sg_cases (id, status, owner_staff_id, summary) VALUES (?, 'open', ?, ?)", [$caseId, $staff['id'], t('safety.categories.' . $r['category'])]);
            db_exec('UPDATE sg_reports SET case_id = ? WHERE id = ?', [$caseId, $r['id']]);
        } else {
            db_exec('UPDATE sg_cases SET owner_staff_id = COALESCE(owner_staff_id, ?) WHERE id = ?', [$staff['id'], $caseId]);
        }
        db_exec('INSERT INTO sg_case_actions (id, case_id, staff_id, action, notes) VALUES (?, ?, ?, ?, ?)',
            [uuid7(), $caseId, $staff['id'], $action, $notes !== '' ? mb_substr($notes, 0, 4000) : null]);
        match ($action) {
            'escalate' => db_exec("UPDATE sg_cases SET status = 'escalated' WHERE id = ?", [$caseId]),
            'close' => db_exec("UPDATE sg_cases SET status = 'closed', outcome = ?, closed_at = UTC_TIMESTAMP(3) WHERE id = ?", [$outcome, $caseId]),
            'suspend' => db_exec("UPDATE acc_users SET status = 'locked', sessions_valid_after = UTC_TIMESTAMP(3) WHERE id = ? AND status <> 'deleted'", [$r['target_id']]),
            default => 0,
        };
    });
    audit('safety.' . $action, 'staff', $staff['id'], 'safety_report', $r['id'], array_filter(['outcome' => $outcome]));
    return ['ok' => true];
}

/**
 * Cases (incidents), newest first, with their first report. Filter: status.
 * @return list<array>
 */
function sg_cases(array $filters = [], int $limit = 100): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($filters['status'] ?? '', ['open', 'escalated', 'closed'], true)) {
        $where[] = 'c.status = ?';
        $params[] = $filters['status'];
    }
    $sql = 'SELECT c.*, u.display_name AS owner_name,
                   (SELECT r.id FROM sg_reports r WHERE r.case_id = c.id ORDER BY r.created_at LIMIT 1) AS report_id,
                   (SELECT r.risk_level FROM sg_reports r WHERE r.case_id = c.id ORDER BY r.created_at LIMIT 1) AS risk_level,
                   (SELECT COUNT(*) FROM sg_case_actions a WHERE a.case_id = c.id) AS actions,
                   (SELECT COUNT(*) FROM sg_case_actions a WHERE a.case_id = c.id AND a.action = \'refer\') AS referrals
            FROM sg_cases c LEFT JOIN acc_users u ON u.id = c.owner_staff_id
            WHERE ' . implode(' AND ', $where) . ' ORDER BY c.opened_at DESC LIMIT ' . max(1, min(500, $limit));   // sql: fixed fragment
    return db_all($sql, $params);
}

// --- consents ------------------------------------------------------------------------------------------------------

/**
 * Consent records for a learner (profile ID) or for the children of a guardian (email), newest first, with events.
 * Looking up is audited: consent records are personal data about a child.
 */
function sg_consent_lookup(array $staff, string $q): array
{
    $q = trim($q);
    if ($q === '') {
        return [];
    }
    $rows = str_contains($q, '@')
        ? db_all('SELECT c.*, p.display_name AS learner_name, g.email AS guardian_email, v.policy, v.version FROM cns_consents c
                  JOIN prf_learner_profiles p ON p.id = c.learner_id JOIN acc_users g ON g.id = c.guardian_user_id
                  LEFT JOIN cns_policy_versions v ON v.id = c.policy_version_id WHERE g.email = ? ORDER BY c.granted_at DESC LIMIT 100', [mb_strtolower($q)])
        : db_all('SELECT c.*, p.display_name AS learner_name, g.email AS guardian_email, v.policy, v.version FROM cns_consents c
                  JOIN prf_learner_profiles p ON p.id = c.learner_id LEFT JOIN acc_users g ON g.id = c.guardian_user_id
                  LEFT JOIN cns_policy_versions v ON v.id = c.policy_version_id WHERE c.learner_id = ? ORDER BY c.granted_at DESC LIMIT 100', [$q]);
    foreach ($rows as &$r) {
        $r['events'] = db_all('SELECT event, actor_user_id, created_at FROM cns_consent_events WHERE consent_id = ? ORDER BY created_at', [$r['id']]);
    }
    unset($r);
    audit('safety.consent_lookup', 'staff', $staff['id'], 'consent', null, ['by' => str_contains($q, '@') ? 'guardian_email' : 'learner_id', 'found' => count($rows)]);
    return $rows;
}

/**
 * Revoke a consent (for example after a dispute: the person who consented was not the guardian). Features that need
 * it switch off at once (authz_has_consent). Recorded as a consent event and audited with the reason.
 */
function sg_consent_revoke(array $staff, string $consentId, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason) < 5) {
        return ['ok' => false, 'error' => t('safety.reason_needed')];
    }
    $c = db_one('SELECT id, learner_id, revoked_at FROM cns_consents WHERE id = ?', [$consentId]);
    if ($c === null || $c['revoked_at'] !== null) {
        return ['ok' => false, 'error' => t('safety.consent_missing')];
    }
    db_tx(function () use ($staff, $consentId): void {
        db_exec('UPDATE cns_consents SET revoked_at = UTC_TIMESTAMP(3) WHERE id = ? AND revoked_at IS NULL', [$consentId]);
        db_exec("INSERT INTO cns_consent_events (id, consent_id, event, actor_user_id) VALUES (?, ?, 'revoked', ?)", [uuid7(), $consentId, $staff['id']]);
    });
    audit('safety.consent_revoked', 'staff', $staff['id'], 'consent', $consentId, ['learner' => $c['learner_id'], 'reason' => mb_substr($reason, 0, 200)]);
    return ['ok' => true];
}
