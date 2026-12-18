<?php
/**
 * IQSkool — the built-in price book (config/price_book.php) must match the seeded one
 * (database/seeds/reference/price_book.sql), so the pricing cards shown while the database is unavailable never
 * disagree with what checkout charges. Runs without a database by reading the seed file. Only list prices are compared
 * (per-class-category rows with level_code, PL-080, are database-only).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PriceBookFallbackTest extends TestCase
{
    /** @return array<string, list<array{0:int,1:string,2:int}>> code => [[amount, interval, count], …] from the seed */
    private function seedPrices(): array
    {
        $sql = (string) file_get_contents(__DIR__ . '/../../database/seeds/reference/price_book.sql');
        preg_match_all("/INSERT INTO cat_products .*? VALUES \\('([0-9a-f-]{36})', '([a-z._]+)', '([a-z_]+)'/", $sql, $products, PREG_SET_ORDER);
        $codeById = [];
        foreach ($products as $p) {
            $codeById[$p[1]] = $p[2];
        }
        preg_match_all("/INSERT INTO cat_prices \\((?:(?!level_code)[^)])*\\) VALUES \\('[0-9a-f-]{36}', '([0-9a-f-]{36})', 'NG', 'NGN', (\\d+), '(month|year)', (\\d+),/", $sql, $prices, PREG_SET_ORDER);
        $out = [];
        foreach ($prices as $p) {
            $out[$codeById[$p[1]]][] = [(int) $p[2], $p[3], (int) $p[4]];
        }
        foreach ($out as &$list) {
            sort($list);
        }
        return $out;
    }

    public function test_fallback_prices_match_the_seed(): void
    {
        $seed = $this->seedPrices();
        $fallback = catalog_plans_fallback();
        $this->assertSame(array_keys($seed), array_column($fallback, 'code'), 'same plans in the same order');
        foreach ($fallback as $plan) {
            $mine = array_map(fn ($p) => [$p['amount_minor'], $p['interval'], $p['interval_count']], $plan['prices']);
            sort($mine);
            $this->assertSame($seed[$plan['code']], $mine, $plan['code'] . ' prices match the seed');
        }
    }

    public function test_public_catalogue_never_comes_back_empty(): void
    {
        $plans = array_column(catalog_plans_safe('ZZ'), null, 'code');
        foreach (['plan.free', 'plan.pro', 'plan.elite', 'plan.genius', 'bulk.family', 'bulk.family_plus', 'bulk.teacher_pro', 'seat.school'] as $code) {
            $this->assertArrayHasKey($code, $plans, "$code shows even for a region with no prices");
        }
        $pro = catalog_price($plans['plan.pro'], 'month', 3);
        $this->assertSame(1350000, $pro['amount_minor'] ?? null, 'Pro: 3 × ₦4,500');
    }
}
