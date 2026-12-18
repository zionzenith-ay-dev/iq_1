<?php
/**
 * IQSkool — Resource Hub: eBooks, eWorkbooks, software and ed-tools (IQSkool's own and affiliate partner picks).
 * Public catalogue reads now (step 0.6); library, reader, purchases and licences in step 2.7.
 * Rules: affiliate links are shown to signed-in adults only, always with a disclosure; learners see only
 * items in their library. Spec: docs/resource-hub.md
 */
declare(strict_types=1);

function rh_categories(): array
{
    return db_all('SELECT c.code, c.name, c.kind, c.summary,
                          (SELECT COUNT(*) FROM rs_items i WHERE i.category_code = c.code AND i.status IN (\'published\',\'coming_soon\')) AS items
                     FROM rs_categories c ORDER BY c.sort_order');
}

/** Items visible in the public catalogue (published or coming soon). */
function rh_items(?string $category = null, ?string $ownership = null): array
{
    $sql = "SELECT i.slug, i.title, i.summary, i.creator, i.category_code, c.name AS category_name, i.ownership, i.format,
                   i.min_age, i.max_age, i.audience, i.included_in_tier, i.price_minor, i.currency, i.status
              FROM rs_items i JOIN rs_categories c ON c.code = i.category_code
             WHERE i.status IN ('published','coming_soon')";
    $params = [];
    if ($category !== null && $category !== '') {
        $sql .= ' AND i.category_code = ?';
        $params[] = $category;
    }
    if (in_array($ownership, ['own', 'affiliate'], true)) {
        $sql .= ' AND i.ownership = ?';
        $params[] = $ownership;
    }
    return db_all($sql . ' ORDER BY c.sort_order, i.sort_order, i.title', $params);
}

function rh_item(string $slug): ?array
{
    return db_one("SELECT i.*, c.name AS category_name FROM rs_items i JOIN rs_categories c ON c.code = i.category_code
                    WHERE i.slug = ? AND i.status IN ('published','coming_soon')", [$slug]);
}

/** Affiliate links are never shown to learners or visitors (docs/resource-hub.md §4). */
function rh_can_see_affiliate_links(): bool
{
    $role = $_SESSION['role'] ?? null;
    return in_array($role, ['guardian', 'teacher', 'school_admin'], true);
}

/* ------------------------------------------------------------------------------------------------------------------
 * The learner's library and reader (step 2.7): items granted to them (purchase, school, guardian) until their end date,
 * plus IQSkool items their plan includes for their age. eBooks and eWorkbooks are read on /library/read from
 * content/resource-hub/<category>/<slug>/book.json; reading progress is saved per chapter. Children never see shopping
 * or affiliate items here (SG-09): only own items for learners.
 * ---------------------------------------------------------------------------------------------------------------- */

/** Book content for an item (chapters with paragraphs and "try it" questions), or null. */
function rh_book(array $item): ?array
{
    if (!preg_match('/^[a-z0-9-]{2,100}$/', (string) $item['slug']) || !preg_match('/^[a-z-]{2,30}$/', (string) $item['category_code'])) {
        return null;
    }
    $f = IQS_ROOT . '/content/resource-hub/' . $item['category_code'] . '/' . $item['slug'] . '/book.json';
    $d = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
    return is_array($d) && !empty($d['chapters']) ? $d : null;
}

/** Library items for a learner: granted ones first, then plan-included own items for their age. Each with progress. */
function rh_library(array $profile): array
{
    $age = learner_age($profile);
    $out = [];
    foreach (db_all("SELECT i.*, l.source, l.expires_at FROM rs_library_items l JOIN rs_items i ON i.id = l.item_id
                     WHERE l.learner_id = ? AND (l.expires_at IS NULL OR l.expires_at > UTC_TIMESTAMP(3)) AND i.status = 'published' AND i.ownership = 'own'
                     ORDER BY l.granted_at DESC", [$profile['id']]) as $r) {
        $out[$r['id']] = $r;
    }
    foreach (db_all("SELECT i.*, 'plan' AS source, NULL AS expires_at FROM rs_items i
                     WHERE i.status = 'published' AND i.ownership = 'own' AND i.audience = 'learner' AND i.included_in_tier IS NOT NULL
                       AND (i.min_age IS NULL OR i.min_age <= ?) AND (i.max_age IS NULL OR i.max_age >= ?) ORDER BY i.sort_order, i.title", [$age, $age]) as $r) {
        if (!isset($out[$r['id']]) && learner_has_tier($profile['id'], (string) $r['included_in_tier'])) {
            $out[$r['id']] = $r;
        }
    }
    $progress = $out === [] ? [] : array_column(db_all('SELECT item_id, percent, position, last_read_at FROM rs_reading_progress WHERE learner_id = ?', [$profile['id']]), null, 'item_id');
    foreach ($out as $id => &$r) {
        $r['progress'] = $progress[$id] ?? null;
        $r['kind'] = in_array($r['category_code'], ['ebooks', 'eworkbooks'], true) ? 'book' : 'tool';
        $r['readable'] = $r['kind'] === 'book' && rh_book($r) !== null;
    }
    return array_values($out);
}

/** One item from the learner's library by slug, or null (not in their library → not found). */
function rh_library_item(array $profile, string $slug): ?array
{
    foreach (rh_library($profile) as $item) {
        if ($item['slug'] === $slug) {
            return $item;
        }
    }
    return null;
}

/** Save reading progress when a chapter is opened (furthest chapter and percent). */
function rh_record_reading(array $profile, array $item, int $chapter, int $chapters): void
{
    $pct = (int) round(100 * ($chapter + 1) / max(1, $chapters));
    $before = db_one('SELECT percent FROM rs_reading_progress WHERE learner_id = ? AND item_id = ?', [$profile['id'], $item['id']]);
    db_exec('INSERT INTO rs_reading_progress (learner_id, item_id, org_id, position, percent, minutes_read, last_read_at) VALUES (?, ?, ?, ?, ?, 2, UTC_TIMESTAMP(3))
             ON DUPLICATE KEY UPDATE position = VALUES(position), percent = GREATEST(percent, VALUES(percent)), minutes_read = minutes_read + 2, last_read_at = VALUES(last_read_at)',
        [$profile['id'], $item['id'], $profile['org_id'], (string) $chapter, $pct]);
    if ($pct === 100 && ($before === null || (int) $before['percent'] < 100)) {
        learning_event($profile, 'library', 'completed', 'book', $item['slug'], true, null, 0, ['title' => $item['title']]);
    }
}

/**
 * A school gives an IQSkool item to every learner in one of its classes (step 2.7). Only own, published learner items
 * that are free or included in the school plan's tier; learners outside the item's ages are skipped. Grants already
 * held are kept. @return array{ok:bool, error?:string, granted?:int, skipped?:int}
 */
function rh_library_grant(array $user, string $orgId, string $slug, string $classId): array
{
    if (school_for_admin($user, $orgId) === null) {
        return ['ok' => false, 'error' => t('school.no_org')];
    }
    $item = db_one("SELECT id, title, min_age, max_age, included_in_tier, price_minor FROM rs_items WHERE slug = ? AND ownership = 'own' AND status = 'published' AND audience = 'learner'", [$slug]);
    $seatTier = (string) (json_decode((string) (billing_seat_price()['features'] ?? '{}'), true)['learner_tier'] ?? 'pro');
    if ($item === null || ($item['included_in_tier'] === null && (int) $item['price_minor'] > 0)
        || ($item['included_in_tier'] !== null && BILLING_TIER_RANK[$item['included_in_tier']] > BILLING_TIER_RANK[$seatTier])) {
        return ['ok' => false, 'error' => t('school.lg_err_item')];
    }
    if (db_one("SELECT id FROM cls_classes WHERE id = ? AND org_id = ? AND status = 'active'", [$classId, $orgId]) === null) {
        return ['ok' => false, 'error' => t('classroom.err_class')];
    }
    $granted = 0;
    $skipped = 0;
    foreach (class_learners($classId) as $l) {
        $age = learner_age($l);
        if ($age < (int) $item['min_age'] || $age > (int) $item['max_age']) {
            $skipped++;
            continue;
        }
        if (db_one('SELECT id FROM rs_library_items WHERE learner_id = ? AND item_id = ? AND (expires_at IS NULL OR expires_at > UTC_TIMESTAMP(3))', [$l['id'], $item['id']]) !== null) {
            continue;
        }
        db_exec("INSERT INTO rs_library_items (id, org_id, learner_id, item_id, source, granted_by) VALUES (?, ?, ?, ?, 'school', ?)", [uuid7(), $orgId, $l['id'], $item['id'], $user['id']]);
        $granted++;
    }
    audit('resourcehub.library_granted', 'user', $user['id'], 'rs_item', $item['id'], ['class' => $classId, 'granted' => $granted], $orgId);
    return ['ok' => true, 'granted' => $granted, 'skipped' => $skipped];
}

/**
 * IQSkool's own published resources (eBooks, eWorkbooks, Ed-tools, software, kits) for the Resources tab on /pricing
 * (PL-074): slug => [title, summary, category (code), category_name, format, audience, min_age, max_age, tier (or null),
 * price (one-off, kobo, or null)]. Partner (affiliate) items are never listed here: their links stay on item pages for adults.
 */
function rh_catalogue(): array
{
    $rows = db_all("SELECT i.slug, i.title, i.summary, i.category_code, c.name AS category_name, i.format, i.audience, i.min_age, i.max_age,
                           i.included_in_tier, i.price_minor
                    FROM rs_items i JOIN rs_categories c ON c.code = i.category_code
                    WHERE i.ownership = 'own' AND i.status = 'published' AND (i.currency IS NULL OR i.currency = 'NGN')
                      AND (i.included_in_tier IS NOT NULL OR (i.price_minor IS NOT NULL AND i.price_minor > 0))
                    ORDER BY c.sort_order, i.sort_order, i.title LIMIT 200");
    $out = [];
    foreach ($rows as $r) {
        $out[$r['slug']] = ['slug' => (string) $r['slug'], 'title' => (string) $r['title'], 'summary' => (string) $r['summary'], 'category' => (string) $r['category_code'],
            'category_name' => (string) $r['category_name'], 'format' => (string) $r['format'], 'audience' => (string) $r['audience'],
            'min_age' => (int) $r['min_age'], 'max_age' => (int) $r['max_age'], 'tier' => $r['included_in_tier'],
            'price' => $r['price_minor'] !== null && (int) $r['price_minor'] > 0 ? (int) $r['price_minor'] : null];
    }
    return $out;
}

/**
 * The resources that can be bought: one-off purchases (PL-074), yours to keep — no 3/6/12-month terms. slug => the
 * rh_catalogue() row with a price. `rs_items.price_minor` is the one-off price.
 */
function rh_paid_items(): array
{
    return array_filter(rh_catalogue(), fn (array $r): bool => $r['price'] !== null);
}
