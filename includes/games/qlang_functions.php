<?php
/**
 * IQSkool — Q-Lang: language decks (English phonics and spelling, French, Yoruba, Igbo, Hausa) practised as short
 * multiple-choice rounds checked on the server. Decks live in content/mindgames/qlang/decks.json; drafts awaiting
 * native-speaker review are labelled for learners. Progress uses mg_quest_progress ("qlang:<deck>"); stars: 8 of 8
 * right = 3, 6+ = 2, 4+ = 1. Speaking practice needs the self-hosted speech models (step 2.3) and is not offered yet.
 * Spec: content/mindgames/qlang/README.md
 */
declare(strict_types=1);

const QL_ROUND = 8;
const QL_STARS = [3 => 8, 2 => 6, 1 => 4];

function ql_decks(?string $band = null): array
{
    static $data = null;
    $data ??= json_decode((string) file_get_contents(IQS_ROOT . '/content/mindgames/qlang/decks.json'), true) ?: ['decks' => []];
    return array_values(array_filter($data['decks'], fn ($d) => $band === null || in_array($band, $d['bands'], true)));
}

function ql_deck(string $code): ?array
{
    foreach (ql_decks() as $d) {
        if ($d['code'] === $code) {
            return $d;
        }
    }
    return null;
}

/**
 * A round: QL_ROUND cards (or all, if fewer), each with four shuffled options. Deterministic for a seed, so the
 * server can rebuild it to check answers without storing it.
 * @return list<array{front:string, answer:string, options:list<string>}>
 */
function ql_round(array $deck, int $seed): array
{
    mt_srand($seed);
    $cards = $deck['cards'];
    for ($i = count($cards) - 1; $i > 0; $i--) {
        $j = mt_rand(0, $i);
        [$cards[$i], $cards[$j]] = [$cards[$j], $cards[$i]];
    }
    $backs = array_values(array_unique(array_column($deck['cards'], 1)));
    $round = [];
    foreach (array_slice($cards, 0, QL_ROUND) as $c) {
        $wrong = isset($c[2]) ? (array) $c[2] : array_values(array_filter($backs, fn ($b) => $b !== $c[1]));
        for ($i = count($wrong) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$wrong[$i], $wrong[$j]] = [$wrong[$j], $wrong[$i]];
        }
        $options = array_merge([$c[1]], array_slice($wrong, 0, 3));
        for ($i = count($options) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$options[$i], $options[$j]] = [$options[$j], $options[$i]];
        }
        $round[] = ['front' => $c[0], 'answer' => $c[1], 'options' => $options];
    }
    mt_srand();
    return $round;
}

function ql_stars(int $right): int
{
    foreach (QL_STARS as $stars => $need) {
        if ($right >= $need) {
            return $stars;
        }
    }
    return 0;
}

function ql_progress(array $profile): array
{
    $out = [];
    foreach (db_all("SELECT level_code, stars, best_score, attempts FROM mg_quest_progress WHERE learner_id = ? AND level_code LIKE 'qlang:%'", [$profile['id']]) as $r) {
        $out[substr($r['level_code'], 6)] = $r;
    }
    return $out;
}

/**
 * Check a round. $answers maps question index => chosen option text.
 * @return array{ok:bool, right?:int, total?:int, stars?:int, review?:list<array>}
 */
function ql_submit(array $profile, string $code, int $seed, array $answers): array
{
    $deck = ql_deck($code);
    if ($deck === null || !in_array((string) $profile['band'], $deck['bands'], true)) {
        return ['ok' => false];
    }
    $round = ql_round($deck, $seed);
    $right = 0;
    $review = [];
    foreach ($round as $i => $q) {
        $given = (string) ($answers[$i] ?? '');
        $ok = $given === $q['answer'];
        $right += $ok ? 1 : 0;
        $review[] = ['front' => $q['front'], 'answer' => $q['answer'], 'given' => $given, 'ok' => $ok];
    }
    $stars = ql_stars($right);
    db_exec('INSERT INTO mg_quest_progress (learner_id, level_code, org_id, stars, best_score, attempts, completed_at) VALUES (?, ?, ?, ?, ?, 1, ?)
             ON DUPLICATE KEY UPDATE stars = GREATEST(stars, VALUES(stars)), best_score = GREATEST(best_score, VALUES(best_score)), attempts = attempts + 1,
             completed_at = COALESCE(completed_at, VALUES(completed_at))',
        [$profile['id'], "qlang:$code", $profile['org_id'], $stars, $right, $stars > 0 ? gmdate('Y-m-d H:i:s') : null]);
    learning_event($profile, 'mindgames', 'completed', 'qlang_round', "qlang:$code", $stars > 0, $right / max(1, count($round)), 0, ['language' => $deck['language']]);
    return ['ok' => true, 'right' => $right, 'total' => count($round), 'stars' => $stars, 'review' => $review];
}
