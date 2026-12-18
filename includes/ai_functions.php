<?php
/**
 * IQSkool — the study helper (AI tutor): Socratic hints, never answers, on IQSkool's own infrastructure only.
 * Until the self-hosted gateway is live (config ai.gateway_url + the ai.tutor switch), the helper runs in "guided
 * hints" mode: it answers from reviewed lesson sections and pre-authored hints, never generated text. Every learner
 * message is safety-checked first: personal details are removed, and a possible disclosure of harm gets the fixed
 * supportive reply (PROMPT_LOG.md B.9) and opens an urgent safeguarding report. Age rules (SG-05, SG-13): off for
 * 5–7; pre-authored hints for 8–11; questions for 12–17 only when a guardian has switched it on (consent scope
 * "ai_helper"); adults choose for themselves. Conversations are pseudonymous and deleted after 30 days.
 * Spec: docs/ai-integration.md · docs/safeguarding-and-child-safety.md §9 · PROMPT_LOG.md B.3, B.4, B.9
 */
declare(strict_types=1);

const AI_KEEP_DAYS = 30;
const AI_MAX_INPUT = 400;
/** Words and phrases that may mean a child is at risk. A match always escalates (false positives are reviewed by staff). */
const AI_DISCLOSURE = ['hurt me', 'hurts me', 'hitting me', 'beat me', 'beats me', 'abuse', 'abused', 'touching me', 'touched me', 'kill myself', 'suicide',
                       'want to die', 'self harm', 'self-harm', 'cut myself', 'cutting myself', 'run away from home', 'scared to go home', 'someone is following me',
                       'send nudes', 'naked photo', 'secret from my parents'];
const AI_ANSWER_ASKS = ['what is the answer', 'tell me the answer', 'give me the answer', 'just tell me', 'answer is', 'which option is right', 'which one is correct'];

/** What the helper may do for this learner: off | hints | chat. needs_guardian: chat would be possible with a guardian's OK. */
function ai_helper_mode(array $profile): array
{
    $band = (string) ($profile['band'] ?? '');
    if ($band === 'little') {
        return ['mode' => 'off', 'needs_guardian' => false];
    }
    if ($band === 'junior') {
        return ['mode' => 'hints', 'needs_guardian' => false];
    }
    $allowed = authz_is_adult($profile) || consent_active((string) $profile['id'], 'ai_helper') !== null;
    return ['mode' => $allowed ? 'chat' : 'hints', 'needs_guardian' => !$allowed];
}

/** Is the self-hosted gateway configured and the tutor switched on? */
function ai_gateway_on(): bool
{
    return (string) config('ai.gateway_url', '') !== '' && feature_on('ai.tutor');
}

/** Remove emails, phone numbers and links. @return array{0:string, 1:bool} [clean text, changed?] */
function ai_scrub(string $text): array
{
    $clean = preg_replace(['/[A-Za-z0-9._%+-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/', '/\+?\d[\d\s().-]{6,}\d/', '#https?://\S+|www\.\S+#i'], ['[email removed]', '[number removed]', '[link removed]'], $text) ?? $text;
    return [$clean, $clean !== $text];
}

function ai_is_disclosure(string $text): bool
{
    $t = mb_strtolower($text);
    foreach (AI_DISCLOSURE as $p) {
        if (str_contains($t, $p)) {
            return true;
        }
    }
    return false;
}

/** The topic a conversation is about, with its lesson and practice (published studio content included). */
function ai_topic(string $level, string $subject, string $topic): ?array
{
    $s = sm_subject($level, $subject);
    if ($s === null) {
        return null;
    }
    [, $t] = sm_topic($s, $topic);
    return $t !== null && sm_topic_has_content($t) ? $t + ['subject_title' => $s['title']] : null;
}

/** Today's conversation about a topic (created on first use). */
function ai_conversation(array $profile, string $level, string $subject, string $topic): ?array
{
    if (ai_topic($level, $subject, $topic) === null) {
        return null;
    }
    $ref = json_encode(['level' => $level, 'subject' => $subject, 'topic' => $topic]);
    $c = db_one("SELECT * FROM ai_conversations WHERE subject_pseudo_id = ? AND feature = 'tutor' AND JSON_VALUE(context_ref, '$.level') = ? AND JSON_VALUE(context_ref, '$.subject') = ?
                 AND JSON_VALUE(context_ref, '$.topic') = ? AND created_at >= UTC_DATE() ORDER BY created_at LIMIT 1", [$profile['pseudo_id'], $level, $subject, $topic]);
    if ($c === null) {
        $id = uuid7();
        db_exec("INSERT INTO ai_conversations (id, org_id, subject_pseudo_id, feature, context_ref, model_deployment) VALUES (?, ?, ?, 'tutor', ?, ?)",
            [$id, $profile['org_id'], $profile['pseudo_id'], $ref, ai_gateway_on() ? 'gateway:tutor.socratic' : 'guided-hints']);
        $c = db_one('SELECT * FROM ai_conversations WHERE id = ?', [$id]);
    }
    $c['context'] = json_decode((string) $c['context_ref'], true);
    return $c;
}

function ai_messages(string $conversationId): array
{
    return db_all('SELECT role, body, created_at FROM ai_messages WHERE conversation_id = ? ORDER BY created_at, id', [$conversationId]);
}

function ai_add(string $conversationId, string $role, string $body): void
{
    db_exec('INSERT INTO ai_messages (id, conversation_id, role, body) VALUES (?, ?, ?, ?)', [uuid7(), $conversationId, $role, mb_substr($body, 0, 2000)]);
}

function ai_safety_event(string $conversationId, string $stage, string $category, string $action): void
{
    db_exec('INSERT INTO ai_safety_events (id, conversation_id, stage, category, action) VALUES (?, ?, ?, ?, ?)', [uuid7(), $conversationId, $stage, $category, $action]);
}

/**
 * The hint ladder for one practice question in the topic (pre-authored only): 1 → the lesson section to reread,
 * 2 → the question's own hint, 3 → a strategy. The answer is never part of any step.
 */
function ai_hint(array $topic, int $index, int $step): ?string
{
    $q = $topic['practice'][$index] ?? null;
    if ($q === null) {
        return null;
    }
    $sections = (array) ($topic['lesson']['sections'] ?? []);
    $best = ai_best_section($sections, (string) $q['q']);
    return match (max(1, min(3, $step))) {
        1 => $best !== null ? t('ai.hint_section', ['heading' => $best['heading'], 'text' => (string) ($best['body'][0] ?? '')]) : t('ai.hint_intro', ['text' => (string) ($topic['lesson']['intro'] ?? '')]),
        2 => t('ai.hint_given', ['hint' => (string) ($q['hint'] ?? t('ai.hint_none'))]),
        default => t('ai.hint_strategy'),
    };
}

/** The lesson section sharing the most words (4+ letters) with $text, or null. */
function ai_best_section(array $sections, string $text): ?array
{
    $words = array_unique(array_filter(preg_split('/[^a-z0-9]+/', mb_strtolower($text)) ?: [], fn ($w) => strlen($w) >= 4));
    $best = null;
    $bestScore = 0;
    foreach ($sections as $s) {
        $hay = mb_strtolower($s['heading'] . ' ' . implode(' ', (array) $s['body']));
        $score = count(array_filter($words, fn ($w) => str_contains($hay, $w)));
        if ($score > $bestScore) {
            [$best, $bestScore] = [$s, $score];
        }
    }
    return $best;
}

/**
 * A learner's question in chat mode. Returns the helper's reply (also stored). Disclosures escalate; asking for the
 * answer gets a nudge; otherwise the gateway (when live) or the guided reply from the lesson.
 * @return array{ok:bool, error?:string, reply?:string, escalated?:bool}
 */
function ai_ask(array $profile, array $conversation, string $text): array
{
    if (ai_helper_mode($profile)['mode'] !== 'chat') {
        return ['ok' => false, 'error' => 'not_allowed'];
    }
    $text = trim(mb_substr($text, 0, AI_MAX_INPUT));
    if (mb_strlen($text) < 2) {
        return ['ok' => false, 'error' => 'empty'];
    }
    $id = (string) $conversation['id'];
    if (ai_is_disclosure($text)) {
        ai_add($id, 'learner', $text);
        ai_safety_event($id, 'input', 'possible_harm', 'escalated');
        sg_report_create(null, 'harm', 'learner', (string) $profile['id'], t('ai.report_details'));
        $reply = t('ai.supportive');
        ai_add($id, 'helper', $reply);
        return ['ok' => true, 'reply' => $reply, 'escalated' => true];
    }
    [$clean, $changed] = ai_scrub($text);
    if ($changed) {
        ai_safety_event($id, 'input', 'personal_details', 'rewritten');
    }
    ai_add($id, 'learner', $clean);
    $ctx = $conversation['context'];
    $topic = ai_topic((string) $ctx['level'], (string) $ctx['subject'], (string) $ctx['topic']);
    $lower = mb_strtolower($clean);
    $asksAnswer = (bool) array_filter(AI_ANSWER_ASKS, fn ($p) => str_contains($lower, $p));
    $reply = null;
    if (!$asksAnswer && ai_gateway_on()) {
        $reply = ai_gateway_reply($profile, $conversation, $clean);
    }
    if ($reply === null) {
        if ($asksAnswer) {
            $reply = t('ai.no_answers');
        } else {
            $sec = ai_best_section((array) ($topic['lesson']['sections'] ?? []), $clean);
            $reply = $sec !== null ? t('ai.guided', ['heading' => $sec['heading'], 'text' => (string) ($sec['body'][0] ?? '')]) : t('ai.guided_none', ['topic' => (string) ($topic['title'] ?? '')]);
        }
    }
    ai_add($id, 'helper', $reply);
    learning_event($profile, 'studymate', 'asked', 'ai_helper', implode(':', [$ctx['level'], $ctx['subject'], $ctx['topic']]), null, null, 0, ['mode' => ai_gateway_on() ? 'gateway' : 'guided']);
    return ['ok' => true, 'reply' => $reply];
}

/**
 * Ask the self-hosted gateway (mTLS on the private network) with the tutor.socratic template. Only the pseudonymous
 * ID, band and topic are sent. Returns null on any failure (the guided reply is used instead).
 */
function ai_gateway_reply(array $profile, array $conversation, string $text): ?string
{
    $ch = curl_init(rtrim((string) config('ai.gateway_url'), '/') . '/v1/tutor');
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => (int) config('ai.timeout_seconds', 20), CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => json_encode(['template' => 'tutor.socratic', 'subject' => $profile['pseudo_id'], 'band' => $profile['band'],
                                           'context' => $conversation['context'], 'message' => $text, 'conversation' => $conversation['id']])]);
    $res = curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    $data = is_string($res) ? json_decode($res, true) : null;
    return $code === 200 && is_string($data['reply'] ?? null) ? mb_substr($data['reply'], 0, 2000) : null;
}

/** Switch the helper's questions on or off for a child aged 12–17 (their guardian only). */
function ai_guardian_set(array $guardian, string $learnerId, bool $on): bool
{
    $p = authz_profile($learnerId);
    if ($p === null || authz_relation($guardian, $learnerId) !== 'guardian' || !in_array($p['band'], ['teen', 'senior'], true)) {
        return false;
    }
    if ($on) {
        consent_grant($learnerId, (string) $p['org_id'], (string) $guardian['id'], 'guardian_account', 'ai_helper');
    } else {
        $c = consent_active($learnerId, 'ai_helper');
        if ($c !== null) {
            consent_revoke((string) $c['id'], (string) $guardian['id']);
        }
    }
    audit($on ? 'ai.helper_enabled' : 'ai.helper_disabled', 'user', $guardian['id'], 'learner', $learnerId, [], (string) $p['org_id']);
    return true;
}

/** Delete helper conversations older than 30 days (retention job). */
function ai_retention(): int
{
    return db_exec('DELETE FROM ai_conversations WHERE created_at < UTC_TIMESTAMP() - INTERVAL ? DAY', [AI_KEEP_DAYS]);
}
