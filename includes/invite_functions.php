<?php
/**
 * IQSkool — Invite links (PL-082). A signed-in adult picks which products to put first (StudyMate, MindGames,
 * TechKids, Resource Hub, EdNet) and gets a link to /invite that shows those products first. The link carries only
 * the product list: no name, no account id, nothing tracked. Pages: public/account/invite.php, public/invite.php.
 */
declare(strict_types=1);

/** The products an invite can put first, in the default order, with the page and icon for each. */
const INVITE_PRODUCTS = [
    'studymate' => ['/studymate', 'book'],
    'mindgames' => ['/mindgames', 'puzzle'],
    'techkids' => ['/techkids', 'code'],
    'resources' => ['/resource-hub', 'library'],
    'ednet' => ['/ednet', 'users'],
];

/**
 * Cleans a product list from a form (array) or a link (comma-separated): known keys only, no repeats, in the
 * order given. An empty or invalid list gives the default (StudyMate and MindGames).
 *
 * @param array<int|string, mixed>|string|null $raw
 * @return list<string>
 */
function invite_products(array|string|null $raw): array
{
    $list = is_array($raw) ? $raw : explode(',', (string) $raw);
    $out = [];
    foreach ($list as $k) {
        $k = strtolower(trim((string) $k));
        if (isset(INVITE_PRODUCTS[$k]) && !in_array($k, $out, true)) {
            $out[] = $k;
        }
    }
    return $out === [] ? ['studymate', 'mindgames'] : $out;
}

/**
 * All products for the invite page: the chosen ones first (marked priority), then the rest.
 *
 * @param list<string> $first
 * @return list<array{key: string, href: string, icon: string, priority: bool}>
 */
function invite_order(array $first): array
{
    $keys = array_merge($first, array_values(array_diff(array_keys(INVITE_PRODUCTS), $first)));
    return array_map(fn (string $k): array => ['key' => $k, 'href' => INVITE_PRODUCTS[$k][0], 'icon' => INVITE_PRODUCTS[$k][1], 'priority' => in_array($k, $first, true)], $keys);
}

/** The absolute invite link for a product list. */
function invite_url(array $products): string
{
    return url('/invite?for=' . implode(',', invite_products($products)));
}
