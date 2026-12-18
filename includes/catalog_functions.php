<?php
/**
 * IQSkool — product catalogue and price book (cat_products, cat_prices). Prices always come from here.
 * Spec: docs/billing.md §1 · docs/DATABASE.md §5.4
 */
declare(strict_types=1);

/**
 * Active plans for a region with their prices, ordered for display.
 * @return list<array{code:string,name:string,kind:string,tier:?string,summary:string,features:array,min_learners:?int,max_learners:?int,prices:array}>
 */
function catalog_plans(string $region = 'NG', array $kinds = ['plan', 'bulk_plan', 'seat_license']): array
{
    $in = implode(',', array_fill(0, count($kinds), '?'));
    $rows = db_all(
        "SELECT p.code, p.name, p.kind, p.tier, p.summary, p.features, p.min_learners, p.max_learners,
                pr.id AS price_id, pr.amount_minor, pr.currency, pr.billing_interval, pr.interval_count, pr.unit, pr.discount_bps
           FROM cat_products p
           JOIN cat_prices pr ON pr.product_id = p.id AND pr.region_code = ? AND pr.level_code IS NULL
                AND pr.active_from <= UTC_TIMESTAMP() AND (pr.active_to IS NULL OR pr.active_to > UTC_TIMESTAMP())
          WHERE p.active = 1 AND p.kind IN ($in)
          ORDER BY p.sort_order, pr.interval_count",
        array_merge([$region], $kinds)
    );
    $plans = [];
    foreach ($rows as $r) {
        $code = $r['code'];
        $plans[$code] ??= ['code' => $code, 'name' => $r['name'], 'kind' => $r['kind'], 'tier' => $r['tier'],
            'summary' => $r['summary'], 'features' => json_decode($r['features'], true) ?: [],
            'min_learners' => $r['min_learners'], 'max_learners' => $r['max_learners'], 'prices' => []];
        $plans[$code]['prices'][] = [
            'price_id' => $r['price_id'], 'amount_minor' => (int) $r['amount_minor'], 'currency' => $r['currency'],
            'interval' => $r['billing_interval'], 'interval_count' => (int) $r['interval_count'], 'unit' => $r['unit'],
            'discount_bps' => (int) $r['discount_bps'],
            'monthly_equivalent_minor' => $r['billing_interval'] === 'month' ? intdiv((int) $r['amount_minor'], (int) $r['interval_count']) : null,
        ];
    }
    return array_values($plans);
}

/** The price row for an interval and count; falls back to the first price (null only when the plan has no prices). */
function catalog_price(array $plan, string $interval = 'month', int $count = 1): ?array
{
    foreach ($plan['prices'] as $p) {
        if ($p['interval'] === $interval && $p['interval_count'] === $count) {
            return $p;
        }
    }
    return $plan['prices'][0] ?? null;
}

/**
 * Catalogue for public pages. Reads the price book; when the database is down, not seeded or has no prices for the
 * region, falls back to the NG prices in the database, then to the built-in copy (config/price_book.php), so the
 * plan cards always show. Checkout never uses the fallback.
 */
function catalog_plans_safe(string $region = 'NG'): array
{
    if (db_available()) {
        try {
            $plans = catalog_plans($region);
            if ($plans === [] && $region !== 'NG') {
                $plans = catalog_plans('NG');
            }
            if ($plans !== []) {
                return $plans;
            }
            app_log('warning', 'catalog_empty', ['region' => $region]);
        } catch (Throwable $e) {
            app_log('error', 'catalog_unavailable', ['message' => $e->getMessage()]);
        }
    }
    return catalog_plans_fallback();
}

/**
 * The built-in price book (config/price_book.php) in the same shape as catalog_plans(); price_id is null.
 * @return list<array<string, mixed>>
 */
function catalog_plans_fallback(): array
{
    $book = (array) config('price_book');
    $plans = [];
    foreach ((array) ($book['products'] ?? []) as $p) {
        $prices = [];
        $price = fn (int $amount, string $interval, int $count, int $bps): array => [
            'price_id' => null, 'amount_minor' => $amount, 'currency' => (string) $book['currency'], 'interval' => $interval,
            'interval_count' => $count, 'unit' => $p['unit'], 'discount_bps' => $bps,
            'monthly_equivalent_minor' => $interval === 'month' ? intdiv($amount, $count) : null,
        ];
        if (isset($p['yearly'])) {
            $prices[] = $price((int) $p['yearly'], 'year', 1, 0);
        } elseif (isset($p['annual'])) {   // PL-083: a 12-month-only plan (Super)
            $prices[] = $price((int) $p['annual'], 'month', 12, 0);
        } elseif ((int) $p['monthly'] === 0) {
            $prices[] = $price(0, 'month', 1, 0);
        } else {
            foreach ((array) $book['terms'] as $months => $bps) {
                $prices[] = $price(intdiv((int) $p['monthly'] * (int) $months * (10000 - (int) $bps), 10000), 'month', (int) $months, (int) $bps);
            }
        }
        $plans[] = ['code' => $p['code'], 'name' => $p['name'], 'kind' => $p['kind'], 'tier' => $p['tier'], 'summary' => '',
            'features' => [], 'min_learners' => $p['min'], 'max_learners' => $p['max'], 'prices' => $prices];
    }
    return $plans;
}
