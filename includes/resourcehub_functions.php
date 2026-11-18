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
