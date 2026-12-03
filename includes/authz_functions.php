<?php
/**
 * IQSkool — authorisation: can() answers "may this user do this?" in one place, in the order
 * role → relationship → entitlement → consent (docs/roles.md §4). Deny by default: unknown abilities are false.
 * require_role() (auth_functions.php) guards whole pages; can() guards objects and actions inside them;
 * authorize() turns a "no" into 404 (not related: don't reveal the object exists) or 403 (related, not allowed).
 *
 * Abilities ($ctx keys in brackets):
 *   role:<name>                       the user holds the role
 *   learner.view       [learner]      self, a linked guardian, or a tutor with an active booking (tutor needs consent)
 *   learner.manage     [learner]      a linked guardian (consent, devices, child sign-in)
 *   learner.pay        [learner]      a guardian, or the learner themself when 18+ (never a child session)
 *   report.share       [learner]      a guardian, or an 18+ learner (children never share)
 *   plan:<tier>        [learner]      learner.view + the learner's plan reaches the tier + consent
 *   studymate.topic    [learner, index, subject?] learner.view + Free taster (index 0, or first of a class group) or Pro+ + consent
 *   techkids.module    [learner, course, index]  learner.view + module 1 free, else the course tier + consent
 *   course:<slug>      —              the adult has active access to an EdNet course
 *   tutoring.session   [session]      the session's tutor, or the learner's guardian
 * Spec: docs/roles.md · docs/ARCHITECTURE.md §6 · docs/billing.md §1a
 */
declare(strict_types=1);

/** Learner profile by id (cached per request). */
function authz_profile(string $learnerId): ?array
{
    static $cache = [];
    if (!array_key_exists($learnerId, $cache)) {
        $cache[$learnerId] = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$learnerId]);
    }
    return $cache[$learnerId];
}

/** How the user relates to a learner: 'self', 'guardian', 'tutor' or null. */
function authz_relation(array $user, string $learnerId): ?string
{
    if (!empty($user['is_child'])) {
        return ($user['learner_id'] ?? null) === $learnerId ? 'self' : null;
    }
    $p = authz_profile($learnerId);
    if ($p === null) {
        return null;
    }
    if (($user['learner_id'] ?? null) === $learnerId || ($p['user_id'] !== null && $p['user_id'] === ($user['id'] ?? null))) {
        return 'self';
    }
    if (db_one('SELECT 1 AS x FROM prf_guardian_links WHERE learner_id = ? AND guardian_user_id = ?', [$learnerId, $user['id'] ?? '']) !== null) {
        return 'guardian';
    }
    if (db_one("SELECT 1 AS x FROM en_bookings WHERE learner_id = ? AND tutor_user_id = ? AND status = 'active'", [$learnerId, $user['id'] ?? '']) !== null) {
        return 'tutor';
    }
    if (db_one("SELECT 1 AS x FROM en_etutor_students WHERE learner_id = ? AND educator_user_id = ? AND status = 'active'", [$learnerId, $user['id'] ?? '']) !== null) {
        return 'tutor';   // an eTutor whose link the family used (docs/CLIENT_REQUIREMENTS.md FR-EN-15–17)
    }
    return null;
}

/** Is the learner an adult (18+), who consents for themself? */
function authz_is_adult(array $profile): bool
{
    return auth_age((int) $profile['birth_year'], (int) $profile['birth_month']) >= (int) config('auth.adult_age');
}

/** Does a minor have active guardian consent for this scope? Adults always do. */
function authz_has_consent(array $profile, string $scope = 'account'): bool
{
    if (authz_is_adult($profile)) {
        return true;
    }
    return consent_active((string) $profile['id'], $scope) !== null;
}

/** May $user do $ability? See the file header for abilities and context keys. */
function can(?array $user, string $ability, array $ctx = []): bool
{
    if ($user === null) {
        return false;
    }
    [$name, $arg] = array_pad(explode(':', $ability, 2), 2, null);

    // 1. Role
    if ($name === 'role') {
        return in_array((string) $arg, (array) ($user['roles'] ?? []), true);
    }
    if ($name === 'course') {
        return empty($user['is_child']) && $arg !== null && course_access_until((string) $user['id'], $arg) !== null;
    }
    if ($name === 'tutoring.session') {
        $s = $ctx['session'] ?? null;
        if (!is_array($s)) {
            return false;
        }
        $guardian = $s['guardian_user_id'] ?? (db_one('SELECT guardian_user_id FROM en_bookings WHERE id = ?', [$s['booking_id'] ?? ''])['guardian_user_id'] ?? null);
        return $s['tutor_user_id'] === $user['id'] || $guardian === $user['id'];
    }

    // 2. Relationship (every remaining ability is about one learner)
    $learnerId = (string) ($ctx['learner'] ?? '');
    $profile = $learnerId !== '' ? authz_profile($learnerId) : null;
    if ($profile === null) {
        return false;
    }
    $rel = authz_relation($user, $learnerId);
    switch ($name) {
        case 'learner.view':
            return $rel === 'self' || $rel === 'guardian' || ($rel === 'tutor' && authz_has_consent($profile));
        case 'learner.manage':
            return $rel === 'guardian' && empty($user['is_child']);
        case 'learner.pay':
        case 'report.share':
            return empty($user['is_child']) && ($rel === 'guardian' || ($rel === 'self' && authz_is_adult($profile)));
    }
    if ($rel !== 'self' && $rel !== 'guardian') {
        return false;
    }

    // 3. Entitlement, then 4. consent
    $index = (int) ($ctx['index'] ?? -1);
    $entitled = match ($name) {
        'plan' => $arg !== null && learner_has_tier($learnerId, $arg),
        'studymate.topic' => $index >= 0 && sm_can_open($profile, $index, is_array($ctx['subject'] ?? null) ? $ctx['subject'] : null),
        'techkids.module' => $index >= 0 && is_array($ctx['course'] ?? null) && techkids_can_open($profile, $ctx['course'], $index),
        default => false,
    };
    return $entitled && authz_has_consent($profile);
}

/** Stop with 404 when the user isn't related to the object, 403 when related but not allowed. */
function authorize(?array $user, string $ability, array $ctx = []): void
{
    if (can($user, $ability, $ctx)) {
        return;
    }
    $related = $user !== null && isset($ctx['learner']) && authz_relation($user, (string) $ctx['learner']) !== null;
    http_response_code($related ? 403 : 404);
    require IQS_ROOT . '/public/errors/' . ($related ? '403' : '404') . '.php';
    exit;
}
