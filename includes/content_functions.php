<?php
/**
 * IQSkool — authoring studio: lessons, practice items, labs and the skill graph, with a two-person review workflow
 * (draft → review → published by a different author). Published lessons and items are merged into StudyMate topics
 * (cnt_overlay_subject), so an author can complete an outline topic without a code release. Every save is a new
 * version; learners keep seeing the published version until the next approval.
 * Spec: docs/content-guide.md · DATABASE.md §5.5 · docs/a0_dev.md step 1.1
 */
declare(strict_types=1);

const CNT_STATUSES = ['draft', 'review', 'published', 'retired'];
/** Lab engines IQSkool ships (public/assets/js/labs.js) and the settings each accepts, with defaults. */
const CNT_LAB_ENGINES = [
    'fraction_bars' => ['parts' => 8, 'target_num' => 3, 'target_den' => 4],
    'number_line' => ['min' => -10, 'max' => 10, 'target' => 3],
    'graph_plot' => ['m' => 2, 'c' => 1, 'range' => 10],
    'balance' => ['left' => 12, 'unknown_side' => 'right', 'answer' => 12],
    'circuit' => ['cells' => 2, 'bulbs' => 2, 'series' => 1],
];

/** Topics of a StudyMate subject as code => title (from the reviewed JSON outline). */
function cnt_topics(string $level, string $subject): array
{
    $s = sm_subject_raw($level, $subject);
    return $s === null ? [] : array_column($s['topics'], 'title', 'code');
}

/** Subjects for the editor's pickers: "level/subject" => "Level — Subject". */
function cnt_subject_options(): array
{
    $out = [];
    foreach (db_all('SELECT s.level_code, s.code, s.name, l.name AS level_name FROM cur_subjects s JOIN cur_levels l ON l.code = s.level_code WHERE s.active = 1 ORDER BY l.sort_order, s.sort_order, s.name') as $r) {
        if (sm_subject_raw($r['level_code'], $r['code']) !== null) {
            $out[$r['level_code'] . '/' . $r['code']] = $r['level_name'] . ' — ' . $r['name'];
        }
    }
    return $out;
}

/** Split "level/subject" from a picker into [level, subject], or null. */
function cnt_split_subject(string $value): ?array
{
    return preg_match('#^([a-z-]{2,20})/([a-z-]{2,40})$#', $value, $m) ? [$m[1], $m[2]] : null;
}

/**
 * Parse the lesson editor's text into the lesson body: lines starting with "## " start a section; blank lines
 * separate paragraphs. Text before the first heading is the introduction.
 */
function cnt_parse_lesson(string $text, string $lowData = ''): array
{
    $intro = [];
    $sections = [];
    $cur = null;
    foreach (preg_split('/\R{2,}/', trim(str_replace("\r", '', $text))) ?: [] as $block) {
        foreach (preg_split('/\R/', trim($block)) ?: [] as $i => $line) {
            if (str_starts_with($line, '## ')) {
                if ($cur !== null) {
                    $sections[] = $cur;
                }
                $cur = ['heading' => trim(mb_substr($line, 3, 120)), 'body' => []];
                continue;
            }
            if (trim($line) === '') {
                continue;
            }
            if ($cur === null) {
                $intro[] = trim($line);
            } elseif ($i === 0 || $cur['body'] === []) {
                $cur['body'][] = trim($line);
            } else {
                $cur['body'][count($cur['body']) - 1] .= ' ' . trim($line);
            }
        }
    }
    if ($cur !== null) {
        $sections[] = $cur;
    }
    return ['intro' => implode(' ', $intro), 'sections' => $sections, 'low_data' => trim($lowData)];
}

/** The editor text for a lesson body (inverse of cnt_parse_lesson). */
function cnt_lesson_text(array $body): string
{
    $out = [];
    if (($body['intro'] ?? '') !== '') {
        $out[] = $body['intro'];
    }
    foreach ((array) ($body['sections'] ?? []) as $s) {
        $out[] = '## ' . $s['heading'] . "\n" . implode("\n\n", (array) $s['body']);
    }
    return implode("\n\n", $out);
}

// --- lessons -------------------------------------------------------------------------------------------------------

function cnt_lessons(array $filters = []): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($filters['status'] ?? '', CNT_STATUSES, true)) {
        $where[] = 'l.status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['author'])) {
        $where[] = 'l.author_id = ?';
        $params[] = $filters['author'];
    }
    return db_all('SELECT l.*, a.display_name AS author_name, r.display_name AS reviewer_name FROM cnt_lessons l
                   LEFT JOIN acc_users a ON a.id = l.author_id LEFT JOIN acc_users r ON r.id = l.reviewer_id
                   WHERE ' . implode(' AND ', $where) . " ORDER BY FIELD(l.status, 'review', 'draft', 'published', 'retired'), l.updated_at DESC LIMIT 200", $params);   // sql: fixed fragment
}

/** One lesson with its current (latest) body and published body. */
function cnt_lesson(string $id): ?array
{
    $l = db_one('SELECT * FROM cnt_lessons WHERE id = ?', [$id]);
    if ($l !== null) {
        $l['body'] = json_decode((string) (db_one('SELECT body FROM cnt_lesson_versions WHERE lesson_id = ? AND version = ?', [$id, $l['current_version']])['body'] ?? '{}'), true) ?: [];
        $l['versions'] = (int) $l['current_version'];
    }
    return $l;
}

/**
 * Save a lesson (new or a new version of an existing one). Only the author edits their own draft; anyone in the
 * author role may take over a lesson the author left in "draft" — the save is attributed to them.
 * @return array{ok:bool, errors?:array, id?:string}
 */
function cnt_lesson_save(array $user, array $input, ?string $id = null): array
{
    $e = [];
    $title = trim((string) ($input['title'] ?? ''));
    $body = cnt_parse_lesson((string) ($input['text'] ?? ''), (string) ($input['low_data'] ?? ''));
    if (mb_strlen($title) < 3 || mb_strlen($title) > 200) {
        $e['title'] = t('author.err_title');
    }
    if (mb_strlen($body['intro']) < 10) {
        $e['text'] = t('author.err_intro');
    } elseif (count($body['sections']) < 1) {
        $e['text'] = t('author.err_sections');
    }
    if ($id === null) {
        $split = cnt_split_subject((string) ($input['subject'] ?? ''));
        $topic = (string) ($input['topic'] ?? '');
        if ($split === null || !isset(cnt_topics($split[0], $split[1])[$topic])) {
            $e['topic'] = t('author.err_topic');
        } elseif (db_one("SELECT id FROM cnt_lessons WHERE kind = 'studymate' AND level_code = ? AND subject_code = ? AND topic_code = ?", [$split[0], $split[1], $topic]) !== null) {
            $e['topic'] = t('author.err_topic_taken');
        }
    } else {
        $l = db_one('SELECT * FROM cnt_lessons WHERE id = ?', [$id]);
        if ($l === null || $l['status'] === 'retired') {
            $e['title'] = t('author.err_missing');
        } elseif ($l['status'] === 'review') {
            $e['title'] = t('author.err_in_review');
        }
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    db_tx(function () use ($user, $id, $input, $title, $body, &$newId): void {
        if ($id === null) {
            [$level, $subject] = cnt_split_subject((string) $input['subject']);
            $newId = uuid7();
            db_exec("INSERT INTO cnt_lessons (id, level_code, subject_code, topic_code, title, status, current_version, author_id) VALUES (?, ?, ?, ?, ?, 'draft', 1, ?)",
                [$newId, $level, $subject, (string) $input['topic'], $title, $user['id']]);
            db_exec('INSERT INTO cnt_lesson_versions (lesson_id, version, body, created_by) VALUES (?, 1, ?, ?)', [$newId, json_encode($body, JSON_UNESCAPED_UNICODE), $user['id']]);
        } else {
            $newId = $id;
            db_exec("UPDATE cnt_lessons SET title = ?, current_version = current_version + 1, status = 'draft', author_id = ?, review_note = NULL WHERE id = ?", [$title, $user['id'], $id]);
            $v = (int) db_one('SELECT current_version FROM cnt_lessons WHERE id = ?', [$id])['current_version'];
            db_exec('INSERT INTO cnt_lesson_versions (lesson_id, version, body, created_by) VALUES (?, ?, ?, ?)', [$id, $v, json_encode($body, JSON_UNESCAPED_UNICODE), $user['id']]);
        }
    });
    audit('content.lesson_saved', 'user', $user['id'], 'cnt_lesson', $newId);
    return ['ok' => true, 'id' => $newId];
}

// --- items ---------------------------------------------------------------------------------------------------------

function cnt_items(array $filters = []): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($filters['status'] ?? '', CNT_STATUSES, true)) {
        $where[] = 'i.status = ?';
        $params[] = $filters['status'];
    }
    $split = cnt_split_subject((string) ($filters['subject'] ?? ''));
    if ($split !== null) {
        $where[] = 'i.level_code = ? AND i.subject_code = ?';
        array_push($params, $split[0], $split[1]);
    }
    return db_all('SELECT i.*, v.body, a.display_name AS author_name FROM cnt_items i JOIN cnt_item_versions v ON v.item_id = i.id AND v.version = i.current_version
                   LEFT JOIN acc_users a ON a.id = i.author_id WHERE ' . implode(' AND ', $where)
                   . " ORDER BY FIELD(i.status, 'review', 'draft', 'published', 'retired'), i.updated_at DESC LIMIT 300", $params);   // sql: fixed fragment
}

function cnt_item(string $id): ?array
{
    $i = db_one('SELECT i.*, v.body FROM cnt_items i JOIN cnt_item_versions v ON v.item_id = i.id AND v.version = i.current_version WHERE i.id = ?', [$id]);
    if ($i !== null) {
        $i['body'] = json_decode((string) $i['body'], true) ?: [];
    }
    return $i;
}

/**
 * Save a multiple-choice item: question, 2–5 options, the right one, a hint and an explanation (all required —
 * every practice question in IQSkool explains itself).
 * @return array{ok:bool, errors?:array, id?:string}
 */
function cnt_item_save(array $user, array $input, ?string $id = null): array
{
    $e = [];
    $options = array_values(array_filter(array_map('trim', array_map('strval', (array) ($input['options'] ?? []))), fn ($o) => $o !== ''));
    $answer = (int) ($input['answer'] ?? -1);
    $body = ['q' => trim((string) ($input['q'] ?? '')), 'options' => $options, 'answer' => $answer, 'hint' => trim((string) ($input['hint'] ?? '')), 'explain' => trim((string) ($input['explain'] ?? ''))];
    if (mb_strlen($body['q']) < 5) {
        $e['q'] = t('author.err_question');
    }
    if (count($options) < 2 || count($options) > 5 || count(array_unique(array_map('mb_strtolower', $options))) !== count($options)) {
        $e['options'] = t('author.err_options');
    }
    if ($answer < 0 || $answer >= count($options)) {
        $e['answer'] = t('author.err_answer');
    }
    if (mb_strlen($body['hint']) < 3) {
        $e['hint'] = t('author.err_hint');
    }
    if (mb_strlen($body['explain']) < 5) {
        $e['explain'] = t('author.err_explain');
    }
    $skill = (string) ($input['skill_id'] ?? '');
    if ($id === null) {
        $split = cnt_split_subject((string) ($input['subject'] ?? ''));
        if ($split === null || !isset(cnt_topics($split[0], $split[1])[(string) ($input['topic'] ?? '')])) {
            $e['topic'] = t('author.err_topic');
        }
    } else {
        $row = db_one('SELECT status FROM cnt_items WHERE id = ?', [$id]);
        if ($row === null || $row['status'] === 'retired') {
            $e['q'] = t('author.err_missing');
        } elseif ($row['status'] === 'review') {
            $e['q'] = t('author.err_in_review');
        }
    }
    if ($skill !== '' && db_one('SELECT id FROM cur_skills WHERE id = ?', [$skill]) === null) {
        $e['skill_id'] = t('author.err_topic');
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    $json = json_encode($body, JSON_UNESCAPED_UNICODE);
    db_tx(function () use ($user, $id, $input, $json, $skill, &$newId): void {
        if ($id === null) {
            [$level, $subject] = cnt_split_subject((string) $input['subject']);
            $newId = uuid7();
            db_exec("INSERT INTO cnt_items (id, level_code, subject_code, topic_code, skill_id, status, current_version, author_id) VALUES (?, ?, ?, ?, ?, 'draft', 1, ?)",
                [$newId, $level, $subject, (string) $input['topic'], $skill ?: null, $user['id']]);
            db_exec('INSERT INTO cnt_item_versions (item_id, version, body, created_by) VALUES (?, 1, ?, ?)', [$newId, $json, $user['id']]);
        } else {
            $newId = $id;
            db_exec("UPDATE cnt_items SET current_version = current_version + 1, status = 'draft', skill_id = ?, author_id = ?, review_note = NULL WHERE id = ?", [$skill ?: null, $user['id'], $id]);
            $v = (int) db_one('SELECT current_version FROM cnt_items WHERE id = ?', [$id])['current_version'];
            db_exec('INSERT INTO cnt_item_versions (item_id, version, body, created_by) VALUES (?, ?, ?, ?)', [$id, $v, $json, $user['id']]);
        }
    });
    audit('content.item_saved', 'user', $user['id'], 'cnt_item', $newId);
    return ['ok' => true, 'id' => $newId];
}

// --- labs ----------------------------------------------------------------------------------------------------------

function cnt_labs(array $filters = []): array
{
    $where = ['1 = 1'];
    $params = [];
    if (in_array($filters['status'] ?? '', CNT_STATUSES, true)) {
        $where[] = 'status = ?';
        $params[] = $filters['status'];
    }
    if (!empty($filters['level'])) {
        $where[] = 'level_code = ?';
        $params[] = $filters['level'];
    }
    return db_all('SELECT * FROM cnt_labs WHERE ' . implode(' AND ', $where) . " ORDER BY FIELD(status, 'review', 'draft', 'published', 'retired'), title LIMIT 200", $params);   // sql: fixed fragment
}

function cnt_lab(string $idOrSlug): ?array
{
    $l = db_one('SELECT * FROM cnt_labs WHERE id = ? OR slug = ?', [$idOrSlug, $idOrSlug]);
    if ($l !== null) {
        $l['config'] = json_decode((string) $l['config'], true) ?: [];
    }
    return $l;
}

/** Only the engine's own settings are kept, as integers, within sane bounds. */
function cnt_lab_config(string $engine, array $input): array
{
    $out = [];
    foreach (CNT_LAB_ENGINES[$engine] ?? [] as $k => $default) {
        $v = $input[$k] ?? $default;
        $out[$k] = is_int($default) ? max(-100, min(100, (int) $v)) : (in_array($v, ['left', 'right'], true) ? $v : $default);
    }
    if ($engine === 'fraction_bars') {
        $out['parts'] = max(2, min(12, $out['parts']));
        $out['target_den'] = max(2, min(12, $out['target_den']));
        $out['target_num'] = max(1, min($out['target_den'], $out['target_num']));
    }
    if ($engine === 'fraction_bars' && ($out['parts'] * $out['target_num']) % $out['target_den'] !== 0) {
        $out['parts'] = $out['target_den'];   // the target must be reachable by shading whole parts
    }
    if ($engine === 'number_line' && $out['min'] >= $out['max']) {
        [$out['min'], $out['max']] = [-10, 10];
    }
    return $out;
}

/** @return array{ok:bool, errors?:array, id?:string} */
function cnt_lab_save(array $user, array $input, ?string $id = null): array
{
    $e = [];
    $v = ['title' => trim((string) ($input['title'] ?? '')), 'slug' => strtolower(trim((string) ($input['slug'] ?? ''))), 'engine' => (string) ($input['engine'] ?? ''),
          'level' => (string) ($input['level'] ?? ''), 'summary' => trim((string) ($input['summary'] ?? '')), 'instructions' => trim((string) ($input['instructions'] ?? ''))];
    if (mb_strlen($v['title']) < 3) {
        $e['title'] = t('author.err_title');
    }
    if (!preg_match('/^[a-z0-9][a-z0-9-]{2,79}$/', $v['slug'])) {
        $e['slug'] = t('admin.rs_err_slug');
    } elseif (db_one('SELECT id FROM cnt_labs WHERE slug = ? AND id <> ?', [$v['slug'], $id ?? '']) !== null) {
        $e['slug'] = t('admin.rs_err_slug_taken');
    }
    if (!isset(CNT_LAB_ENGINES[$v['engine']])) {
        $e['engine'] = t('author.err_engine');
    }
    if (curriculum_level($v['level']) === null) {
        $e['level'] = t('author.err_topic');
    }
    if (mb_strlen($v['instructions']) < 10) {
        $e['instructions'] = t('author.err_instructions');
    }
    if ($id !== null && (($row = db_one('SELECT status FROM cnt_labs WHERE id = ?', [$id])) === null || $row['status'] === 'review')) {
        $e['title'] = t('author.err_in_review');
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    $config = json_encode(cnt_lab_config($v['engine'], (array) ($input['config'] ?? [])));
    if ($id === null) {
        $id = uuid7();
        db_exec("INSERT INTO cnt_labs (id, slug, title, engine, level_code, summary, instructions, config, status, author_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'draft', ?)",
            [$id, $v['slug'], $v['title'], $v['engine'], $v['level'], mb_substr($v['summary'], 0, 500), mb_substr($v['instructions'], 0, 1000), $config, $user['id']]);
    } else {
        db_exec("UPDATE cnt_labs SET slug = ?, title = ?, engine = ?, level_code = ?, summary = ?, instructions = ?, config = ?, status = 'draft', author_id = ? WHERE id = ?",
            [$v['slug'], $v['title'], $v['engine'], $v['level'], mb_substr($v['summary'], 0, 500), mb_substr($v['instructions'], 0, 1000), $config, $user['id'], $id]);
    }
    audit('content.lab_saved', 'user', $user['id'], 'cnt_lab', $id);
    return ['ok' => true, 'id' => $id];
}

/** Published labs for a level (learner page). */
function cnt_labs_published(string $level): array
{
    return array_map(function ($l) {
        $l['config'] = json_decode((string) $l['config'], true) ?: [];
        return $l;
    },
        db_all("SELECT * FROM cnt_labs WHERE level_code = ? AND status = 'published' ORDER BY title", [$level]));
}

// --- review workflow (lessons, items, labs) ------------------------------------------------------------------------

const CNT_KINDS = ['lesson' => 'cnt_lessons', 'item' => 'cnt_items', 'lab' => 'cnt_labs'];

/** Send a draft for review (its author only). */
function cnt_submit(array $user, string $kind, string $id): bool
{
    $table = CNT_KINDS[$kind] ?? null;
    if ($table === null) {
        return false;
    }
    $n = db_exec("UPDATE $table SET status = 'review' WHERE id = ? AND status = 'draft' AND author_id = ?", [$id, $user['id']]);   // sql: fixed fragment
    if ($n > 0) {
        audit("content.{$kind}_submitted", 'user', $user['id'], "cnt_$kind", $id);
    }
    return $n > 0;
}

/**
 * Review: approve (publishes the current version) or ask for changes (back to draft with a note), or retire a
 * published piece. The reviewer must not be the author (two-person rule).
 * @return array{ok:bool, error?:string}
 */
function cnt_review(array $user, string $kind, string $id, string $decision, string $note = ''): array
{
    $table = CNT_KINDS[$kind] ?? null;
    $row = $table ? db_one("SELECT * FROM $table WHERE id = ?", [$id]) : null;   // sql: fixed fragment
    if ($row === null) {
        return ['ok' => false, 'error' => t('author.err_missing')];
    }
    if ($decision !== 'retire' && $row['author_id'] === $user['id']) {
        return ['ok' => false, 'error' => t('author.err_own_review')];
    }
    $note = mb_substr(trim($note), 0, 500);
    $versioned = $kind !== 'lab';
    $approveSql = "UPDATE $table SET status = 'published', reviewer_id = ?, published_at = UTC_TIMESTAMP(3)" . ($versioned ? ', published_version = current_version, review_note = NULL' : '') . " WHERE id = ? AND status = 'review'";   // sql: fixed fragment
    $changesSql = "UPDATE $table SET status = 'draft', reviewer_id = ?" . ($versioned ? ', review_note = ?' : '') . " WHERE id = ? AND status = 'review'";   // sql: fixed fragment
    $n = match ($decision) {
        'approve' => db_exec($approveSql, [$user['id'], $id]),
        'changes' => $note === '' ? 0 : db_exec($changesSql, $versioned ? [$user['id'], $note, $id] : [$user['id'], $id]),
        'retire' => db_exec("UPDATE $table SET status = 'retired' WHERE id = ? AND status IN ('published', 'draft')", [$id]),   // sql: fixed fragment
        default => 0,
    };
    if ($n === 0) {
        return ['ok' => false, 'error' => t($decision === 'changes' && $note === '' ? 'author.err_note' : 'author.err_review_state')];
    }
    audit("content.{$kind}_$decision", 'user', $user['id'], "cnt_$kind", $id, array_filter(['note' => $note]));
    if ($decision !== 'retire' && $row['author_id'] !== $user['id']) {
        notify_in_app('user', (string) $row['author_id'], 'support', t($decision === 'approve' ? 'author.n_published' : 'author.n_changes', ['title' => (string) ($row['title'] ?? t('author.kind_' . $kind))]), $note, '/author');
    }
    return ['ok' => true];
}

/** Waiting for a review by this author (not their own), across lessons, items and labs. */
function cnt_review_queue(array $user): array
{
    $out = [];
    foreach (db_all("SELECT id, title, updated_at FROM cnt_lessons WHERE status = 'review' AND author_id <> ? ORDER BY updated_at", [$user['id']]) as $r) {
        $out[] = ['kind' => 'lesson', 'id' => $r['id'], 'title' => $r['title'], 'at' => $r['updated_at'], 'url' => '/author/lessons?id=' . $r['id']];
    }
    foreach (db_all("SELECT i.id, v.body, i.updated_at FROM cnt_items i JOIN cnt_item_versions v ON v.item_id = i.id AND v.version = i.current_version WHERE i.status = 'review' AND i.author_id <> ? ORDER BY i.updated_at", [$user['id']]) as $r) {
        $out[] = ['kind' => 'item', 'id' => $r['id'], 'title' => mb_strimwidth((string) (json_decode((string) $r['body'], true)['q'] ?? ''), 0, 90, '…'), 'at' => $r['updated_at'], 'url' => '/author/items?id=' . $r['id']];
    }
    foreach (db_all("SELECT id, title, updated_at FROM cnt_labs WHERE status = 'review' AND author_id <> ? ORDER BY updated_at", [$user['id']]) as $r) {
        $out[] = ['kind' => 'lab', 'id' => $r['id'], 'title' => $r['title'], 'at' => $r['updated_at'], 'url' => '/author/labs?id=' . $r['id']];
    }
    return $out;
}

/** Counts for the author home. */
function cnt_author_summary(array $user): array
{
    $n = fn (string $sql, array $p): int => (int) (db_one($sql, $p)['n'] ?? 0);
    return [
        'drafts' => $n("SELECT (SELECT COUNT(*) FROM cnt_lessons WHERE author_id = ? AND status = 'draft') + (SELECT COUNT(*) FROM cnt_items WHERE author_id = ? AND status = 'draft')
                        + (SELECT COUNT(*) FROM cnt_labs WHERE author_id = ? AND status = 'draft') AS n", [$user['id'], $user['id'], $user['id']]),
        'in_review' => $n("SELECT (SELECT COUNT(*) FROM cnt_lessons WHERE author_id = ? AND status = 'review') + (SELECT COUNT(*) FROM cnt_items WHERE author_id = ? AND status = 'review')
                           + (SELECT COUNT(*) FROM cnt_labs WHERE author_id = ? AND status = 'review') AS n", [$user['id'], $user['id'], $user['id']]),
        'published' => $n("SELECT (SELECT COUNT(*) FROM cnt_lessons WHERE author_id = ? AND status = 'published') + (SELECT COUNT(*) FROM cnt_items WHERE author_id = ? AND status = 'published')
                           + (SELECT COUNT(*) FROM cnt_labs WHERE author_id = ? AND status = 'published') AS n", [$user['id'], $user['id'], $user['id']]),
        'to_review' => count(cnt_review_queue($user)),
    ];
}

/** Lessons, items and labs this author has in draft with any review note, newest first. */
function cnt_my_drafts(array $user): array
{
    $out = [];
    foreach (db_all("SELECT id, title, status, review_note, updated_at FROM cnt_lessons WHERE author_id = ? AND status IN ('draft', 'review') ORDER BY updated_at DESC LIMIT 20", [$user['id']]) as $r) {
        $out[] = $r + ['kind' => 'lesson', 'url' => '/author/lessons?id=' . $r['id']];
    }
    foreach (db_all("SELECT i.id, v.body, i.status, i.review_note, i.updated_at FROM cnt_items i JOIN cnt_item_versions v ON v.item_id = i.id AND v.version = i.current_version
                     WHERE i.author_id = ? AND i.status IN ('draft', 'review') ORDER BY i.updated_at DESC LIMIT 20", [$user['id']]) as $r) {
        $out[] = ['id' => $r['id'], 'title' => mb_strimwidth((string) (json_decode((string) $r['body'], true)['q'] ?? ''), 0, 90, '…'), 'status' => $r['status'], 'review_note' => $r['review_note'],
                  'updated_at' => $r['updated_at'], 'kind' => 'item', 'url' => '/author/items?id=' . $r['id']];
    }
    foreach (db_all("SELECT id, title, status, NULL AS review_note, updated_at FROM cnt_labs WHERE author_id = ? AND status IN ('draft', 'review') ORDER BY updated_at DESC LIMIT 20", [$user['id']]) as $r) {
        $out[] = $r + ['kind' => 'lab', 'url' => '/author/labs?id=' . $r['id']];
    }
    usort($out, fn ($a, $b) => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
    return $out;
}

// --- skill graph ---------------------------------------------------------------------------------------------------

function cnt_skills(string $level, string $subject): array
{
    $skills = db_all('SELECT * FROM cur_skills WHERE level_code = ? AND subject_code = ? ORDER BY sort_order, code', [$level, $subject]);
    $pre = [];
    foreach (db_all('SELECT p.skill_id, s.code FROM cur_skill_prerequisites p JOIN cur_skills s ON s.id = p.prerequisite_id JOIN cur_skills k ON k.id = p.skill_id
                     WHERE k.level_code = ? AND k.subject_code = ?', [$level, $subject]) as $r) {
        $pre[$r['skill_id']][] = $r['code'];
    }
    foreach ($skills as &$s) {
        $s['prerequisites'] = $pre[$s['id']] ?? [];
    }
    unset($s);
    return $skills;
}

/** @return array{ok:bool, errors?:array, id?:string} */
function cnt_skill_save(array $user, array $input): array
{
    $split = cnt_split_subject((string) ($input['subject'] ?? ''));
    $code = strtoupper(trim((string) ($input['code'] ?? '')));
    $title = trim((string) ($input['title'] ?? ''));
    $topic = (string) ($input['topic'] ?? '');
    $e = [];
    if ($split === null) {
        $e['subject'] = t('author.err_topic');
    }
    if (!preg_match('/^[A-Z0-9][A-Z0-9._]{1,79}$/', $code)) {
        $e['code'] = t('author.err_skill_code');
    }
    if (mb_strlen($title) < 3) {
        $e['title'] = t('author.err_title');
    }
    if ($split !== null && $topic !== '' && !isset(cnt_topics($split[0], $split[1])[$topic])) {
        $e['topic'] = t('author.err_topic');
    }
    if ($split !== null && $e === [] && db_one('SELECT id FROM cur_skills WHERE level_code = ? AND subject_code = ? AND code = ?', [$split[0], $split[1], $code]) !== null) {
        $e['code'] = t('author.err_skill_taken');
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    $id = uuid7();
    db_exec('INSERT INTO cur_skills (id, level_code, subject_code, code, title, topic_code, description, sort_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $split[0], $split[1], $code, mb_substr($title, 0, 200), $topic ?: null, mb_substr(trim((string) ($input['description'] ?? '')), 0, 500),
         (int) (db_one('SELECT COALESCE(MAX(sort_order), 0) + 10 AS n FROM cur_skills WHERE level_code = ? AND subject_code = ?', [$split[0], $split[1]])['n'] ?? 10), $user['id']]);
    audit('content.skill_created', 'user', $user['id'], 'skill', $id, ['code' => $code]);
    return ['ok' => true, 'id' => $id];
}

/** Would "$skill needs $prereq" create a cycle? (Is $skill already a prerequisite, directly or not, of $prereq?) */
function cnt_skill_creates_cycle(string $skill, string $prereq): bool
{
    $seen = [];
    $stack = [$prereq];
    while ($stack !== []) {
        $cur = array_pop($stack);
        if ($cur === $skill) {
            return true;
        }
        if (isset($seen[$cur])) {
            continue;
        }
        $seen[$cur] = true;
        foreach (db_all('SELECT prerequisite_id FROM cur_skill_prerequisites WHERE skill_id = ?', [$cur]) as $r) {
            $stack[] = (string) $r['prerequisite_id'];
        }
    }
    return false;
}

/** Link a prerequisite (same subject only, no cycles). Returns an error message or null on success. */
function cnt_skill_link(array $user, string $skillId, string $prereqId): ?string
{
    $a = db_one('SELECT id, level_code, subject_code FROM cur_skills WHERE id = ?', [$skillId]);
    $b = db_one('SELECT id, level_code, subject_code FROM cur_skills WHERE id = ?', [$prereqId]);
    if ($a === null || $b === null || $skillId === $prereqId || $a['level_code'] !== $b['level_code'] || $a['subject_code'] !== $b['subject_code']) {
        return t('author.err_link');
    }
    if (cnt_skill_creates_cycle($skillId, $prereqId)) {
        return t('author.err_cycle');
    }
    db_exec('INSERT IGNORE INTO cur_skill_prerequisites (skill_id, prerequisite_id) VALUES (?, ?)', [$skillId, $prereqId]);
    audit('content.skill_linked', 'user', $user['id'], 'skill', $skillId, ['needs' => $prereqId]);
    return null;
}

function cnt_skill_unlink(array $user, string $skillId, string $prereqCode): bool
{
    $p = db_one('SELECT p.prerequisite_id FROM cur_skill_prerequisites p JOIN cur_skills s ON s.id = p.prerequisite_id WHERE p.skill_id = ? AND s.code = ?', [$skillId, $prereqCode]);
    return $p !== null && db_exec('DELETE FROM cur_skill_prerequisites WHERE skill_id = ? AND prerequisite_id = ?', [$skillId, $p['prerequisite_id']]) > 0;
}

// --- merge into StudyMate ------------------------------------------------------------------------------------------

/**
 * Overlay published studio content onto a subject read from JSON: a published lesson replaces the topic's lesson,
 * published items are appended to its practice (in publication order, so item positions stay stable).
 */
function cnt_overlay_subject(array $subject): array
{
    if (!db_available()) {
        return $subject;
    }
    try {
        $lessons = [];
        foreach (db_all("SELECT l.topic_code, v.body FROM cnt_lessons l JOIN cnt_lesson_versions v ON v.lesson_id = l.id AND v.version = l.published_version
                         WHERE l.kind = 'studymate' AND l.level_code = ? AND l.subject_code = ? AND l.status IN ('published', 'draft', 'review') AND l.published_version IS NOT NULL",
            [$subject['level'], $subject['subject']]) as $r) {
            $lessons[$r['topic_code']] = json_decode((string) $r['body'], true) ?: null;
        }
        $items = [];
        foreach (db_all("SELECT i.topic_code, v.body FROM cnt_items i JOIN cnt_item_versions v ON v.item_id = i.id AND v.version = i.published_version
                         WHERE i.level_code = ? AND i.subject_code = ? AND i.status IN ('published', 'draft', 'review') AND i.published_version IS NOT NULL ORDER BY i.published_at, i.id",
            [$subject['level'], $subject['subject']]) as $r) {
            $items[$r['topic_code']][] = json_decode((string) $r['body'], true);
        }
    } catch (Throwable $e) {
        return $subject;   // tables not migrated yet
    }
    foreach ($subject['topics'] as &$t) {
        if (isset($lessons[$t['code']])) {
            $t['lesson'] = $lessons[$t['code']];
        }
        if (isset($items[$t['code']])) {
            $t['practice'] = array_merge((array) ($t['practice'] ?? []), array_values(array_filter($items[$t['code']])));
        }
    }
    unset($t);
    return $subject;
}

// --- TechKids courses, eBooks, EdNet drafts and earnings for authors -------------------------------------------------

/** TechKids courses with module counts (from the reviewed JSON) for the course list. */
function author_tk_courses(): array
{
    return array_map(fn ($c) => $c + ['modules' => count(techkids_modules((string) $c['slug']))],
        db_all('SELECT id, slug, title, summary, category, tier, min_age, max_age, duration_weeks, status FROM tk_courses ORDER BY sort_order, title'));
}

/** Edit a TechKids course's catalogue details (summary, ages, status). Modules and projects stay reviewed content. */
function author_tk_course_save(array $user, string $slug, array $input): array
{
    $c = db_one('SELECT id FROM tk_courses WHERE slug = ?', [$slug]);
    $summary = trim((string) ($input['summary'] ?? ''));
    $min = (int) ($input['min_age'] ?? 0);
    $max = (int) ($input['max_age'] ?? 0);
    $status = (string) ($input['status'] ?? '');
    $e = [];
    if ($c === null) {
        $e['summary'] = t('author.err_missing');
    }
    if (mb_strlen($summary) < 20 || mb_strlen($summary) > 400) {
        $e['summary'] = t('author.err_summary');
    }
    if ($min < 5 || $max > 18 || $min > $max) {
        $e['min_age'] = t('admin.rs_err_ages');
    }
    if (!in_array($status, ['draft', 'published', 'retired'], true)) {
        $e['status'] = t('author.err_topic');
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    db_exec('UPDATE tk_courses SET summary = ?, min_age = ?, max_age = ?, status = ? WHERE slug = ?', [$summary, $min, $max, $status, $slug]);
    audit('content.tk_course_saved', 'user', $user['id'], 'tk_course', $c['id'], ['status' => $status]);
    return ['ok' => true];
}

/** The author's own eBooks and workbooks (Resource Hub items they drafted). */
function author_ebooks(array $user): array
{
    return db_all('SELECT * FROM rs_items WHERE author_user_id = ? ORDER BY updated_at DESC', [$user['id']]);
}

/**
 * Draft or edit an eBook/workbook. Always IQSkool-owned (never a shopping link), EPUB or PDF; an admin reviews and
 * publishes it in /admin/resource-hub. An author edits only their own items.
 */
function author_ebook_save(array $user, array $input, ?string $id = null): array
{
    if ($id !== null && db_one('SELECT id FROM rs_items WHERE id = ? AND author_user_id = ?', [$id, $user['id']]) === null) {
        return ['ok' => false, 'errors' => ['title' => t('author.err_missing')]];
    }
    $input['ownership'] = 'own';
    $input['format'] = in_array($input['format'] ?? '', ['epub', 'pdf'], true) ? $input['format'] : 'x';
    $input['creator'] = $user['name'] ?? '';
    $r = admin_rs_item_save($user, $input, $id);
    if ($r['ok']) {
        db_exec('UPDATE rs_items SET author_user_id = ? WHERE id = ?', [$user['id'], $r['id']]);
    }
    return $r;
}

/** Send an own draft eBook to the admins for safety and privacy review. */
function author_ebook_submit(array $user, string $id): bool
{
    return db_exec("UPDATE rs_items SET status = 'in_review' WHERE id = ? AND author_user_id = ? AND status = 'draft'", [$id, $user['id']]) > 0;
}

/** EdNet CPD courses for the course builder: every course, with module counts from the reviewed content. */
function author_ednet_courses(): array
{
    return db_all("SELECT id, slug, title, category, audience, cpd_hours, modules_count, status FROM en_cpd_courses ORDER BY FIELD(status, 'draft', 'coming_soon', 'published', 'retired'), sort_order");
}

/**
 * Start or edit a CPD course draft (title, category, audience, hours, planned modules). Only draft and coming-soon
 * courses can be edited here; an admin publishes in /admin/ednet once the modules are written and reviewed.
 */
function author_ednet_save(array $user, array $input, ?string $slug = null): array
{
    $v = ['slug' => strtolower(trim((string) ($input['slug'] ?? $slug ?? ''))), 'title' => trim((string) ($input['title'] ?? '')), 'category' => strtolower(trim((string) ($input['category'] ?? ''))),
          'audience' => (string) ($input['audience'] ?? ''), 'hours' => (float) ($input['cpd_hours'] ?? 0), 'modules' => (int) ($input['modules_count'] ?? 0)];
    $e = [];
    if (!preg_match('/^[a-z0-9][a-z0-9-]{2,79}$/', $v['slug'])) {
        $e['slug'] = t('admin.rs_err_slug');
    }
    if (mb_strlen($v['title']) < 5) {
        $e['title'] = t('author.err_title');
    }
    if (!preg_match('/^[a-z][a-z-]{2,29}$/', $v['category'])) {
        $e['category'] = t('author.err_topic');
    }
    if (!in_array($v['audience'], ['educators', 'parents', 'school_leaders', 'childrens_homes', 'special_needs', 'management'], true)) {
        $e['audience'] = t('author.err_topic');
    }
    if ($v['hours'] < 0.5 || $v['hours'] > 60) {
        $e['cpd_hours'] = t('author.err_hours');
    }
    if ($v['modules'] < 1 || $v['modules'] > 20) {
        $e['modules_count'] = t('author.err_modules');
    }
    $existing = db_one('SELECT id, status FROM en_cpd_courses WHERE slug = ?', [$v['slug']]);
    if ($slug === null && $existing !== null) {
        $e['slug'] = t('admin.rs_err_slug_taken');
    }
    if ($slug !== null && ($existing === null || !in_array($existing['status'], ['draft', 'coming_soon'], true))) {
        $e['title'] = t('author.err_course_live');
    }
    if ($e !== []) {
        return ['ok' => false, 'errors' => $e];
    }
    $title = json_encode(['en' => $v['title']], JSON_UNESCAPED_UNICODE);
    if ($slug === null) {
        $id = uuid7();
        db_exec("INSERT INTO en_cpd_courses (id, slug, title, category, audience, format, cpd_hours, modules_count, status, sort_order) VALUES (?, ?, ?, ?, ?, 'self_paced', ?, ?, 'draft', 999)",
            [$id, $v['slug'], $title, $v['category'], $v['audience'], $v['hours'], $v['modules']]);
    } else {
        $id = $existing['id'];
        db_exec('UPDATE en_cpd_courses SET title = ?, category = ?, audience = ?, cpd_hours = ?, modules_count = ? WHERE id = ?', [$title, $v['category'], $v['audience'], $v['hours'], $v['modules'], $id]);
    }
    audit('content.cpd_course_saved', 'user', $user['id'], 'cpd_course', $id, ['slug' => $v['slug']]);
    return ['ok' => true, 'slug' => $v['slug']];
}

/**
 * Earnings: sales of the author's eBooks (paid invoice lines) with their share, tutor-subject royalties, and payouts.
 * @return array{sales:list<array>, gross:int, share_bps:int, share:int, royalties:list<array>, payouts:list<array>}
 */
function author_earnings(array $user): array
{
    $bps = (int) config('payments.author_share_bps', 0);
    $sales = db_all("SELECT r.title, r.slug, COUNT(l.id) AS sold, COALESCE(SUM(l.amount_minor), 0) AS gross
                     FROM rs_items r LEFT JOIN bil_invoice_lines l ON l.item_type = 'resource' AND l.item_ref = r.slug
                       AND l.invoice_id IN (SELECT id FROM bil_invoices WHERE status = 'paid')
                     WHERE r.author_user_id = ? GROUP BY r.id, r.title, r.slug ORDER BY gross DESC", [$user['id']]);
    $gross = array_sum(array_map(fn ($s) => (int) $s['gross'], $sales));
    return ['sales' => $sales, 'gross' => $gross, 'share_bps' => $bps, 'share' => intdiv($gross * $bps, 10000),
            'royalties' => db_all('SELECT period, SUM(amount_minor) AS amount, SUM(learners) AS learners FROM en_royalty_lines WHERE tutor_user_id = ? GROUP BY period ORDER BY period DESC LIMIT 12', [$user['id']]),
            'payouts' => db_all('SELECT period, source_type, amount_minor, status, paid_at FROM en_payouts WHERE tutor_user_id = ? ORDER BY period DESC LIMIT 24', [$user['id']])];
}

// --- running a lab -------------------------------------------------------------------------------------------------

/** The question a lab asks, from its engine and settings. */
function cnt_lab_question(array $lab): string
{
    $c = $lab['config'];
    return match ($lab['engine']) {
        'fraction_bars' => t('labs.q_fraction', ['num' => $c['target_num'], 'den' => $c['target_den']]),
        'number_line' => t('labs.q_number_line', ['target' => $c['target']]),
        'graph_plot' => t('labs.q_graph', ['m' => $c['m'], 'c' => $c['c'], 'x' => 2]),
        'balance' => t('labs.q_balance', ['left' => $c['left']]),
        'circuit' => t($c['series'] ? 'labs.q_circuit_series' : 'labs.q_circuit_parallel', ['cells' => $c['cells'], 'bulbs' => $c['bulbs']]),
        default => '',
    };
}

/** Is the learner's answer right? $input: 'answer' (a number) or 'cells' (shaded fraction cells). */
function cnt_lab_check(array $lab, array $input): bool
{
    $c = $lab['config'];
    $num = fn (): ?float => is_numeric(str_replace(',', '.', trim((string) ($input['answer'] ?? '')))) ? (float) str_replace(',', '.', trim((string) $input['answer'])) : null;
    switch ($lab['engine']) {
        case 'fraction_bars':
            $shaded = count(array_unique(array_filter(array_map('intval', (array) ($input['cells'] ?? [])), fn ($i) => $i >= 0 && $i < $c['parts'])));
            return $shaded * $c['target_den'] === $c['target_num'] * $c['parts'];
        case 'number_line':
            return $num() !== null && (int) $num() === (int) $c['target'];
        case 'graph_plot':
            return $num() !== null && abs($num() - ($c['m'] * 2 + $c['c'])) < 0.001;
        case 'balance':
            return $num() !== null && abs($num() - $c['left']) < 0.001;
        case 'circuit':
            $volts = $c['cells'] * 1.5 / ($c['series'] ? max(1, $c['bulbs']) : 1);
            return $num() !== null && abs($num() - $volts) < 0.01;
    }
    return false;
}

/** Published studio lessons and questions per subject ("level/subject" => [lessons, questions]) for /author/levels. */
function cnt_studio_counts(): array
{
    $out = [];
    foreach (db_all("SELECT level_code, subject_code, SUM(kind = 'l') AS lessons, SUM(kind = 'i') AS items FROM (
                       SELECT level_code, subject_code, 'l' AS kind FROM cnt_lessons WHERE published_version IS NOT NULL AND status <> 'retired'
                       UNION ALL SELECT level_code, subject_code, 'i' FROM cnt_items WHERE published_version IS NOT NULL AND status <> 'retired') x GROUP BY level_code, subject_code") as $r) {
        $out[$r['level_code'] . '/' . $r['subject_code']] = [(int) $r['lessons'], (int) $r['items']];
    }
    return $out;
}
