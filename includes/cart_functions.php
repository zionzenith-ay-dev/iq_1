<?php
/**
 * IQSkool — the cart (/cart). Visitors pick TechKids courses (premium add-ons, one fee per course) with "Select" on
 * /pricing, may add one StudyMate + MindGames plan (Pro, Elite or Genius), then pay everything in one checkout
 * (/checkout?type=cart). The cart lives in the session, so it works before sign-in; checkout asks who it is for.
 * Spec: docs/billing.md §1b · Step 1.3
 */
declare(strict_types=1);

const CART_MAX_COURSES = 12;
/** Plans that can go in the cart: the single-learner plans and the Family plans (2 and 3–5 children). The School plan is quoted. */
const CART_PLANS = ['plan.pro', 'plan.elite', 'plan.genius', 'bulk.family', 'bulk.family_plus'];
/** Cart plans that cover several children (checkout asks which children, and which child the TechKids courses are for). */
const CART_FAMILY_PLANS = ['bulk.family', 'bulk.family_plus'];

/** The cart as stored in the session: ['courses' => [slug, …], 'plan' => code|null]. */
function cart(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!isset($_COOKIE[(string) config('security.session_name')])) {
            return ['courses' => [], 'plan' => null];   // no session yet: an empty cart (and no session is started)
        }
        session_boot();
    }
    $c = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
    $courses = array_values(array_unique(array_filter((array) ($c['courses'] ?? []), 'is_string')));
    $plan = is_string($c['plan'] ?? null) && in_array($c['plan'], CART_PLANS, true) ? $c['plan'] : null;
    return ['courses' => $courses, 'plan' => $plan];
}

function cart_save(array $cart): void
{
    session_boot();
    $_SESSION['cart'] = ['courses' => array_values($cart['courses']), 'plan' => $cart['plan']];
}

/** Number of things in the cart (courses plus the plan). */
function cart_count(): int
{
    $c = cart();
    return count($c['courses']) + ($c['plan'] !== null ? 1 : 0);
}

/** Published TechKids courses that have a fee, keyed by slug. */
function cart_course_catalogue(): array
{
    static $all = null;
    if ($all === null) {
        $all = [];
        foreach (techkids_courses() as $c) {
            if (is_numeric($c['fee_minor'] ?? null) && (int) $c['fee_minor'] > 0) {
                $all[$c['slug']] = $c;
            }
        }
    }
    return $all;
}

/** Add a course. False when it is not for sale or the cart is full. */
function cart_add_course(string $slug): bool
{
    $c = cart();
    if (!isset(cart_course_catalogue()[$slug])) {
        return false;
    }
    if (!in_array($slug, $c['courses'], true)) {
        if (count($c['courses']) >= CART_MAX_COURSES) {
            return false;
        }
        $c['courses'][] = $slug;
    }
    cart_save($c);
    return true;
}

function cart_remove_course(string $slug): void
{
    $c = cart();
    $c['courses'] = array_values(array_filter($c['courses'], fn ($s) => $s !== $slug));
    cart_save($c);
}

/** Choose the plan (null removes it). False for a plan that cannot go in the cart. */
function cart_set_plan(?string $code): bool
{
    if ($code !== null && !in_array($code, CART_PLANS, true)) {
        return false;
    }
    $c = cart();
    $c['plan'] = $code;
    cart_save($c);
    return true;
}

function cart_clear(): void
{
    if (isset($_SESSION) && is_array($_SESSION)) {
        unset($_SESSION['cart']);
    }
}

/**
 * What the cart costs for a plan term of $months: courses (one-off fees) and the plan (if any).
 * @return array{courses: list<array>, plan: ?array, total: int}
 */
function cart_summary(int $months = 3): array
{
    $c = cart();
    $catalogue = cart_course_catalogue();
    $courses = [];
    foreach ($c['courses'] as $slug) {
        if (isset($catalogue[$slug])) {
            $courses[] = $catalogue[$slug] + ['amount' => (int) $catalogue[$slug]['fee_minor']];
        }
    }
    $plan = null;
    if ($c['plan'] !== null && in_array($months, billing_terms(), true)) {
        $p = billing_price($c['plan'], $months);
        $plan = $p ? ['code' => $c['plan'], 'name' => (string) $p['name'], 'months' => $months, 'amount' => (int) $p['amount_minor']] : null;
    }
    $total = array_sum(array_column($courses, 'amount')) + (int) ($plan['amount'] ?? 0);
    return ['courses' => $courses, 'plan' => $plan, 'total' => $total];
}

/**
 * The cart's invoice lines (billing_quote type "cart"). $courseLearner gets the TechKids courses (courses the learner
 * already owns are refused). A single-learner plan is for $courseLearner too; a Family plan covers $planLearners
 * (between the plan's min and max children), like billing_quote type "plan". $planLearners is ignored otherwise.
 * @param list<string> $planLearners
 */
function cart_quote_lines(array $cart, string $courseLearner, int $months, array $planLearners = []): array
{
    $catalogue = cart_course_catalogue();
    $name = $courseLearner !== '' ? billing_learner_name($courseLearner) : '';
    $lines = [];
    $plan = $cart['plan'] ?? null;
    if (is_string($plan) && in_array($plan, CART_PLANS, true)) {
        $price = billing_price($plan, $months);
        if ($price === null) {
            return ['error' => t('billing.not_for_sale')];
        }
        $title = t('billing.plan_line', ['plan' => $price['name'], 'months' => $months]);
        if (in_array($plan, CART_FAMILY_PLANS, true)) {
            $min = (int) ($price['min_learners'] ?? 2);
            $max = (int) ($price['max_learners'] ?? 5);
            $planLearners = array_values(array_unique($planLearners));
            if (count($planLearners) < $min || count($planLearners) > $max) {
                return ['error' => t('billing.bulk_children', ['min' => $min, 'max' => $max])];
            }
            $lines[] = ['description' => $title, 'price_id' => $price['price_id'], 'quantity' => 1, 'unit' => (int) $price['amount_minor'],
                        'item_type' => 'plan', 'item_ref' => $plan, 'learner_id' => null, 'term_months' => $months];
            foreach ($planLearners as $lid) {
                $lines[] = ['description' => t('billing.covers', ['name' => billing_learner_name($lid)]), 'price_id' => $price['price_id'], 'quantity' => 1, 'unit' => 0,
                            'item_type' => 'plan', 'item_ref' => $plan, 'learner_id' => $lid, 'term_months' => $months];
            }
        } else {
            if ($courseLearner === '') {
                return ['error' => t('billing.choose_learner')];
            }
            $lines[] = ['description' => $title . ' — ' . $name, 'price_id' => $price['price_id'],
                        'quantity' => 1, 'unit' => (int) $price['amount_minor'], 'item_type' => 'plan', 'item_ref' => $plan, 'learner_id' => $courseLearner, 'term_months' => $months];
        }
    }
    foreach ((array) ($cart['courses'] ?? []) as $slug) {
        $course = is_string($slug) ? ($catalogue[$slug] ?? null) : null;
        if ($course === null) {
            return ['error' => t('billing.not_for_sale')];
        }
        if ($courseLearner === '') {
            return ['error' => t('billing.choose_course_learner')];
        }
        if (techkids_owned($courseLearner, $slug)) {
            return ['error' => t('billing.course_owned', ['course' => $course['title'], 'name' => $name])];
        }
        $lines[] = ['description' => t('billing.techkids_line', ['course' => $course['title']]) . ' — ' . $name, 'price_id' => null, 'quantity' => 1,
                    'unit' => (int) $course['fee_minor'], 'item_type' => 'techkids', 'item_ref' => $slug, 'learner_id' => $courseLearner, 'term_months' => null];
    }
    return $lines === [] ? ['error' => t('billing.cart_empty')] : ['lines' => $lines];
}
