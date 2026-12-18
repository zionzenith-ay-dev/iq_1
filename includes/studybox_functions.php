<?php
/**
 * IQSkool — My Studybox (PL-080; /learn/studybox, replaces "My roadmap" in the menu — the roadmap is one of its parts).
 *  - Planner: study sessions with a date, time, length, subject and study mode, an optional reminder, and a tracker
 *    of planned vs done minutes by mode. The modes suit each category: Elementary learns, plays, creates, explores and
 *    reads; older learners study formally (school work) and informally (own reading, videos), cognitively (problem
 *    solving, past questions), associatively (mind maps, teaching a friend, group study), for exams, or research.
 *  - My Diary: objectives, challenges, special study moments and targets (a target can be marked achieved).
 *  - Capacity Builder: skills, talents, hobbies and projects, each with progress and a next step.
 *  - Study Forum: questions and answers between learners of the same class category. Every post is checked by a
 *    moderator before anyone sees it (sg_moderation_queue, content type study_forum); first names only, no private
 *    messages, no links or contact details.
 * Spec: docs/studymate.md · Step 1.2
 */
declare(strict_types=1);

const SB_MODES = [
    'elementary' => ['learn', 'play', 'create', 'explore', 'read'],
    'other' => ['formal', 'informal', 'cognitive', 'associative', 'exam', 'research'],
];
const SB_DIARY_KINDS = ['objective', 'challenge', 'moment', 'target'];
const SB_CAPACITY_KINDS = ['skill', 'talent', 'hobby', 'project'];
const SB_FORUM_MAX_PER_DAY = 10;

/** Study modes for the learner's category. */
function sb_modes(string $level): array
{
    return SB_MODES[$level === 'elementary' ? 'elementary' : 'other'];
}

/** Planner items from $from for $days days, oldest first. */
function sb_planner(string $learnerId, string $from, int $days = 7): array
{
    return db_all('SELECT * FROM sm_planner_items WHERE learner_id = ? AND planned_for BETWEEN ? AND ? + INTERVAL ? DAY ORDER BY planned_for, start_time IS NULL, start_time, created_at',
        [$learnerId, $from, $from, max(0, $days - 1)]);
}

/** Add a planner item. @return array{ok:bool, error?:string} */
function sb_plan_add(array $profile, string $level, array $in): array
{
    $title = trim(preg_replace('/\s+/', ' ', (string) ($in['title'] ?? '')) ?? '');
    $mode = (string) ($in['mode'] ?? '');
    $date = (string) ($in['date'] ?? '');
    $time = (string) ($in['time'] ?? '');
    $minutes = (int) ($in['minutes'] ?? 30);
    $remind = (string) ($in['remind'] ?? '');
    if (mb_strlen($title) < 2 || mb_strlen($title) > 160) {
        return ['ok' => false, 'error' => t('studybox.err_title')];
    }
    if (!in_array($mode, sb_modes($level), true)) {
        return ['ok' => false, 'error' => t('studybox.err_mode')];
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if ($d === false || $d->format('Y-m-d') !== $date || $date < gmdate('Y-m-d', strtotime('-7 days')) || $date > gmdate('Y-m-d', strtotime('+120 days'))) {
        return ['ok' => false, 'error' => t('studybox.err_date')];
    }
    if ($time !== '' && !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
        return ['ok' => false, 'error' => t('studybox.err_time')];
    }
    if ($minutes < 5 || $minutes > 600) {
        return ['ok' => false, 'error' => t('studybox.err_minutes')];
    }
    $remindAt = null;
    if ($remind !== '' && $time !== '') {
        $before = (int) $remind;   // minutes before the start
        if (!in_array($before, [0, 10, 30, 60, 1440], true)) {
            return ['ok' => false, 'error' => t('studybox.err_remind')];
        }
        $remindAt = (new DateTimeImmutable("$date $time:00"))->modify("-$before minutes")->format('Y-m-d H:i:s');
    }
    $subject = (string) ($in['subject'] ?? '');
    if ($subject !== '' && !in_array($subject, array_column(sm_subjects($level), 'code'), true)) {
        $subject = '';
    }
    db_exec('INSERT INTO sm_planner_items (id, learner_id, title, subject_code, mode, planned_for, start_time, minutes, remind_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [uuid7(), $profile['id'], $title, $subject ?: null, $mode, $date, $time ?: null, $minutes, $remindAt]);
    return ['ok' => true];
}

/** Mark a planner item done, skipped or planned again (own items only). */
function sb_plan_set(array $profile, string $id, string $status): bool
{
    if (!in_array($status, ['planned', 'done', 'skipped'], true)) {
        return false;
    }
    db_exec('UPDATE sm_planner_items SET status = ?, done_at = ? WHERE id = ? AND learner_id = ?', [$status, $status === 'done' ? gmdate('Y-m-d H:i:s') : null, $id, $profile['id']]);
    return true;
}

function sb_plan_delete(array $profile, string $id): void
{
    db_exec('DELETE FROM sm_planner_items WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
}

/**
 * The tracker for the week starting $monday: planned and done minutes per mode, plus the share of planned
 * sessions done. @return array{modes: array<string, array{planned:int, done:int}>, planned:int, done:int, pct:int}
 */
function sb_tracker(string $learnerId, string $level, string $monday): array
{
    $modes = array_fill_keys(sb_modes($level), ['planned' => 0, 'done' => 0]);
    $planned = $done = 0;
    foreach (sb_planner($learnerId, $monday, 7) as $p) {
        if (!isset($modes[$p['mode']]) || $p['status'] === 'skipped') {
            continue;
        }
        $modes[$p['mode']]['planned'] += (int) $p['minutes'];
        $planned += (int) $p['minutes'];
        if ($p['status'] === 'done') {
            $modes[$p['mode']]['done'] += (int) $p['minutes'];
            $done += (int) $p['minutes'];
        }
    }
    return ['modes' => $modes, 'planned' => $planned, 'done' => $done, 'pct' => $planned ? (int) round(100 * $done / $planned) : 0];
}

/** Reminders due in the next 24 hours (shown on My Studybox and in the learner card). */
function sb_reminders(string $learnerId): array
{
    return db_all("SELECT id, title, planned_for, start_time, remind_at FROM sm_planner_items WHERE learner_id = ? AND status = 'planned' AND remind_at IS NOT NULL
                   AND remind_at BETWEEN UTC_TIMESTAMP() - INTERVAL 2 HOUR AND UTC_TIMESTAMP() + INTERVAL 1 DAY ORDER BY remind_at LIMIT 5", [$learnerId]);
}

/** Counts for the learner card: planned today, open targets, next reminder. */
function sb_counts(string $learnerId): array
{
    return [
        'today' => (int) (db_one("SELECT COUNT(*) AS n FROM sm_planner_items WHERE learner_id = ? AND planned_for = UTC_DATE() AND status = 'planned'", [$learnerId])['n'] ?? 0),
        'targets' => (int) (db_one("SELECT COUNT(*) AS n FROM sm_diary_entries WHERE learner_id = ? AND kind = 'target' AND achieved_at IS NULL", [$learnerId])['n'] ?? 0),
        'reminder' => sb_reminders($learnerId)[0] ?? null,
    ];
}

/**
 * The learner top bar's Studybox box (PL-081): what is waiting in each part of My Studybox — sessions planned for
 * today, open diary targets, capacity items still in progress — and the total shown on the box. Never throws.
 */
function sb_topbar(string $learnerId): array
{
    try {
        $c = sb_counts($learnerId);
        $open = (int) (db_one('SELECT COUNT(*) AS n FROM sm_capacity_items WHERE learner_id = ? AND progress_pct < 100', [$learnerId])['n'] ?? 0);
        $by = ['planner' => $c['today'], 'diary' => $c['targets'], 'capacity' => $open, 'forum' => 0, 'roadmap' => 0];
    } catch (Throwable) {
        $by = ['planner' => 0, 'diary' => 0, 'capacity' => 0, 'forum' => 0, 'roadmap' => 0];
    }
    return ['by' => $by, 'total' => $by['planner'] + $by['diary']];
}

/** Diary entries, newest first, optionally of one kind. */
function sb_diary(string $learnerId, ?string $kind = null, int $limit = 40): array
{
    return $kind !== null
        ? db_all('SELECT * FROM sm_diary_entries WHERE learner_id = ? AND kind = ? ORDER BY entry_date DESC, created_at DESC LIMIT ' . max(1, $limit), [$learnerId, $kind])
        : db_all('SELECT * FROM sm_diary_entries WHERE learner_id = ? ORDER BY entry_date DESC, created_at DESC LIMIT ' . max(1, $limit), [$learnerId]);
}

/** @return array{ok:bool, error?:string} */
function sb_diary_add(array $profile, array $in): array
{
    $kind = (string) ($in['kind'] ?? '');
    $body = trim((string) ($in['body'] ?? ''));
    $date = (string) ($in['date'] ?? gmdate('Y-m-d'));
    if (!in_array($kind, SB_DIARY_KINDS, true)) {
        return ['ok' => false, 'error' => t('studybox.err_kind')];
    }
    if (mb_strlen($body) < 2 || mb_strlen($body) > 600) {
        return ['ok' => false, 'error' => t('studybox.err_body', ['max' => 600])];
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || $date > gmdate('Y-m-d', strtotime('+366 days'))) {
        $date = gmdate('Y-m-d');
    }
    db_exec('INSERT INTO sm_diary_entries (id, learner_id, kind, body, entry_date) VALUES (?, ?, ?, ?, ?)', [uuid7(), $profile['id'], $kind, $body, $date]);
    return ['ok' => true];
}

function sb_diary_achieve(array $profile, string $id, bool $achieved): void
{
    db_exec("UPDATE sm_diary_entries SET achieved_at = ? WHERE id = ? AND learner_id = ? AND kind IN ('target', 'objective')", [$achieved ? gmdate('Y-m-d H:i:s') : null, $id, $profile['id']]);
}

function sb_diary_delete(array $profile, string $id): void
{
    db_exec('DELETE FROM sm_diary_entries WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
}

/** Capacity Builder items grouped by kind. */
function sb_capacity(string $learnerId): array
{
    $out = array_fill_keys(SB_CAPACITY_KINDS, []);
    foreach (db_all('SELECT * FROM sm_capacity_items WHERE learner_id = ? ORDER BY updated_at DESC', [$learnerId]) as $r) {
        $out[$r['kind']][] = $r;
    }
    return $out;
}

/** @return array{ok:bool, error?:string} */
function sb_capacity_add(array $profile, array $in): array
{
    $kind = (string) ($in['kind'] ?? '');
    $title = trim((string) ($in['title'] ?? ''));
    if (!in_array($kind, SB_CAPACITY_KINDS, true)) {
        return ['ok' => false, 'error' => t('studybox.err_kind')];
    }
    if (mb_strlen($title) < 2 || mb_strlen($title) > 120) {
        return ['ok' => false, 'error' => t('studybox.err_title')];
    }
    if ((int) (db_one('SELECT COUNT(*) AS n FROM sm_capacity_items WHERE learner_id = ?', [$profile['id']])['n'] ?? 0) >= 40) {
        return ['ok' => false, 'error' => t('studybox.err_full')];
    }
    db_exec('INSERT INTO sm_capacity_items (id, learner_id, kind, title, notes, next_step) VALUES (?, ?, ?, ?, ?, ?)',
        [uuid7(), $profile['id'], $kind, $title, mb_substr(trim((string) ($in['notes'] ?? '')), 0, 500) ?: null, mb_substr(trim((string) ($in['next_step'] ?? '')), 0, 200) ?: null]);
    return ['ok' => true];
}

/** Update an item's progress (0–100) and next step. */
function sb_capacity_update(array $profile, string $id, int $pct, string $next): void
{
    db_exec('UPDATE sm_capacity_items SET progress_pct = ?, next_step = ? WHERE id = ? AND learner_id = ?',
        [max(0, min(100, $pct)), mb_substr(trim($next), 0, 200) ?: null, $id, $profile['id']]);
}

function sb_capacity_delete(array $profile, string $id): void
{
    db_exec('DELETE FROM sm_capacity_items WHERE id = ? AND learner_id = ?', [$id, $profile['id']]);
}

/**
 * Forum threads for a class category: approved questions (newest first) with their approved answers, plus the
 * learner's own posts still waiting for a moderator. Names are first names only.
 */
function sb_forum(string $level, ?string $learnerId, ?string $subject = null): array
{
    $params = [$level, $learnerId ?? ''];
    $sql = "SELECT f.*, SUBSTRING_INDEX(p.display_name, ' ', 1) AS first_name FROM sm_forum_posts f JOIN prf_learner_profiles p ON p.id = f.learner_id
            WHERE f.level_code = ? AND f.parent_id IS NULL AND (f.moderation = 'approved' OR (f.moderation = 'pending' AND f.learner_id = ?))";
    if ($subject !== null && $subject !== '') {
        $sql .= ' AND f.subject_code = ?';
        $params[] = $subject;
    }
    $threads = db_all($sql . ' ORDER BY f.created_at DESC LIMIT 30', $params);
    if ($threads === []) {
        return [];
    }
    $ids = array_column($threads, 'id');
    $in = implode(',', array_fill(0, count($ids), '?'));
    $replies = db_all("SELECT f.*, SUBSTRING_INDEX(p.display_name, ' ', 1) AS first_name FROM sm_forum_posts f JOIN prf_learner_profiles p ON p.id = f.learner_id
                       WHERE f.parent_id IN ($in) AND (f.moderation = 'approved' OR (f.moderation = 'pending' AND f.learner_id = ?)) ORDER BY f.created_at", array_merge($ids, [$learnerId ?? '']));
    foreach ($threads as &$th) {
        $th['replies'] = array_values(array_filter($replies, fn ($r) => $r['parent_id'] === $th['id']));
    }
    unset($th);
    return $threads;
}

/**
 * Post a question (parent_id empty) or an answer to the Study Forum. Held for a moderator; links, emails and phone
 * numbers are refused so learners cannot share contact details. @return array{ok:bool, error?:string}
 */
function sb_forum_post(array $profile, string $level, array $in): array
{
    $body = trim((string) ($in['body'] ?? ''));
    $parent = (string) ($in['parent'] ?? '');
    if (mb_strlen($body) < 5 || mb_strlen($body) > 1000) {
        return ['ok' => false, 'error' => t('studybox.err_body', ['max' => 1000])];
    }
    if (preg_match('~https?://|www\.|[\w.+-]+@[\w-]+\.\w|(\+?\d[\d\s-]{7,}\d)~i', $body)) {
        return ['ok' => false, 'error' => t('studybox.err_contact')];
    }
    if ($parent !== '' && db_one("SELECT id FROM sm_forum_posts WHERE id = ? AND parent_id IS NULL AND level_code = ? AND moderation = 'approved'", [$parent, $level]) === null) {
        return ['ok' => false, 'error' => t('studybox.err_thread')];
    }
    $today = (int) (db_one('SELECT COUNT(*) AS n FROM sm_forum_posts WHERE learner_id = ? AND created_at > UTC_TIMESTAMP() - INTERVAL 1 DAY', [$profile['id']])['n'] ?? 0);
    if ($today >= SB_FORUM_MAX_PER_DAY) {
        return ['ok' => false, 'error' => t('studybox.err_daily', ['n' => SB_FORUM_MAX_PER_DAY])];
    }
    $subject = (string) ($in['subject'] ?? '');
    if ($subject !== '' && !in_array($subject, array_column(sm_subjects($level), 'code'), true)) {
        $subject = '';
    }
    $id = uuid7();
    db_tx(function () use ($id, $profile, $level, $subject, $parent, $body): void {
        db_exec('INSERT INTO sm_forum_posts (id, learner_id, level_code, subject_code, parent_id, body) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $profile['id'], $level, $subject ?: null, $parent ?: null, $body]);
        db_exec("INSERT INTO sg_moderation_queue (id, content_type, content_id, reason, status) VALUES (?, 'study_forum', ?, 'pre_moderation', 'pending')", [uuid7(), $id]);
    });
    return ['ok' => true];
}

/** A moderator's decision on a forum post (called from sg_moderation_decide). */
function sb_forum_moderate(string $postId, bool $approve): void
{
    db_exec('UPDATE sm_forum_posts SET moderation = ? WHERE id = ?', [$approve ? 'approved' : 'removed', $postId]);
}
