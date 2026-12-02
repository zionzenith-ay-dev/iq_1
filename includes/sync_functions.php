<?php
/**
 * IQSkool — offline learning (step 1.6). Content packs: one signed JSON bundle per StudyMate level and subject with the
 * lessons and practice, built by scripts/build-content-packs.php and cached by the service worker (public/sw.js) so a
 * learner can read and practise without data. Sync: answers made offline wait in the browser (offline-sync.js,
 * IndexedDB) and are sent in a batch when the connection returns; each practice set carries a client id, so a batch
 * sent twice is marked once (QA-08). The server always re-marks: the client never decides what is right.
 * Spec: docs/a0_dev.md step 1.6 · docs/API.md §8 · docs/qa-guide.md QA-08
 */
declare(strict_types=1);

const SYNC_MAX_ITEMS = 50;          // practice sets per batch
const SYNC_MAX_AGE_DAYS = 14;       // older offline answers are ignored (stale packs)
const PACK_DIR = 'storage/packs';

/** HMAC signature of a pack body (the app key never leaves the server; the client checks sha256 and the server signature on download). */
function pack_sign(string $json): string
{
    return hash_hmac('sha256', $json, (string) env('APP_KEY', 'local-dev-key'));
}

/**
 * The pack for one subject: published lessons and practice of topics that have content, with a version that changes
 * only when the content changes. Practice answers are included so learners get feedback offline; the server marks
 * again on sync. Returns null when the subject has no lessons.
 */
function pack_build_data(string $level, string $subject): ?array
{
    $s = sm_subject($level, $subject);
    if ($s === null) {
        return null;
    }
    $topics = [];
    foreach ($s['topics'] as $i => $t) {
        if (!sm_topic_has_content($t)) {
            continue;
        }
        $topics[] = ['index' => $i, 'code' => $t['code'], 'title' => $t['title'], 'summary' => $t['summary'] ?? '',
                     'lesson' => $t['lesson'] ?? [], 'practice' => array_map(fn ($q) => ['q' => $q['q'], 'options' => $q['options'], 'answer' => (int) $q['answer'],
                     'explain' => $q['explain'] ?? ''], $t['practice'] ?? [])];
    }
    if ($topics === []) {
        return null;
    }
    return ['format' => 1, 'level' => $level, 'subject' => $subject, 'title' => $s['title'] ?? $s['name'] ?? $subject, 'topics' => $topics];
}

/**
 * Build (or keep) the current pack for a subject. A new version is written only when the content hash changes.
 * @return array{status:string, version?:int, bytes?:int}  status: built | unchanged | empty
 */
function pack_build(string $level, string $subject): array
{
    $data = pack_build_data($level, $subject);
    if ($data === null) {
        return ['status' => 'empty'];
    }
    $body = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $sha = hash('sha256', (string) $body);
    $cur = db_one('SELECT version, sha256 FROM cnt_content_packs WHERE level_code = ? AND subject_code = ? AND is_current = 1', [$level, $subject]);
    if ($cur !== null && hash_equals((string) $cur['sha256'], $sha)) {
        return ['status' => 'unchanged', 'version' => (int) $cur['version']];
    }
    $version = (int) (db_one('SELECT MAX(version) AS v FROM cnt_content_packs WHERE level_code = ? AND subject_code = ?', [$level, $subject])['v'] ?? 0) + 1;
    $rel = trim((string) config('storage.local.packs', PACK_DIR), '/') . "/$level-$subject-v$version.json";
    $dir = storage_path('packs');
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
    file_put_contents(IQS_ROOT . '/' . $rel, $body);
    db_tx(function () use ($level, $subject, $version, $data, $body, $sha, $rel): void {
        db_exec('UPDATE cnt_content_packs SET is_current = 0 WHERE level_code = ? AND subject_code = ?', [$level, $subject]);
        db_exec('INSERT INTO cnt_content_packs (id, level_code, subject_code, version, topics, bytes, sha256, signature, path) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [uuid7(), $level, $subject, $version, count($data['topics']), strlen((string) $body), $sha, pack_sign((string) $body), $rel]);
    });
    return ['status' => 'built', 'version' => $version, 'bytes' => strlen((string) $body)];
}

/** Current packs a learner may download: subjects at their level (and any they have started), newest version only. */
function pack_list_for(array $profile): array
{
    $level = sm_level_for_band($profile['band'] ?? null);
    $started = array_unique(array_column(sm_progress_summary((string) $profile['id']), 'level'));
    $levels = array_values(array_unique(array_merge([$level], $started)));
    $in = implode(',', array_fill(0, count($levels), '?'));
    return db_all("SELECT level_code, subject_code, version, topics, bytes, sha256, signature, built_at FROM cnt_content_packs
                   WHERE is_current = 1 AND level_code IN ($in) ORDER BY level_code, subject_code", $levels);
}

/** One current pack's body, checked against its stored hash; null if missing or tampered with. */
function pack_body(string $level, string $subject): ?array
{
    $row = db_one('SELECT path, sha256, signature, version FROM cnt_content_packs WHERE level_code = ? AND subject_code = ? AND is_current = 1', [$level, $subject]);
    $file = $row ? IQS_ROOT . '/' . $row['path'] : '';
    if ($row === null || !is_file($file)) {
        return null;
    }
    $body = (string) file_get_contents($file);
    if (!hash_equals((string) $row['sha256'], hash('sha256', $body)) || !hash_equals((string) $row['signature'], pack_sign($body))) {
        app_log('error', 'content_pack_tampered', ['level' => $level, 'subject' => $subject]);
        return null;
    }
    return ['body' => $body, 'sha256' => $row['sha256'], 'version' => (int) $row['version']];
}

/**
 * Apply a batch of practice sets answered offline. Each item: client_id (8–40 chars [A-Za-z0-9_-]), level, subject,
 * topic, answers (list of option indexes), answered_at (ISO time). Items already applied (same client_id) are reported
 * as duplicates; locked topics, incomplete sets and answers older than SYNC_MAX_AGE_DAYS are rejected.
 * @return list<array{client_id:string, status:string, pct?:int, mastered?:bool, error?:string}>
 */
function sync_apply_batch(array $profile, array $items): array
{
    $out = [];
    foreach (array_slice($items, 0, SYNC_MAX_ITEMS) as $it) {
        $cid = (string) ($it['client_id'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_-]{8,40}$/', $cid)) {
            $out[] = ['client_id' => $cid, 'status' => 'rejected', 'error' => 'bad_client_id'];
            continue;
        }
        if (db_one('SELECT 1 AS x FROM sm_attempts WHERE learner_id = ? AND client_id = ? LIMIT 1', [$profile['id'], $cid]) !== null) {
            $out[] = ['client_id' => $cid, 'status' => 'duplicate'];
            continue;
        }
        $when = strtotime((string) ($it['answered_at'] ?? ''));
        if ($when === false || $when < time() - SYNC_MAX_AGE_DAYS * 86400 || $when > time() + 300) {
            $out[] = ['client_id' => $cid, 'status' => 'rejected', 'error' => 'stale'];
            continue;
        }
        $answers = array_map(fn ($a) => is_numeric($a) ? (string) (int) $a : '', array_values((array) ($it['answers'] ?? [])));
        $r = sm_submit_practice($profile, (string) ($it['level'] ?? ''), (string) ($it['subject'] ?? ''), (string) ($it['topic'] ?? ''), $answers, $cid);
        $out[] = $r['ok'] ? ['client_id' => $cid, 'status' => 'applied', 'pct' => $r['pct'], 'mastered' => $r['mastered']]
                          : ['client_id' => $cid, 'status' => 'rejected', 'error' => $r['error'] ?? 'not_allowed'];
    }
    return $out;
}
