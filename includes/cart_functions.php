<?php
/**
 * IQSkool — the cart (/cart). Visitors pick TechKids courses (premium add-ons, one fee per course) with "Select" on
 * /pricing, may add one StudyMate + MindGames plan (Pro, Elite or Genius), then pay everything in one checkout
 * (/checkout?type=cart). The cart lives in the session, so it works before sign-in; checkout asks who it is for.
 * PL-070: the cart also holds EdNet courses (3, 6 or 12 months, for the adult buying them), Resource Hub items
 * (3, 6 or 12 months, for a child or the buyer) and specialist sessions (an Ed-specialist's hourly programme: hours a
 * month × 1 or 3 months, for a child), each added from its own page. Children never shop (cart_can_shop()).
 * Spec: docs/billing.md §1b · Step 1.3
 */
declare(strict_types=1);

const CART_MAX_COURSES = 12;
/** Other things the cart can hold (PL-070): EdNet courses, Resource Hub items and specialist (mentoring) programmes. */
const CART_ITEM_KINDS = ['ednet', 'resource', 'specialist'];
const CART_MAX_ITEMS = 12;
/** Plans that can go in the cart: the single-learner plans and the Family plans (2 and 3–5 children). The School plan is quoted. */
const CART_PLANS = ['plan.pro', 'plan.elite', 'plan.genius', 'plan.super', 'bulk.family', 'bulk.family_plus'];
/** Cart plans that cover several children (checkout asks which children, and which child the TechKids courses are for). */
const CART_FAMILY_PLANS = ['bulk.family', 'bulk.family_plus'];
/** Student ages the pricing page's "Plan for" menu offers (PL-075). */
const CART_AGE_MIN = 4;
const CART_AGE_MAX = 19;

/**
 * The cart as stored in the session: ['courses' => [slug, …], 'plan' => code|null,
 * 'items' => [['kind' => ednet|resource|specialist, 'ref' => slug or offer id, 'months' => int, 'hours' => int|null], …]].
 */
function cart(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        if (!isset($_COOKIE[(string) config('security.session_name')])) {
            return ['courses' => [], 'plan' => null, 'items' => [], 'for' => ['level' => null, 'age' => null]];   // no session yet: an empty cart (and no session is started)
        }
        session_boot();
    }
    $c = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
    $courses = array_values(array_unique(array_filter((array) ($c['courses'] ?? []), 'is_string')));
    $plan = is_string($c['plan'] ?? null) && in_array($c['plan'], CART_PLANS, true) ? $c['plan'] : null;
    $items = [];
    foreach ((array) ($c['items'] ?? []) as $it) {
        if (is_array($it) && in_array($it['kind'] ?? null, CART_ITEM_KINDS, true) && is_string($it['ref'] ?? null)) {
            $items[$it['kind'] . ':' . $it['ref']] = ['kind' => $it['kind'], 'ref' => $it['ref'], 'months' => (int) ($it['months'] ?? 3),
                                                      'hours' => isset($it['hours']) ? (int) $it['hours'] : null];
        }
    }
    $for = (array) ($c['for'] ?? []);
    $age = isset($for['age']) && is_int($for['age']) && $for['age'] >= CART_AGE_MIN && $for['age'] <= CART_AGE_MAX ? $for['age'] : null;
    return ['courses' => $courses, 'plan' => $plan, 'items' => array_values($items), 'for' => ['level' => sm_level_param($for['level'] ?? null), 'age' => $age]];
}

function cart_save(array $cart): void
{
    session_boot();
    $_SESSION['cart'] = ['courses' => array_values($cart['courses']), 'plan' => $cart['plan'], 'items' => array_values($cart['items'] ?? []),
                         'for' => $cart['for'] ?? ['level' => null, 'age' => null]];
}

/** Number of things in the cart (courses, other items and the plan). */
function cart_count(): int
{
    $c = cart();
    return count($c['courses']) + count($c['items']) + ($c['plan'] !== null ? 1 : 0);
}

/** Whoever is browsing may shop: visitors and adults, never a child's session (children never see shopping). */
function cart_can_shop(): bool
{
    return empty(current_user()['is_child']);
}

/**
 * What one non-TechKids cart item is and costs, or null when it is not (or no longer) for sale with that term.
 * @return ?array{kind: string, ref: string, months: int, hours: ?int, title: string, url: string, amount: int, note: string}
 */
function cart_item_info(array $it): ?array
{
    $kind = (string) ($it['kind'] ?? '');
    $ref = (string) ($it['ref'] ?? '');
    $months = (int) ($it['months'] ?? 0);
    $hours = isset($it['hours']) ? (int) $it['hours'] : null;
    switch ($kind) {
        case 'ednet':
            $c = in_array($months, billing_terms(), true) ? cpd_course($ref) : null;
            $p = $c && $c['status'] === 'published' ? billing_price('course.' . $ref, $months) : null;
            return $p === null ? null : ['kind' => $kind, 'ref' => $ref, 'months' => $months, 'hours' => null, 'title' => (string) $c['title'],
                'url' => '/courses/course?slug=' . rawurlencode($ref), 'amount' => (int) $p['amount_minor'], 'note' => t('marketing.cart.term', ['months' => $months])];
        case 'resource':
            // One-off purchase (PL-074): no term; months is always 0.
            $r = rh_paid_items()[$ref] ?? null;
            return $r === null ? null : ['kind' => $kind, 'ref' => $ref, 'months' => 0, 'hours' => null, 'title' => $r['title'],
                'url' => '/resource-hub/item?slug=' . rawurlencode($ref), 'amount' => (int) $r['price'], 'note' => t('marketing.cart.one_off')];
        case 'specialist':
            $o = preg_match('/^[0-9a-f-]{36}$/', $ref) ? mentoring_offer($ref) : null;
            if ($o === null || $o['status'] !== 'open' || !mentoring_can_offer($o['tutor_user_id'])
                || !in_array($hours, (array) config('payments.mentoring_hours'), true) || !in_array($months, (array) config('payments.mentoring_months'), true)) {
                return null;
            }
            return ['kind' => $kind, 'ref' => $ref, 'months' => $months, 'hours' => $hours, 'title' => (string) $o['title'],
                'url' => '/ednet#specialists', 'amount' => (int) $o['hourly_rate_minor'] * $hours * $months,
                'note' => t($months === 1 ? 'marketing.cart.sessions_one' : 'marketing.cart.sessions', ['hours' => $hours, 'months' => $months])];
    }
    return null;
}

/** Add (or change the term of) an EdNet course, Resource Hub item or specialist programme. False when not for sale or full. */
function cart_add_item(string $kind, string $ref, int $months, ?int $hours = null): bool
{
    $it = ['kind' => $kind, 'ref' => $ref, 'months' => $kind === 'resource' ? 0 : $months, 'hours' => $kind === 'specialist' ? $hours : null];
    if (cart_item_info($it) === null) {
        return false;
    }
    $c = cart();
    $kept = array_values(array_filter($c['items'], fn ($x) => !($x['kind'] === $kind && $x['ref'] === $ref)));
    if (count($kept) >= CART_MAX_ITEMS) {
        return false;
    }
    $kept[] = $it;
    $c['items'] = $kept;
    cart_save($c);
    return true;
}

function cart_remove_item(string $kind, string $ref): void
{
    $c = cart();
    $c['items'] = array_values(array_filter($c['items'], fn ($x) => !($x['kind'] === $kind && $x['ref'] === $ref)));
    cart_save($c);
}

/** Whether checkout must ask which child the cart is for (TechKids courses, a single-learner plan or specialist sessions). */
function cart_needs_learner(array $cart): bool
{
    $single = ($cart['plan'] ?? null) !== null && !in_array($cart['plan'], CART_FAMILY_PLANS, true);
    return (array) ($cart['courses'] ?? []) !== [] || $single || in_array('specialist', array_column((array) ($cart['items'] ?? []), 'kind'), true);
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

/**
 * Choose the plan (null removes it). False for a plan that cannot go in the cart. $level and $age (PL-075) say who the
 * plan is for: the class category (elementary, middle-school, high-school, a-level) and the student's age; with only an
 * age, the category for that age is used. Checkout keeps the category on the child's profile (cart_apply_level()).
 */
function cart_set_plan(?string $code, ?string $level = null, ?int $age = null): bool
{
    if ($code !== null && !in_array($code, CART_PLANS, true)) {
        return false;
    }
    $c = cart();
    $c['plan'] = $code;
    $age = $age !== null && $age >= CART_AGE_MIN && $age <= CART_AGE_MAX ? $age : null;
    $level = sm_level_param($level) ?? ($age !== null ? sm_level_for_age($age) : null);
    if ($code === null) {
        $c['for'] = ['level' => null, 'age' => null];
    } elseif ($level !== null || $age !== null) {
        $c['for'] = ['level' => $level, 'age' => $age];
    }
    cart_save($c);
    return true;
}

/**
 * At checkout: the single-learner plan in the cart is for this child, so keep the class category chosen on /pricing on the
 * child's profile (their StudyMate then opens that category). Family plans cover several children of different ages,
 * so each child keeps their own category. Does nothing when no category was chosen.
 */
function cart_apply_level(array $cart, string $learnerId): void
{
    $level = $cart['for']['level'] ?? null;
    $plan = $cart['plan'] ?? null;
    if ($level !== null && $learnerId !== '' && is_string($plan) && !in_array($plan, CART_FAMILY_PLANS, true)) {
        sm_set_learner_level($learnerId, $level);
    }
}

/** "Elementary · age 8" for the cart and checkout, or '' when nothing was chosen. */
function cart_for_label(array $cart): string
{
    $level = $cart['for']['level'] ?? null;
    $age = $cart['for']['age'] ?? null;
    $parts = [];
    if ($level !== null) {
        $parts[] = t("etutor.level_$level");
    }
    if ($age !== null) {
        $parts[] = t('marketing.pricing.for.age_n', ['n' => $age]);
    }
    return implode(' · ', $parts);
}

function cart_clear(): void
{
    if (isset($_SESSION) && is_array($_SESSION)) {
        unset($_SESSION['cart']);
    }
}

/**
 * What the cart costs for a plan term of $months: courses (one-off fees), other items (each with its own term) and the plan (if any).
 * @return array{courses: list<array>, items: list<array>, plan: ?array, total: int}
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
    if ($c['plan'] !== null && !in_array($months, billing_plan_terms($c['plan']), true)) {
        $months = billing_plan_terms($c['plan'])[0];   // PL-083: an annual-only plan (Super) is priced for 12 months
    }
    if ($c['plan'] !== null && in_array($months, billing_terms(), true)) {
        $p = billing_price($c['plan'], $months, in_array($c['plan'], CART_FAMILY_PLANS, true) ? null : $c['for']['level']);   // PL-080: priced for the class category
        $plan = $p ? ['code' => $c['plan'], 'name' => (string) $p['name'], 'months' => $months, 'amount' => (int) $p['amount_minor']] : null;
    }
    $items = array_values(array_filter(array_map('cart_item_info', $c['items'])));
    $total = array_sum(array_column($courses, 'amount')) + array_sum(array_column($items, 'amount')) + (int) ($plan['amount'] ?? 0);
    return ['courses' => $courses, 'items' => $items, 'plan' => $plan, 'total' => $total];
}

/**
 * The cart's invoice lines (billing_quote type "cart"). $courseLearner gets the TechKids courses (courses the learner
 * already owns are refused). A single-learner plan is for $courseLearner too; a Family plan covers $planLearners
 * (between the plan's min and max children), like billing_quote type "plan". $planLearners is ignored otherwise.
 * Other items (PL-070): EdNet courses are for the buyer; Resource Hub items for $courseLearner, or the buyer when it is
 * ''; specialist sessions for $courseLearner (a waiting mentoring subscription is made for $user, so $user is needed).
 * @param list<string> $planLearners
 */
function cart_quote_lines(array $cart, string $courseLearner, int $months, array $planLearners = [], ?array $user = null): array
{
    $catalogue = cart_course_catalogue();
    $name = $courseLearner !== '' ? billing_learner_name($courseLearner) : '';
    $lines = [];
    $plan = $cart['plan'] ?? null;
    if (is_string($plan) && in_array($plan, CART_PLANS, true)) {
        $family = in_array($plan, CART_FAMILY_PLANS, true);
        $price = billing_price($plan, $months, $family ? null : ($cart['for']['level'] ?? null) ?? ($courseLearner !== '' ? billing_learner_level($courseLearner) : null));   // PL-080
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
    foreach ((array) ($cart['items'] ?? []) as $raw) {
        $it = cart_item_info((array) $raw);
        if ($it === null) {
            return ['error' => t('billing.not_for_sale')];
        }
        if ($it['kind'] === 'ednet') {
            $p = billing_price('course.' . $it['ref'], $it['months']);
            $lines[] = ['description' => t('billing.course_line', ['course' => $it['title'], 'months' => $it['months']]), 'price_id' => $p['price_id'] ?? null, 'quantity' => 1,
                        'unit' => $it['amount'], 'item_type' => 'course', 'item_ref' => $it['ref'], 'learner_id' => null, 'term_months' => $it['months']];
        } elseif ($it['kind'] === 'resource') {
            $lines[] = ['description' => t('billing.resource_line_once', ['item' => $it['title']]) . ($courseLearner !== '' ? ' — ' . $name : ''), 'price_id' => null,
                        'quantity' => 1, 'unit' => $it['amount'], 'item_type' => 'resource', 'item_ref' => $it['ref'], 'learner_id' => $courseLearner !== '' ? $courseLearner : null, 'term_months' => null];
        } else {
            if ($courseLearner === '' || $user === null) {
                return ['error' => t('billing.choose_learner')];
            }
            $sub = mentoring_subscribe($user, $it['ref'], $courseLearner, (int) $it['hours'], $it['months']);
            $line = $sub['ok'] ? mentoring_quote_line($user, (string) $sub['id']) : null;
            if ($line === null) {
                return ['error' => $sub['error'] ?? t('billing.not_for_sale')];
            }
            $lines[] = $line;
        }
    }
    return $lines === [] ? ['error' => t('billing.cart_empty')] : ['lines' => $lines];
}

// --- PL-084: the add-ons checklist on /pricing-v2 ---------------------------------------------------------------

/**
 * Everything that can go straight into the cart from the add-ons modal, grouped: TechKids courses (one-off fee),
 * EdNet courses (3-month access) and Resource Hub items (one-off). Each row: key ("course:<slug>", "ednet:<slug>" or
 * "resource:<slug>"), title, amount (minor units), note and whether it is already in the cart.
 * @return array<string, list<array{key:string, title:string, amount:int, note:string, in:bool}>>
 */
function cart_addon_lists(): array
{
    $c = cart();
    $inItems = array_map(fn ($x) => $x['kind'] . ':' . $x['ref'], $c['items']);
    $out = ['techkids' => [], 'ednet' => [], 'resource' => []];
    foreach (cart_course_catalogue() as $slug => $course) {
        $out['techkids'][] = ['key' => "course:$slug", 'title' => (string) $course['title'], 'amount' => (int) $course['fee_minor'],
            'note' => t('marketing.cart.one_off'), 'in' => in_array($slug, $c['courses'], true)];
    }
    foreach (cpd_price_list() as $slug => $course) {
        $out['ednet'][] = ['key' => "ednet:$slug", 'title' => $course['title'], 'amount' => (int) $course['prices'][3],
            'note' => t('marketing.cart.term', ['months' => 3]), 'in' => in_array("ednet:$slug", $inItems, true)];
    }
    foreach (rh_paid_items() as $slug => $r) {
        $out['resource'][] = ['key' => "resource:$slug", 'title' => (string) $r['title'], 'amount' => (int) $r['price'],
            'note' => t('marketing.cart.one_off'), 'in' => in_array("resource:$slug", $inItems, true)];
    }
    return $out;
}

/**
 * Bring the cart in line with the add-ons checklist: each key in $shown is added when it is in $picked and removed
 * when it is not. Keys are "course:<slug>", "ednet:<slug>" (3 months) or "resource:<slug>"; anything else is ignored.
 * @param list<string> $shown
 * @param list<string> $picked
 * @return array{added:int, removed:int, failed:int}
 */
function cart_sync_addons(array $shown, array $picked): array
{
    $r = ['added' => 0, 'removed' => 0, 'failed' => 0];
    $picked = array_flip(array_filter($picked, 'is_string'));
    foreach (array_unique(array_filter($shown, 'is_string')) as $key) {
        if (!preg_match('/^(course|ednet|resource):([a-z0-9-]{1,80})$/', $key, $m)) {
            continue;
        }
        [, $kind, $ref] = $m;
        $want = isset($picked[$key]);
        $c = cart();
        $has = $kind === 'course' ? in_array($ref, $c['courses'], true)
            : array_filter($c['items'], fn ($x) => $x['kind'] === $kind && $x['ref'] === $ref) !== [];
        if ($want === (bool) $has) {
            continue;
        }
        if (!$want) {
            $kind === 'course' ? cart_remove_course($ref) : cart_remove_item($kind, $ref);
            $r['removed']++;
            continue;
        }
        $ok = $kind === 'course' ? isset(cart_course_catalogue()[$ref]) && cart_add_course($ref) : cart_add_item($kind, $ref, $kind === 'ednet' ? 3 : 0);
        $r[$ok ? 'added' : 'failed']++;
    }
    return $r;
}
