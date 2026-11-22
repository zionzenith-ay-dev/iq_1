<?php
/**
 * IQSkool — parent and guardian dashboard (step 1.5): one child's progress across every module, class links waiting
 * for the parent's approval, consents per child, wellbeing settings (daily time, bedtime, leaderboards), the AI study
 * helper switch and usage, and the weekly learning report by email. A guardian only ever sees children linked to
 * them in prf_guardian_links (child_for_guardian()).
 * Spec: docs/a0_dev.md step 1.5 · docs/safeguarding-and-child-safety.md · docs/privacy-engineering.md
 */
declare(strict_types=1);

/** Consent scopes a parent can see and withdraw (the account consent ends the child's access; others switch a feature off). */
const PARENT_CONSENT_SCOPES = ['account', 'ai_helper', 'class_link', 'voice'];
/** Daily time limits a parent can choose (minutes; null = no limit). */
const PARENT_DAILY_LIMITS = [null, 30, 45, 60, 90, 120, 180];

/** The child, if this guardian may see them; null otherwise. */
function parent_child(array $guardian, string $learnerId): ?array
{
    return preg_match('/^[0-9a-f-]{36}$/', $learnerId) ? child_for_guardian($guardian['id'], $learnerId) : null;
}

/**
 * Everything on one child's page: plan, this week's numbers, StudyMate subjects, TechKids courses, recent mocks,
 * MindGames rating, Olympiad results and rewards.
 */
function parent_child_overview(array $child): array
{
    $profile = authz_profile((string) $child['id']) ?? $child;
    $week = report_study($profile, 7)['totals'];
    $subjects = [];
    foreach (sm_progress_summary((string) $child['id']) as $s) {
        $subject = sm_subject($s['level'], $s['subject']);
        $subjects[] = $s + ['name' => $subject['name'] ?? report_subject_name($s['subject']), 'topics' => count($subject['topics'] ?? []),
                            'pct' => $subject ? sm_subject_pct($subject, sm_progress((string) $child['id'], $s['level'], $s['subject'])) : 0];
    }
    $courses = db_all('SELECT c.slug, c.title, e.status, e.progress_pct, e.updated_at FROM tk_enrollments e JOIN tk_courses c ON c.id = e.course_id
                       WHERE e.learner_id = ? ORDER BY e.updated_at DESC LIMIT 10', [$child['id']]);
    $rating = db_one('SELECT rating FROM mg_ratings WHERE learner_id = ? AND pool = ?', [$child['id'], MG_CHESS_POOL]);
    return [
        'profile' => $profile,
        'plan' => learner_plan((string) $child['id']),
        'week' => $week,
        'subjects' => $subjects,
        'courses' => $courses,
        'mocks' => array_slice(ep_history($profile), 0, 5),
        'chess' => $rating === null ? null : (int) $rating['rating'],
        'olympiad' => ol_my_results($profile),
        'rewards' => gm_rewards($profile),
    ];
}

// --- Approvals: class links -----------------------------------------------------------------------------------------

/** Classes that added one of this guardian's children and are waiting for the guardian to approve the link. */
function parent_approvals(array $guardian): array
{
    return db_all("SELECT m.class_id, m.member_id AS learner_id, m.created_at, c.name AS class_name, o.name AS school_name, p.display_name AS child_name,
                          (SELECT u.display_name FROM cls_class_members t JOIN acc_users u ON u.id = t.member_id
                            WHERE t.class_id = c.id AND t.member_type = 'teacher' ORDER BY t.created_at LIMIT 1) AS teacher_name
                   FROM prf_guardian_links g
                   JOIN cls_class_members m ON m.member_id = g.learner_id AND m.member_type = 'learner' AND m.guardian_approved = 0
                   JOIN cls_classes c ON c.id = m.class_id AND c.status = 'active'
                   JOIN org_organizations o ON o.id = c.org_id
                   JOIN prf_learner_profiles p ON p.id = g.learner_id
                   WHERE g.guardian_user_id = ? ORDER BY m.created_at", [$guardian['id']]);
}

/**
 * Approve (the teacher then sees the child's progress, and a class_link consent is recorded) or decline (the child
 * leaves the class). Returns false when the link isn't this guardian's to decide.
 */
function parent_approval_decide(array $guardian, string $classId, string $learnerId, bool $approve): bool
{
    $child = parent_child($guardian, $learnerId);
    $pending = $child ? db_one("SELECT c.org_id FROM cls_class_members m JOIN cls_classes c ON c.id = m.class_id
                                WHERE m.class_id = ? AND m.member_id = ? AND m.member_type = 'learner' AND m.guardian_approved = 0", [$classId, $learnerId]) : null;
    if ($pending === null) {
        return false;
    }
    db_tx(function () use ($guardian, $classId, $learnerId, $approve, $child): void {
        if ($approve) {
            db_exec("UPDATE cls_class_members SET guardian_approved = 1 WHERE class_id = ? AND member_id = ? AND member_type = 'learner'", [$classId, $learnerId]);
            if (consent_active($learnerId, 'class_link') === null) {
                consent_grant($learnerId, (string) $child['org_id'], $guardian['id'], 'guardian_account', 'class_link');
            }
        } else {
            db_exec("DELETE FROM cls_class_members WHERE class_id = ? AND member_id = ? AND member_type = 'learner' AND guardian_approved = 0", [$classId, $learnerId]);
        }
    });
    audit($approve ? 'parent.class_link_approved' : 'parent.class_link_declined', 'user', $guardian['id'], 'learner', $learnerId, ['class' => $classId], (string) $child['org_id']);
    return true;
}

// --- Consents -------------------------------------------------------------------------------------------------------

/** Consents per child: [child, records (newest first)] for every child of this guardian. */
function parent_consents(array $guardian): array
{
    $out = [];
    foreach (child_list_for_guardian($guardian['id']) as $c) {
        $out[] = ['child' => $c, 'records' => consent_records((string) $c['id'])];
    }
    return $out;
}

/**
 * Withdraw one consent the guardian can see. Withdrawing "class_link" also removes the child from classes the guardian
 * approved; withdrawing "account" pauses the child's access until consent is given again (profile status paused).
 */
function parent_consent_withdraw(array $guardian, string $consentId): bool
{
    $row = db_one('SELECT id, learner_id, scope, revoked_at FROM cns_consents WHERE id = ?', [$consentId]);
    if ($row === null || $row['revoked_at'] !== null || !in_array($row['scope'], PARENT_CONSENT_SCOPES, true)
        || parent_child($guardian, (string) $row['learner_id']) === null) {
        return false;
    }
    db_tx(function () use ($guardian, $row): void {
        consent_revoke((string) $row['id'], $guardian['id']);
        if ($row['scope'] === 'class_link') {
            db_exec("UPDATE cls_class_members SET guardian_approved = 0 WHERE member_id = ? AND member_type = 'learner'", [$row['learner_id']]);
        }
        if ($row['scope'] === 'account') {
            db_exec("UPDATE prf_learner_profiles SET status = 'paused' WHERE id = ? AND status = 'active'", [$row['learner_id']]);
        }
    });
    return true;
}

// --- Wellbeing ------------------------------------------------------------------------------------------------------

/** Wellbeing settings for a child (defaults when none are saved). Chat is never available under 13. */
function parent_wellbeing(string $learnerId): array
{
    $row = db_one('SELECT daily_minutes_limit, bedtime_start, bedtime_end, chat_enabled, leaderboards_visible FROM prf_wellbeing_settings WHERE learner_id = ?', [$learnerId]);
    return [
        'daily_minutes_limit' => $row && $row['daily_minutes_limit'] !== null ? (int) $row['daily_minutes_limit'] : null,
        'bedtime_start' => $row ? substr((string) $row['bedtime_start'], 0, 5) : '',
        'bedtime_end' => $row ? substr((string) $row['bedtime_end'], 0, 5) : '',
        'chat_enabled' => (bool) ($row['chat_enabled'] ?? false),
        'leaderboards_visible' => $row === null ? true : (bool) $row['leaderboards_visible'],
    ];
}

/** Save wellbeing settings. @return array{ok:bool, errors?:array<string,string>} */
function parent_wellbeing_save(array $guardian, string $learnerId, array $input): array
{
    $child = parent_child($guardian, $learnerId);
    if ($child === null) {
        return ['ok' => false, 'errors' => ['child' => t('child.not_yours')]];
    }
    $errors = [];
    $limit = ($input['daily_minutes_limit'] ?? '') === '' ? null : (int) $input['daily_minutes_limit'];
    if (!in_array($limit, PARENT_DAILY_LIMITS, true)) {
        $errors['daily_minutes_limit'] = t('common.validation.in');
    }
    $time = static fn (string $v): ?string => preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v) ? $v . ':00' : null;
    $start = trim((string) ($input['bedtime_start'] ?? ''));
    $end = trim((string) ($input['bedtime_end'] ?? ''));
    if (($start === '') !== ($end === '') || ($start !== '' && ($time($start) === null || $time($end) === null))) {
        $errors['bedtime_start'] = t('parent.wb_bedtime_both');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $age = auth_age((int) $child['birth_year'], (int) $child['birth_month']);
    $chat = $age >= 13 && !empty($input['chat_enabled']);
    db_exec('INSERT INTO prf_wellbeing_settings (learner_id, daily_minutes_limit, bedtime_start, bedtime_end, chat_enabled, leaderboards_visible)
             VALUES (?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE daily_minutes_limit = VALUES(daily_minutes_limit), bedtime_start = VALUES(bedtime_start),
             bedtime_end = VALUES(bedtime_end), chat_enabled = VALUES(chat_enabled), leaderboards_visible = VALUES(leaderboards_visible)',
        [$learnerId, $limit, $start === '' ? null : $time($start), $end === '' ? null : $time($end), (int) $chat, (int) !empty($input['leaderboards_visible'])]);
    audit('parent.wellbeing_saved', 'user', $guardian['id'], 'learner', $learnerId, ['limit' => $limit, 'bedtime' => $start !== ''], (string) $child['org_id']);
    return ['ok' => true];
}

/**
 * Is the learner allowed to study now? Checks the bedtime window (Africa/Lagos time) and today's minutes against the
 * limit. @return array{ok:bool, reason?:string}  reason: bedtime | limit
 */
function parent_time_check(string $learnerId, ?int $nowTs = null): array
{
    $w = parent_wellbeing($learnerId);
    $now = (new DateTimeImmutable('@' . ($nowTs ?? time())))->setTimezone(new DateTimeZone('Africa/Lagos'));
    if ($w['bedtime_start'] !== '') {
        $hm = $now->format('H:i');
        $inside = $w['bedtime_start'] <= $w['bedtime_end'] ? ($hm >= $w['bedtime_start'] && $hm < $w['bedtime_end'])
                                                          : ($hm >= $w['bedtime_start'] || $hm < $w['bedtime_end']);
        if ($inside) {
            return ['ok' => false, 'reason' => 'bedtime'];
        }
    }
    if ($w['daily_minutes_limit'] !== null) {
        $profile = authz_profile($learnerId);
        $today = $profile ? (int) (db_one("SELECT COALESCE(SUM(duration_ms), 0) / 60000 AS m FROM an_learning_events
                                            WHERE subject_pseudo_id = ? AND event_time >= ?", [$profile['pseudo_id'], $now->setTime(0, 0)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s')])['m'] ?? 0) : 0;
        if ($today >= $w['daily_minutes_limit']) {
            return ['ok' => false, 'reason' => 'limit'];
        }
    }
    return ['ok' => true];
}

// --- AI study helper ------------------------------------------------------------------------------------------------

/** Children aged 12–17 with their AI helper switch and the last 30 days' use (conversations and questions asked). */
function parent_ai_children(array $guardian): array
{
    $out = [];
    foreach (child_list_for_guardian($guardian['id']) as $c) {
        $age = auth_age((int) $c['birth_year'], (int) $c['birth_month']);
        if (!in_array($c['band'], ['teen', 'senior'], true) || $age >= 18) {
            continue;
        }
        $use = db_one("SELECT COUNT(DISTINCT c.id) AS conversations, COUNT(m.id) AS questions FROM ai_conversations c
                       LEFT JOIN ai_messages m ON m.conversation_id = c.id AND m.role = 'learner'
                       WHERE c.subject_pseudo_id = ? AND c.created_at >= UTC_TIMESTAMP() - INTERVAL 30 DAY", [$c['pseudo_id']]);
        $out[] = ['child' => $c, 'age' => $age, 'on' => consent_active((string) $c['id'], 'ai_helper') !== null,
                  'conversations' => (int) ($use['conversations'] ?? 0), 'questions' => (int) ($use['questions'] ?? 0)];
    }
    return $out;
}

// --- Weekly report --------------------------------------------------------------------------------------------------

/** The weekly report for one guardian: one block per child with this week's study totals, strengths and focus. */
function parent_weekly_report(array $guardian): array
{
    $children = [];
    foreach (child_list_for_guardian($guardian['id']) as $c) {
        if ($c['status'] !== 'active') {
            continue;
        }
        $profile = authz_profile((string) $c['id']);
        if ($profile === null) {
            continue;
        }
        $r = report_study($profile, 7);
        $children[] = ['name' => $c['display_name'], 'totals' => $r['totals'],
                       'strengths' => array_map('report_subject_name', $r['strengths']), 'focus' => array_map('report_subject_name', $r['focus'])];
    }
    return ['name' => $guardian['display_name'], 'week' => gm_week(), 'children' => $children];
}

/**
 * Send this week's report to every guardian who wants it (notification choice weekly_report/email) and has at least
 * one active child. Idempotent per guardian and ISO week (dedupe key in ntf_deliveries). Returns the number sent.
 */
function parent_weekly_send_due(bool $dry = false): int
{
    $week = gm_week();
    $sent = 0;
    $guardians = db_all("SELECT DISTINCT u.id, u.email, u.display_name FROM prf_guardian_links g JOIN acc_users u ON u.id = g.guardian_user_id
                         JOIN prf_learner_profiles p ON p.id = g.learner_id AND p.status = 'active'
                         WHERE u.status = 'active' AND u.email IS NOT NULL");
    foreach ($guardians as $g) {
        $key = 'weekly:' . $week . ':' . $g['id'];
        if (!account_wants((string) $g['id'], 'weekly_report', 'email')
            || db_one("SELECT 1 AS x FROM ntf_deliveries WHERE dedupe_key = ? AND channel = 'email' LIMIT 1", [$key]) !== null) {
            continue;
        }
        $report = parent_weekly_report($g);
        if ($report['children'] === []) {
            continue;
        }
        if ($dry) {
            $sent++;
            continue;
        }
        if (mail_send_template((string) $g['email'], 'weekly-report', $report + ['url' => url('/parent/reports')])) {
            db_exec("INSERT INTO ntf_deliveries (id, recipient_type, recipient_id, topic, channel, title, dedupe_key) VALUES (?, 'user', ?, 'weekly_report', 'email', ?, ?)",
                [uuid7(), $g['id'], 'Weekly report ' . $week, $key]);
            $sent++;
        }
    }
    return $sent;
}
