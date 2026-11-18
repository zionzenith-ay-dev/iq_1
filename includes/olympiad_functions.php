<?php
/**
 * IQSkool — Olympiad data (step 3.1). Built so far: read functions for reports (results, ranks, awards, certificates).
 * Still to build in 3.1: contests, registration, secure contest mode, marking, appeals, integrity review.
 * Spec: docs/ARCHITECTURE.md §8.4 · docs/DATABASE.md §5.9
 */
declare(strict_types=1);

/** Olympiad subject names. */
function olympiad_subjects(): array
{
    return ['MATH' => 'Mathematics', 'SCIENCE' => 'Science', 'INFORMATICS' => 'Informatics', 'LANGUAGE' => 'Language', 'CHESS' => 'Chess', 'GENERAL' => 'General knowledge'];
}

/** Published results for a learner since $since (UTC), newest first. */
function olympiad_results(string $learnerId, string $since): array
{
    return db_all("SELECT c.id AS contest_id, c.name, c.kind, c.subject, c.division, c.region_scope, c.starts_at, c.max_score,
                          r.score, r.rank_position, r.participants, r.award, r.rating_after, r.certificate_code
                   FROM ol_results r JOIN ol_contests c ON c.id = r.contest_id
                   WHERE r.learner_id = ? AND c.status = 'published' AND c.starts_at >= ? ORDER BY c.starts_at DESC", [$learnerId, $since]);
}

/** Look up a contest certificate by its public code (for /verify-certificate). */
function olympiad_certificate(string $code): ?array
{
    return db_one("SELECT r.certificate_code, r.score, r.rank_position, r.participants, r.award, c.name, c.subject, c.starts_at, c.max_score,
                          p.display_name
                   FROM ol_results r JOIN ol_contests c ON c.id = r.contest_id JOIN prf_learner_profiles p ON p.id = r.learner_id
                   WHERE r.certificate_code = ? AND c.status = 'published'", [$code]);
}
