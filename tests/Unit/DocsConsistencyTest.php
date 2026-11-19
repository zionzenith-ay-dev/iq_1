<?php
/**
 * IQSkool — docs must not drift from the sources they summarise (efficiency-and-qa.md D-07, D-08).
 * Prices: every doc that states a plan price must match database/seeds/reference/price_book.sql.
 * Courses: the TechKids course count stated in docs matches content/techkids/. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class DocsConsistencyTest extends TestCase
{
    /** Monthly price (₦, formatted) per plan code from the price book seed. */
    private function monthlyPrices(): array
    {
        $sql = (string) file_get_contents(IQS_ROOT . '/database/seeds/reference/price_book.sql');
        $ids = [];
        preg_match_all("/INSERT INTO cat_products \\(id, code[^)]*\\) VALUES \\('([0-9a-f-]+)', '([a-z._]+)'/", $sql, $m, PREG_SET_ORDER);
        foreach ($m as [, $id, $code]) {
            $ids[$id] = $code;
        }
        $out = [];
        preg_match_all("/INSERT INTO cat_prices \\([^)]*\\) VALUES \\('[0-9a-f-]+', '([0-9a-f-]+)', 'NG', 'NGN', (\\d+), 'month', 1\\b/", $sql, $p, PREG_SET_ORDER);
        foreach ($p as [, $pid, $amount]) {
            if (isset($ids[$pid])) {
                $out[$ids[$pid]] = format_money((int) $amount);
            }
        }
        return $out;
    }

    public function test_price_book_has_the_plans(): void
    {
        $prices = $this->monthlyPrices();
        foreach (['plan.pro', 'plan.elite', 'plan.genius', 'bulk.family', 'bulk.family_plus'] as $code) {
            $this->assertArrayHasKey($code, $prices, "$code monthly price in price_book.sql");
        }
    }

    public function test_docs_quote_the_price_book(): void
    {
        $prices = $this->monthlyPrices();
        $docs = ['README.md', 'docs/billing.md', 'docs/business-plan.md', 'docs/user-guide.md', 'docs/a0_dev.md', 'docs/decisions/ADR-017-price-book.md'];
        foreach ($docs as $doc) {
            $text = (string) file_get_contents(IQS_ROOT . '/' . $doc);
            foreach (['plan.pro', 'plan.elite', 'plan.genius'] as $code) {
                $this->assertStringContainsString($prices[$code], $text, "$doc states the {$code} price from the price book");
            }
        }
    }

    public function test_techkids_course_count_in_docs(): void
    {
        $n = count(glob(IQS_ROOT . '/content/techkids/*/README.md') ?: []);
        foreach (['README.md', 'docs/a0_dev.md', 'docs/local-setup.md', 'docs/system-design.md', 'docs/ARCHITECTURE.md', 'docs/product-brief.md'] as $doc) {
            preg_match_all('/\b(\d+) TechKids courses\b/', (string) file_get_contents(IQS_ROOT . '/' . $doc), $m);
            foreach ($m[1] as $stated) {
                $this->assertSame($n, (int) $stated, "$doc says $stated TechKids courses; content/techkids/ has $n");
            }
        }
    }
}
