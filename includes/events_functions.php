<?php
/**
 * IQSkool — domain events via the transactional outbox (sys_outbox). Call emit_event() inside db_tx().
 * The outbox relay (services/workers/outbox_relay.php) delivers events to listeners at least once.
 * Spec: docs/events/README.md
 */
declare(strict_types=1);

function emit_event(string $type, string $aggregateType, string $aggregateId, array $data, ?string $orgId = null, int $version = 1): string
{
    $id = uuid7();
    db_exec('INSERT INTO sys_outbox (id, aggregate_type, aggregate_id, event_type, event_version, payload, org_id, request_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, $aggregateType, $aggregateId, $type, $version, json_encode($data, JSON_UNESCAPED_UNICODE), $orgId, request_id()]);
    return $id;
}

/**
 * Listeners per event type (function names). Each must be safe to run twice (delivery is at least once). Outbound
 * webhooks are queued separately by scripts/webhooks-deliver.php from the same outbox.
 */
const EVENT_LISTENERS = [
    'cpd.completed' => ['listener_cpd_certificate_email'],
    'olympiad.results_published' => ['listener_olympiad_results'],
];

/**
 * Deliver pending outbox events (oldest first) to their listeners and mark them published. A listener that throws is
 * recorded in sys_jobs_failed and the event is still marked, so one bad event never blocks the queue.
 * @return int events processed
 */
function events_relay(int $limit = 100): int
{
    $n = 0;
    foreach (db_all('SELECT id, event_type, aggregate_type, aggregate_id, payload, org_id FROM sys_outbox WHERE is_pending = 1 ORDER BY occurred_at LIMIT ' . max(1, min(1000, $limit))) as $e) {
        $data = json_decode((string) $e['payload'], true) ?: [];
        foreach (EVENT_LISTENERS[$e['event_type']] ?? [] as $fn) {
            try {
                $fn($e, $data);
            } catch (Throwable $x) {
                db_exec("INSERT INTO sys_jobs_failed (id, queue, payload, error) VALUES (?, 'outbox', ?, ?)",
                    [uuid7(), json_encode(['event' => $e['id'], 'type' => $e['event_type'], 'listener' => $fn]), mb_substr($x->getMessage(), 0, 2000)]);
                app_log('error', 'event_listener_failed', ['event' => $e['event_type'], 'listener' => $fn, 'message' => $x->getMessage()]);
            }
        }
        db_exec('UPDATE sys_outbox SET published_at = UTC_TIMESTAMP(3) WHERE id = ? AND published_at IS NULL', [$e['id']]);
        $n++;
    }
    return $n;
}

/** cpd.completed: email the educator their certificate link (once per certificate). */
function listener_cpd_certificate_email(array $event, array $data): void
{
    $user = isset($data['educator_id']) ? auth_find_user((string) $data['educator_id']) : null;
    if ($user === null || empty($data['certificate'])) {
        return;
    }
    if (!notify_in_app('user', (string) $user['id'], 'certificates', t('cpd.n_certificate'), (string) (cpd_course((string) $data['slug'])['title'] ?? ''),
        '/certificate?code=' . $data['certificate'], 'cert:' . $data['certificate'])) {
        return;   // already told (the dedupe key makes the listener idempotent)
    }
    mail_send_template((string) $user['email'], 'certificate-issued', ['name' => $user['display_name'], 'course' => cpd_course((string) $data['slug'])['title'] ?? $data['slug'],
        'hours' => $data['hours'] ?? '', 'code' => $data['certificate'], 'url' => url('/certificate?code=' . rawurlencode((string) $data['certificate']))]);
}

/** olympiad.results_published: tell each guardian their child's result (in-app and email), once per child. */
function listener_olympiad_results(array $event, array $data): void
{
    $c = ol_contest((string) $event['aggregate_id']);
    if ($c === null) {
        return;
    }
    foreach (db_all('SELECT r.learner_id, r.score, r.rank_position, r.participants, r.award, r.certificate_code, p.display_name, g.guardian_user_id AS guardian_id
                     FROM ol_results r JOIN prf_learner_profiles p ON p.id = r.learner_id
                     JOIN prf_guardian_links g ON g.learner_id = r.learner_id WHERE r.contest_id = ?', [$c['id']]) as $r) {
        $guardian = auth_find_user((string) $r['guardian_id']);
        if ($guardian === null || !notify_in_app('user', (string) $guardian['id'], 'olympiad', t('olympiad.n_result', ['name' => $r['display_name'], 'contest' => $c['name']]),
            '', '/parent/child?id=' . $r['learner_id'], ol_result_notice_key((string) $c['id'], (string) $r['learner_id'], (string) $guardian['id']))) {
            continue;
        }
        mail_send_template((string) $guardian['email'], 'contest-result', ['name' => $guardian['display_name'], 'child' => $r['display_name'], 'contest' => $c['name'],
            'score' => rtrim(rtrim((string) $r['score'], '0'), '.'), 'rank' => $r['rank_position'], 'participants' => $r['participants'],
            'award' => $r['award'] ? t('olympiad.award_' . $r['award']) : '', 'url' => url('/parent/child?id=' . $r['learner_id'])]);
    }
}

/**
 * Run a worker: call $tick (returns how much it did) until stopped. Sleeps when idle, exits after $maxSeconds or on
 * SIGTERM/SIGINT so Supervisor restarts it with fresh code and memory, and logs failures without dying on the first
 * one. @return int exit code
 */
function worker_run(string $name, callable $tick, int $maxSeconds = 3600, int $idleSleep = 2): int
{
    $stop = false;
    if (function_exists('pcntl_async_signals')) {
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, function () use (&$stop): void {
            $stop = true;
        });
        pcntl_signal(SIGINT, function () use (&$stop): void {
            $stop = true;
        });
    }
    $until = time() + $maxSeconds;
    $errors = 0;
    app_log('info', 'worker_started', ['worker' => $name]);
    while (!$stop && time() < $until) {
        try {
            $did = (int) $tick();
            $errors = 0;
        } catch (Throwable $e) {
            $did = 0;
            $errors++;
            app_log('error', 'worker_tick_failed', ['worker' => $name, 'message' => $e->getMessage()]);
            if ($errors >= 10) {
                return 1;   // something is badly wrong (database down?): let Supervisor back off and restart
            }
        }
        if ($did === 0) {
            sleep($idleSleep * min(5, max(1, $errors)));
        }
    }
    app_log('info', 'worker_stopped', ['worker' => $name]);
    return 0;
}

/** Dedupe key for one result notice (contest, child, guardian), short enough for ntf_deliveries.dedupe_key (80). */
function ol_result_notice_key(string $contestId, string $learnerId, string $guardianId): string
{
    return 'olres:' . substr(hash('sha256', "$contestId|$learnerId|$guardianId"), 0, 40);
}
