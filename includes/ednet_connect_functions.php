<?php
/**
 * IQSkool — EdNet Connect (step 2.4): educator profiles, communities and posts, mentoring, events (webinars and
 * meet-ups that count as CPD) and the jobs board. Adults only: every entry point requires the teacher role (job posts:
 * the school admin of a verified school). Posts holding links, phone numbers or email addresses wait for review in
 * the safeguarding moderation queue before others see them. Completing a mentorship or attending an event writes CPD
 * hours to en_cpd_log.
 * Spec: docs/a0_dev.md step 2.4 · docs/roles.md (teacher, school admin) · docs/safeguarding.md
 */
declare(strict_types=1);

const CONNECT_LEVELS = ['elementary', 'middle-school', 'high-school', 'a-level'];
const CONNECT_POST_MAX = 2000;
/** Hours a mentorship may log when it completes (mentor and mentee each), per the CPD policy. */
const CONNECT_MENTOR_MAX_HOURS = 40;

// --- Profiles -------------------------------------------------------------------------------------------------------

/** The educator's profile (defaults when none saved yet). */
function connect_profile(string $userId): array
{
    $p = db_one('SELECT p.*, u.display_name FROM en_educator_profiles p JOIN acc_users u ON u.id = p.id WHERE p.id = ?', [$userId]);
    if ($p === null) {
        $u = db_one('SELECT display_name FROM acc_users WHERE id = ?', [$userId]);
        return ['id' => $userId, 'display_name' => $u['display_name'] ?? '', 'headline' => '', 'bio' => '', 'subjects' => [], 'levels' => [], 'country' => 'NG',
            'state_region' => '', 'years_teaching' => null, 'verification' => 'none', 'visibility' => 'network', 'mentor_available' => 0, 'saved' => false];
    }
    $p['subjects'] = json_decode((string) $p['subjects'], true) ?: [];
    $p['levels'] = json_decode((string) $p['levels'], true) ?: [];
    $p['saved'] = true;
    return $p;
}

/** Save the profile. @return array{ok:bool, errors?:array<string,string>} */
function connect_profile_save(array $user, array $input): array
{
    $headline = trim((string) ($input['headline'] ?? ''));
    $bio = trim((string) ($input['bio'] ?? ''));
    $subjects = array_values(array_unique(array_filter(array_map(fn ($s) => mb_substr(trim($s), 0, 40), explode(',', (string) ($input['subjects'] ?? ''))))));
    $levels = array_values(array_intersect(CONNECT_LEVELS, (array) ($input['levels'] ?? [])));
    $years = trim((string) ($input['years_teaching'] ?? ''));
    $visibility = (string) ($input['visibility'] ?? 'network');
    $errors = [];
    if (mb_strlen($headline) > 160) {
        $errors['headline'] = t('teach.pf_err_headline');
    }
    if (mb_strlen($bio) > 1000) {
        $errors['bio'] = t('teach.pf_err_bio');
    }
    if (count($subjects) > 10) {
        $errors['subjects'] = t('teach.pf_err_subjects');
    }
    if ($years !== '' && (!ctype_digit($years) || (int) $years > 60)) {
        $errors['years_teaching'] = t('teach.pf_err_years');
    }
    if (!in_array($visibility, ['private', 'network', 'public'], true)) {
        $errors['visibility'] = t('common.validation.in');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    db_exec('INSERT INTO en_educator_profiles (id, headline, bio, subjects, levels, state_region, years_teaching, visibility, mentor_available) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE headline = VALUES(headline), bio = VALUES(bio), subjects = VALUES(subjects), levels = VALUES(levels), state_region = VALUES(state_region),
             years_teaching = VALUES(years_teaching), visibility = VALUES(visibility), mentor_available = VALUES(mentor_available)',
        [$user['id'], $headline ?: null, $bio ?: null, json_encode($subjects), json_encode($levels), mb_substr(trim((string) ($input['state_region'] ?? '')), 0, 60) ?: null,
            $years === '' ? null : (int) $years, $visibility, empty($input['mentor_available']) ? 0 : 1]);
    return ['ok' => true];
}

// --- Communities and posts ------------------------------------------------------------------------------------------

/** Communities with post counts (approved posts only). */
function connect_communities(): array
{
    return db_all("SELECT c.id, c.slug, c.name, c.topic, COALESCE(c.description, '') AS description, c.region,
                   (SELECT COUNT(*) FROM en_posts p WHERE p.community_id = c.id AND p.moderation = 'approved' AND p.parent_id IS NULL) AS posts
                   FROM en_communities c WHERE c.visibility = 'members' ORDER BY c.name");
}

function connect_community(string $slug): ?array
{
    return db_one("SELECT id, slug, name, topic, COALESCE(description, '') AS description, region FROM en_communities WHERE slug = ? AND visibility = 'members'", [$slug]);
}

/**
 * A community's threads, newest first, each with approved replies. The viewer also sees their own pending posts
 * (marked), so a post held for review doesn't seem lost.
 */
function connect_posts(string $communityId, string $viewerId, int $limit = 30): array
{
    $rows = db_all("SELECT p.id, p.parent_id, p.body, p.moderation, p.created_at, p.author_id, u.display_name AS author
                    FROM en_posts p JOIN acc_users u ON u.id = p.author_id
                    WHERE p.community_id = ? AND (p.moderation = 'approved' OR (p.moderation = 'pending' AND p.author_id = ?))
                    ORDER BY p.created_at DESC LIMIT 500", [$communityId, $viewerId]);
    $threads = [];
    $replies = [];
    foreach ($rows as $r) {
        if ($r['parent_id'] === null) {
            $threads[$r['id']] = $r + ['replies' => []];
        } else {
            $replies[] = $r;
        }
    }
    foreach (array_reverse($replies) as $r) {
        if (isset($threads[$r['parent_id']])) {
            $threads[$r['parent_id']]['replies'][] = $r;
        }
    }
    return array_slice(array_values($threads), 0, $limit);
}

/** Why a post needs review before it shows (a link, phone number or email address), or null. */
function connect_post_review_reason(string $body): ?string
{
    if (preg_match('~https?://|www\.|\b[a-z0-9-]+\.(com|ng|org|net|io|co)\b~i', $body)) {
        return 'contains_link';
    }
    if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $body)) {
        return 'contains_email';
    }
    if (preg_match('/(\+?\d[\d\s-]{8,}\d)/', $body)) {
        return 'contains_phone';
    }
    return null;
}

/**
 * Post a thread or a reply. Posts with contact details or links wait for review.
 * @return array{ok:bool, error?:string, id?:string, pending?:bool}
 */
function connect_post_create(array $user, string $slug, string $body, string $parentId = ''): array
{
    $community = connect_community($slug);
    $body = trim($body);
    if ($community === null) {
        return ['ok' => false, 'error' => t('teach.cn_err_community')];
    }
    if (mb_strlen($body) < 2 || mb_strlen($body) > CONNECT_POST_MAX) {
        return ['ok' => false, 'error' => t('teach.cn_err_body', ['max' => CONNECT_POST_MAX])];
    }
    if ($parentId !== '' && db_one("SELECT id FROM en_posts WHERE id = ? AND community_id = ? AND parent_id IS NULL AND moderation = 'approved'", [$parentId, $community['id']]) === null) {
        return ['ok' => false, 'error' => t('teach.cn_err_thread')];
    }
    $recent = (int) (db_one('SELECT COUNT(*) AS n FROM en_posts WHERE author_id = ? AND created_at > UTC_TIMESTAMP(3) - INTERVAL 1 HOUR', [$user['id']])['n'] ?? 0);
    if ($recent >= 20) {
        return ['ok' => false, 'error' => t('teach.cn_err_rate')];
    }
    $reason = connect_post_review_reason($body);
    $id = uuid7();
    db_tx(function () use ($id, $community, $user, $parentId, $body, $reason): void {
        db_exec('INSERT INTO en_posts (id, community_id, author_id, parent_id, body, moderation) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $community['id'], $user['id'], $parentId ?: null, $body, $reason === null ? 'approved' : 'pending']);
        if ($reason !== null) {
            db_exec("INSERT INTO sg_moderation_queue (id, content_type, content_id, reason) VALUES (?, 'ednet_post', ?, ?)", [uuid7(), $id, $reason]);
        }
    });
    return ['ok' => true, 'id' => $id, 'pending' => $reason !== null];
}

// --- Mentoring ------------------------------------------------------------------------------------------------------

/** Educators who offer mentoring (network or public profiles), excluding the viewer. */
function connect_mentors(string $viewerId, string $subject = ''): array
{
    $rows = db_all("SELECT p.id, u.display_name, COALESCE(p.headline, '') AS headline, p.subjects, p.levels, p.years_teaching, p.verification
                    FROM en_educator_profiles p JOIN acc_users u ON u.id = p.id
                    WHERE p.mentor_available = 1 AND p.visibility IN ('network', 'public') AND p.id <> ? AND u.status = 'active'
                    ORDER BY p.verification <> 'none' DESC, p.years_teaching DESC LIMIT 100", [$viewerId]);
    $out = [];
    foreach ($rows as $r) {
        $r['subjects'] = json_decode((string) $r['subjects'], true) ?: [];
        $r['levels'] = json_decode((string) $r['levels'], true) ?: [];
        if ($subject === '' || in_array(mb_strtolower($subject), array_map('mb_strtolower', $r['subjects']), true)) {
            $out[] = $r;
        }
    }
    return $out;
}

/** The viewer's mentorships, as mentor and as mentee, open ones first. */
function connect_mentorships(string $userId): array
{
    return db_all("SELECT m.*, IF(m.mentor_id = ?, 'mentor', 'mentee') AS my_role, IF(m.mentor_id = ?, ue.display_name, um.display_name) AS other_name
                   FROM en_mentorships m JOIN acc_users um ON um.id = m.mentor_id JOIN acc_users ue ON ue.id = m.mentee_id
                   WHERE m.mentor_id = ? OR m.mentee_id = ?
                   ORDER BY FIELD(m.status, 'proposed', 'active', 'completed', 'ended', 'declined'), m.updated_at DESC", [$userId, $userId, $userId, $userId]);
}

/** Ask a mentor. One open request per pair. @return array{ok:bool, error?:string, id?:string} */
function connect_mentor_request(array $user, string $mentorId, string $goals): array
{
    $goals = trim($goals);
    if ($mentorId === $user['id'] || !in_array($mentorId, array_column(connect_mentors($user['id']), 'id'), true)) {
        return ['ok' => false, 'error' => t('teach.mt_err_mentor')];
    }
    if (mb_strlen($goals) < 20 || mb_strlen($goals) > 1500) {
        return ['ok' => false, 'error' => t('teach.mt_err_goals')];
    }
    if (db_one("SELECT id FROM en_mentorships WHERE mentor_id = ? AND mentee_id = ? AND status IN ('proposed', 'active')", [$mentorId, $user['id']]) !== null) {
        return ['ok' => false, 'error' => t('teach.mt_err_open')];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_mentorships (id, mentor_id, mentee_id, goals) VALUES (?, ?, ?, ?)', [$id, $mentorId, $user['id'], $goals]);
    audit('ednet.mentorship_requested', 'user', $user['id'], 'mentorship', $id);
    return ['ok' => true, 'id' => $id];
}

/**
 * Move a mentorship on: the mentor accepts or declines a proposal; either side ends an active one; the mentor
 * completes it with the hours spent (logged as CPD for both). @return array{ok:bool, error?:string}
 */
function connect_mentorship_respond(array $user, string $id, string $action, float $hours = 0): array
{
    $m = db_one('SELECT * FROM en_mentorships WHERE id = ? AND (mentor_id = ? OR mentee_id = ?)', [$id, $user['id'], $user['id']]);
    if ($m === null) {
        return ['ok' => false, 'error' => t('teach.mt_err_missing')];
    }
    $isMentor = $m['mentor_id'] === $user['id'];
    $allowed = match ($m['status']) {
        'proposed' => $isMentor ? ['accept', 'decline'] : ['end'],
        'active' => $isMentor ? ['complete', 'end'] : ['end'],
        default => [],
    };
    if (!in_array($action, $allowed, true)) {
        return ['ok' => false, 'error' => t('teach.mt_err_action')];
    }
    if ($action === 'complete' && ($hours <= 0 || $hours > CONNECT_MENTOR_MAX_HOURS)) {
        return ['ok' => false, 'error' => t('teach.mt_err_hours', ['max' => CONNECT_MENTOR_MAX_HOURS])];
    }
    db_tx(function () use ($m, $action, $hours): void {
        match ($action) {
            'accept' => db_exec("UPDATE en_mentorships SET status = 'active', started_on = UTC_DATE() WHERE id = ?", [$m['id']]),
            'decline' => db_exec("UPDATE en_mentorships SET status = 'declined' WHERE id = ?", [$m['id']]),
            'end' => db_exec("UPDATE en_mentorships SET status = 'ended', ended_on = UTC_DATE() WHERE id = ?", [$m['id']]),
            'complete' => db_exec("UPDATE en_mentorships SET status = 'completed', ended_on = UTC_DATE(), hours = ? WHERE id = ?", [round($hours, 2), $m['id']]),
        };
        if ($action === 'complete') {
            foreach (['mentor_id' => 'teach.mt_cpd_mentor', 'mentee_id' => 'teach.mt_cpd_mentee'] as $col => $key) {
                db_exec("INSERT INTO en_cpd_log (id, educator_id, source, ref_id, title, hours, occurred_on) VALUES (?, ?, 'mentoring', ?, ?, ?, UTC_DATE())",
                    [uuid7(), $m[$col], $m['id'], t($key), round($hours, 2)]);
            }
        }
    });
    audit('ednet.mentorship_' . $action, 'user', $user['id'], 'mentorship', $m['id']);
    return ['ok' => true];
}

// --- Events ---------------------------------------------------------------------------------------------------------

/** Upcoming scheduled events (and the viewer's registration status, places left). */
function connect_events(string $userId, bool $past = false): array
{
    return db_all('SELECT e.*, r.status AS my_status,
                   (SELECT COUNT(*) FROM en_event_registrations x WHERE x.event_id = e.id AND x.status <> \'cancelled\') AS registered
                   FROM en_events e LEFT JOIN en_event_registrations r ON r.event_id = e.id AND r.educator_id = ?
                   WHERE ' . ($past ? 'e.starts_at < UTC_TIMESTAMP(3) AND r.status IS NOT NULL' : "e.status = 'scheduled' AND e.starts_at >= UTC_TIMESTAMP(3)") . '
                   ORDER BY e.starts_at ' . ($past ? 'DESC' : 'ASC') . ' LIMIT 50', [$userId]);
}

/** Register for or cancel a place at an upcoming event. @return array{ok:bool, error?:string} */
function connect_event_register(array $user, string $eventId, bool $cancel = false): array
{
    $e = db_one("SELECT id, capacity, (SELECT COUNT(*) FROM en_event_registrations x WHERE x.event_id = e.id AND x.status <> 'cancelled') AS registered
                 FROM en_events e WHERE id = ? AND status = 'scheduled' AND starts_at > UTC_TIMESTAMP(3)", [$eventId]);
    if ($e === null) {
        return ['ok' => false, 'error' => t('teach.ev_err_missing')];
    }
    if ($cancel) {
        db_exec("UPDATE en_event_registrations SET status = 'cancelled' WHERE event_id = ? AND educator_id = ?", [$eventId, $user['id']]);
        return ['ok' => true];
    }
    $mine = db_one('SELECT status FROM en_event_registrations WHERE event_id = ? AND educator_id = ?', [$eventId, $user['id']]);
    if (($mine['status'] ?? '') === 'registered') {
        return ['ok' => true];
    }
    if ($e['capacity'] !== null && (int) $e['registered'] >= (int) $e['capacity']) {
        return ['ok' => false, 'error' => t('teach.ev_err_full')];
    }
    db_exec("INSERT INTO en_event_registrations (event_id, educator_id) VALUES (?, ?) ON DUPLICATE KEY UPDATE status = 'registered'", [$eventId, $user['id']]);
    return ['ok' => true];
}

/** Mark registrants as attended once an event is held (staff/script); logs the event's CPD hours. Returns how many. */
function connect_event_attended(string $eventId, array $educatorIds): int
{
    $e = db_one('SELECT id, title, cpd_hours, starts_at FROM en_events WHERE id = ?', [$eventId]);
    if ($e === null) {
        return 0;
    }
    $n = 0;
    foreach ($educatorIds as $uid) {
        $changed = db_exec("UPDATE en_event_registrations SET status = 'attended' WHERE event_id = ? AND educator_id = ? AND status = 'registered'", [$eventId, $uid]);
        if ($changed > 0) {
            db_exec("INSERT INTO en_cpd_log (id, educator_id, source, ref_id, title, hours, occurred_on) VALUES (?, ?, 'webinar', ?, ?, ?, DATE(?))",
                [uuid7(), $uid, $eventId, mb_substr((string) $e['title'], 0, 200), $e['cpd_hours'], $e['starts_at']]);
            $n++;
        }
    }
    db_exec("UPDATE en_events SET status = 'held' WHERE id = ? AND status = 'scheduled'", [$eventId]);
    return $n;
}

// --- Jobs -----------------------------------------------------------------------------------------------------------

/** Open jobs (not past their closing date), with the school name and whether the viewer has applied. */
function connect_jobs(string $userId, string $subject = ''): array
{
    $rows = db_all('SELECT j.*, o.name AS school, a.status AS my_status FROM en_job_posts j JOIN org_organizations o ON o.id = j.org_id
                    LEFT JOIN en_applications a ON a.job_id = j.id AND a.educator_id = ?
                    WHERE j.status = \'open\' AND (j.closes_on IS NULL OR j.closes_on >= UTC_DATE()) ORDER BY j.created_at DESC LIMIT 100', [$userId]);
    $out = [];
    foreach ($rows as $r) {
        $r['subjects'] = json_decode((string) $r['subjects'], true) ?: [];
        $r['required_credentials'] = json_decode((string) $r['required_credentials'], true) ?: [];
        if ($subject === '' || in_array(mb_strtolower($subject), array_map('mb_strtolower', $r['subjects']), true)) {
            $out[] = $r;
        }
    }
    return $out;
}

/** The educator's active credentials (to choose which to share with an application). */
function connect_my_credentials(string $userId): array
{
    $rows = db_all('SELECT c.id, c.verification_code, c.issued_at, d.code, d.title FROM en_credentials c JOIN en_credential_definitions d ON d.id = c.definition_id
                   WHERE c.educator_id = ? AND c.revoked_at IS NULL AND (c.expires_at IS NULL OR c.expires_at > UTC_TIMESTAMP()) ORDER BY c.issued_at DESC', [$userId]);
    foreach ($rows as &$r) {
        $r['name'] = json_decode((string) $r['title'], true)['en'] ?? $r['code'];
    }
    unset($r);
    return $rows;
}

/** Apply for an open job, sharing chosen credentials. @return array{ok:bool, error?:string, id?:string} */
function connect_job_apply(array $user, string $jobId, string $note, array $credentialIds): array
{
    $job = db_one("SELECT id, org_id FROM en_job_posts WHERE id = ? AND status = 'open' AND (closes_on IS NULL OR closes_on >= UTC_DATE())", [$jobId]);
    if ($job === null) {
        return ['ok' => false, 'error' => t('teach.jb_err_missing')];
    }
    $note = trim($note);
    if (mb_strlen($note) < 50 || mb_strlen($note) > 3000) {
        return ['ok' => false, 'error' => t('teach.jb_err_note')];
    }
    $mine = array_column(connect_my_credentials($user['id']), 'id');
    $shared = array_values(array_intersect($mine, $credentialIds));
    if (db_one('SELECT id FROM en_applications WHERE job_id = ? AND educator_id = ?', [$jobId, $user['id']]) !== null) {
        return ['ok' => false, 'error' => t('teach.jb_err_applied')];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_applications (id, job_id, educator_id, cover_note, shared_credentials) VALUES (?, ?, ?, ?, ?)', [$id, $jobId, $user['id'], $note, json_encode($shared)]);
    audit('ednet.job_applied', 'user', $user['id'], 'job', $jobId);
    return ['ok' => true, 'id' => $id];
}

/** The educator's applications. */
function connect_my_applications(string $userId): array
{
    return db_all('SELECT a.id, a.status, a.created_at, j.title, o.name AS school FROM en_applications a JOIN en_job_posts j ON j.id = a.job_id
                   JOIN org_organizations o ON o.id = j.org_id WHERE a.educator_id = ? ORDER BY a.created_at DESC', [$userId]);
}

/** Withdraw one's own application while it is still open. */
function connect_application_withdraw(array $user, string $id): bool
{
    return db_exec("UPDATE en_applications SET status = 'withdrawn' WHERE id = ? AND educator_id = ? AND status IN ('submitted', 'shortlisted')", [$id, $user['id']]) > 0;
}

/** Jobs a school admin has posted, each with its applications (applicants' names and shared credentials). */
function connect_school_jobs(array $user, string $orgId): array
{
    if (school_for_admin($user, $orgId) === null) {
        return [];
    }
    $jobs = db_all('SELECT * FROM en_job_posts WHERE org_id = ? ORDER BY status, created_at DESC', [$orgId]);
    foreach ($jobs as &$j) {
        $j['subjects'] = json_decode((string) $j['subjects'], true) ?: [];
        $j['applications'] = db_all('SELECT a.id, a.status, a.cover_note, a.shared_credentials, a.created_at, u.display_name FROM en_applications a
                                     JOIN acc_users u ON u.id = a.educator_id WHERE a.job_id = ? AND a.status <> \'withdrawn\' ORDER BY a.created_at', [$j['id']]);
    }
    unset($j);
    return $jobs;
}

/**
 * Post a job (school admins of a verified school or club). $input: org_id, title, description, location, subjects
 * (comma list), closes_on. @return array{ok:bool, errors?:array<string,string>, id?:string}
 */
function connect_job_post(array $user, array $input): array
{
    $org = school_for_admin($user, (string) ($input['org_id'] ?? ''));
    $errors = [];
    if ($org === null) {
        return ['ok' => false, 'errors' => ['org_id' => t('teach.jb_err_school')]];
    }
    if ((db_one('SELECT verified_at FROM org_organizations WHERE id = ?', [$org['id']])['verified_at'] ?? null) === null) {
        return ['ok' => false, 'errors' => ['org_id' => t('teach.jb_err_verified')]];
    }
    $title = trim((string) ($input['title'] ?? ''));
    $desc = trim((string) ($input['description'] ?? ''));
    $closes = trim((string) ($input['closes_on'] ?? ''));
    $subjects = array_values(array_unique(array_filter(array_map(fn ($s) => mb_substr(trim($s), 0, 40), explode(',', (string) ($input['subjects'] ?? ''))))));
    if (mb_strlen($title) < 5 || mb_strlen($title) > 160) {
        $errors['title'] = t('teach.jb_err_title');
    }
    if (mb_strlen($desc) < 100 || mb_strlen($desc) > 8000) {
        $errors['description'] = t('teach.jb_err_description');
    }
    if ($closes !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $closes) || $closes < gmdate('Y-m-d'))) {
        $errors['closes_on'] = t('teach.jb_err_closes');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_job_posts (id, org_id, posted_by, title, description, location, subjects, required_credentials, closes_on) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $org['id'], $user['id'], $title, $desc, mb_substr(trim((string) ($input['location'] ?? '')), 0, 120) ?: null, json_encode($subjects), '[]', $closes ?: null]);
    audit('ednet.job_posted', 'user', $user['id'], 'job', $id, ['org' => $org['id']]);
    return ['ok' => true, 'id' => $id];
}

/** Close or reopen a job, or set an application's status (shortlisted, declined, hired). */
function connect_job_status(array $user, string $orgId, string $jobId, string $action, string $applicationId = ''): bool
{
    if (school_for_admin($user, $orgId) === null || db_one('SELECT id FROM en_job_posts WHERE id = ? AND org_id = ?', [$jobId, $orgId]) === null) {
        return false;
    }
    if (in_array($action, ['close', 'reopen'], true)) {
        db_exec('UPDATE en_job_posts SET status = ? WHERE id = ?', [$action === 'close' ? 'closed' : 'open', $jobId]);
        return true;
    }
    if (in_array($action, ['shortlisted', 'declined', 'hired'], true)) {
        return db_exec("UPDATE en_applications SET status = ? WHERE id = ? AND job_id = ? AND status <> 'withdrawn'", [$action, $applicationId, $jobId]) > 0;
    }
    return false;
}
