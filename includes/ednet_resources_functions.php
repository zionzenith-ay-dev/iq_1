<?php
/**
 * IQSkool — EdNet teaching resources and lesson plans (step 2.4), for teachers and tutors.
 * Lesson plans: a structured template; a plan can start from any StudyMate topic with lessons, which fills objectives,
 * starter, main activity and an exit ticket from the reviewed lesson (a real first draft without AI; the self-hosted AI
 * draft arrives with step 2.3). Resources: printable worksheets generated from every lesson topic (questions, then an
 * answer page) plus lesson plans educators choose to share. Adults only (SG-08).
 * Spec: docs/ARCHITECTURE.md §8.6 · content/ednet/resources/README.md · docs/DATABASE.md §5.11
 */
declare(strict_types=1);

const EN_LP_SECTIONS = ['objectives', 'starter', 'main', 'assessment', 'differentiation', 'resources', 'homework'];
const EN_LP_SECTION_MAX = 3000;

/** A lesson-plan body drafted from a StudyMate topic, or null when the topic has no lesson. */
function en_lp_from_topic(string $level, string $subject, string $topic): ?array
{
    $s = sm_subject($level, $subject);
    [, $t] = $s ? sm_topic($s, $topic) : [null, null];
    if ($t === null || !sm_topic_has_content($t)) {
        return null;
    }
    $l = $t['lesson'];
    $main = [];
    foreach ($l['sections'] as $sec) {
        $main[] = $sec['heading'] . ': ' . implode(' ', $sec['body']);
    }
    $main[] = 'Worked example — ' . $l['example']['question'] . ' ' . implode(' ', $l['example']['steps']) . ' Answer: ' . $l['example']['answer'];
    $exit = [];
    foreach (array_slice($t['practice'], 0, 3) as $i => $q) {
        $exit[] = ($i + 1) . '. ' . $q['q'] . ' (Answer: ' . $q['options'][$q['answer']] . ')';
    }
    return [
        'topic' => $t['title'], 'class_level' => $level, 'subject' => $subject, 'minutes' => max(30, (int) $t['minutes'] + 20), 'source' => "$level/$subject/$topic",
        'body' => [
            'objectives' => "By the end of the lesson, learners can:\n- " . implode("\n- ", array_merge([$t['summary']], $l['key_points'])),
            'starter' => $l['intro'],
            'main' => implode("\n\n", $main),
            'assessment' => "Exit ticket:\n" . implode("\n", $exit),
            'differentiation' => "Support: work through the worked example together and let learners use the key points as a checklist.\nStretch: ask learners to write and solve their own question like the worked example.",
            'resources' => 'StudyMate lesson and practice: ' . $s['title'] . ' — ' . $t['title'] . '. Printable worksheet from Resources.',
            'homework' => 'Practise the topic on StudyMate until you score 80% or more.',
        ],
    ];
}

/** The educator's lesson plans, newest first. */
function en_lesson_plans_for(string $userId): array
{
    return db_all('SELECT id, topic, class_level, subject, minutes, shared, source, updated_at FROM en_lesson_plans WHERE educator_id = ? ORDER BY updated_at DESC', [$userId]);
}

/** One of the educator's own plans (with its body decoded), or null. */
function en_lesson_plan(string $userId, string $id): ?array
{
    $p = db_one('SELECT * FROM en_lesson_plans WHERE id = ? AND educator_id = ?', [$id, $userId]);
    if ($p !== null) {
        $p['body'] = json_decode((string) $p['body'], true) ?: [];
    }
    return $p;
}

/** A plan someone shared (for viewing from Resources), or the educator's own. */
function en_lesson_plan_view(string $userId, string $id): ?array
{
    $p = db_one('SELECT p.*, u.display_name AS author FROM en_lesson_plans p JOIN acc_users u ON u.id = p.educator_id WHERE p.id = ? AND (p.educator_id = ? OR p.shared = 1)', [$id, $userId]);
    if ($p !== null) {
        $p['body'] = json_decode((string) $p['body'], true) ?: [];
    }
    return $p;
}

/** Create or update a lesson plan. @return array{ok:bool, errors?:array, id?:string} */
function en_lesson_plan_save(array $user, array $input, ?string $id = null): array
{
    $topic = trim((string) ($input['topic'] ?? ''));
    $minutes = (int) ($input['minutes'] ?? 40);
    $errors = [];
    if (mb_strlen($topic) < 3 || mb_strlen($topic) > 200) {
        $errors['topic'] = t('teach.lp_err_topic');
    }
    if ($minutes < 10 || $minutes > 180) {
        $errors['minutes'] = t('teach.lp_err_minutes');
    }
    $body = [];
    foreach (EN_LP_SECTIONS as $sec) {
        $body[$sec] = trim((string) ($input[$sec] ?? ''));
        if (mb_strlen($body[$sec]) > EN_LP_SECTION_MAX) {
            $errors[$sec] = t('teach.lp_err_long');
        }
    }
    if ($body['objectives'] === '') {
        $errors['objectives'] = t('teach.lp_err_objectives');
    }
    $level = (string) ($input['class_level'] ?? '');
    $level = in_array($level, ['elementary', 'middle-school', 'high-school', 'a-level'], true) ? $level : null;
    $subject = preg_match('/^[a-z-]{2,40}$/', (string) ($input['subject'] ?? '')) ? (string) $input['subject'] : null;
    $source = preg_match('~^[a-z-]+/[a-z-]+/[a-z0-9-]+$~', (string) ($input['source'] ?? '')) ? (string) $input['source'] : null;
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    if ($id !== null) {
        if (en_lesson_plan($user['id'], $id) === null) {
            return ['ok' => false, 'errors' => ['topic' => t('teach.lp_missing')]];
        }
        db_exec('UPDATE en_lesson_plans SET topic = ?, minutes = ?, class_level = ?, subject = ?, body = ? WHERE id = ? AND educator_id = ?',
            [$topic, $minutes, $level, $subject, json_encode($body, JSON_UNESCAPED_UNICODE), $id, $user['id']]);
        db_exec("UPDATE en_resources SET title = ?, class_level = ?, subject = ? WHERE owner_type = 'educator' AND kind = 'lesson_plan' AND ref = ?", [$topic, $level, $subject, $id]);
        return ['ok' => true, 'id' => $id];
    }
    $id = uuid7();
    db_exec('INSERT INTO en_lesson_plans (id, educator_id, org_id, class_level, subject, topic, minutes, body, source) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $user['id'], null, $level, $subject, $topic, $minutes, json_encode($body, JSON_UNESCAPED_UNICODE), $source]);
    return ['ok' => true, 'id' => $id];
}

function en_lesson_plan_delete(array $user, string $id): bool
{
    db_exec("UPDATE en_resources SET status = 'removed' WHERE owner_type = 'educator' AND kind = 'lesson_plan' AND ref = ? AND owner_id = ?", [$id, $user['id']]);
    return db_exec('DELETE FROM en_lesson_plans WHERE id = ? AND educator_id = ?', [$id, $user['id']]) > 0;
}

/** Share a plan with other educators in Resources (or stop sharing). */
function en_lesson_plan_share(array $user, string $id, bool $share): bool
{
    $p = en_lesson_plan($user['id'], $id);
    if ($p === null) {
        return false;
    }
    db_tx(function () use ($user, $p, $share): void {
        db_exec('UPDATE en_lesson_plans SET shared = ? WHERE id = ?', [(int) $share, $p['id']]);
        db_exec("INSERT INTO en_resources (id, owner_type, owner_id, kind, title, summary, ref, class_level, subject, status)
                 VALUES (?, 'educator', ?, 'lesson_plan', ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE title = VALUES(title), summary = VALUES(summary), class_level = VALUES(class_level), subject = VALUES(subject), status = VALUES(status)",
            [uuid7(), $user['id'], $p['topic'], mb_substr(strtok((string) ($p['body']['objectives'] ?? ''), "\n") ?: '', 0, 500), $p['id'], $p['class_level'], $p['subject'], $share ? 'published' : 'removed']);
    });
    return true;
}

/** Worksheets generated from every StudyMate topic with lessons: ref => row. */
function en_worksheets(): array
{
    $levels = array_column(curriculum_levels(), 'name', 'code');
    $out = [];
    foreach (sm_live_subjects() as $level => $subjects) {
        foreach ($subjects as $code => $title) {
            foreach (sm_subject($level, $code)['topics'] as $t) {
                if (sm_topic_has_content($t)) {
                    $ref = "$level/$code/{$t['code']}";
                    $out[$ref] = ['kind' => 'worksheet', 'ref' => $ref, 'title' => t('teach.res_worksheet_title', ['topic' => $t['title']]), 'summary' => $t['summary'],
                                  'class_level' => $level, 'level_name' => $levels[$level] ?? $level, 'subject' => $code, 'subject_name' => $title, 'author' => 'IQSkool',
                                  'questions' => count($t['practice'])];
                }
            }
        }
    }
    return $out;
}

/** One worksheet for printing: topic, key points and questions (answers on a separate page), or null. */
function en_worksheet(string $ref): ?array
{
    if (!preg_match('~^([a-z-]+)/([a-z-]+)/([a-z0-9-]+)$~', $ref, $m)) {
        return null;
    }
    $s = sm_subject($m[1], $m[2]);
    [, $t] = $s ? sm_topic($s, $m[3]) : [null, null];
    return $t !== null && sm_topic_has_content($t) ? ['subject' => $s, 'topic' => $t, 'level' => $m[1], 'ref' => $ref] : null;
}

/**
 * The resource library: generated worksheets and shared lesson plans, filtered.
 * @return list<array{kind:string, ref:string, title:string, summary:string, class_level:?string, subject:?string, author:string}>
 */
function en_resource_library(array $filters = []): array
{
    $q = mb_strtolower(trim((string) ($filters['q'] ?? '')));
    $level = (string) ($filters['level'] ?? '');
    $kind = (string) ($filters['kind'] ?? '');
    $rows = array_values(en_worksheets());
    foreach (db_all("SELECT r.kind, r.ref, r.title, COALESCE(r.summary, '') AS summary, r.class_level, r.subject, u.display_name AS author
                     FROM en_resources r LEFT JOIN acc_users u ON u.id = r.owner_id
                     WHERE r.status = 'published' AND r.kind = 'lesson_plan' ORDER BY r.updated_at DESC LIMIT 200") as $r) {
        $rows[] = $r + ['author' => $r['author'] ?? 'IQSkool'];
    }
    return array_values(array_filter($rows, function (array $r) use ($q, $level, $kind): bool {
        return ($level === '' || $r['class_level'] === $level) && ($kind === '' || $r['kind'] === $kind)
            && ($q === '' || str_contains(mb_strtolower($r['title'] . ' ' . $r['summary'] . ' ' . ($r['subject'] ?? '')), $q));
    }));
}
