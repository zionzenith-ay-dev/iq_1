<?php
/** IQSkool — Unit tests for includes/games/qlang_functions.php: decks, rounds rebuilt from a seed, stars. Step 3.3 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class QlangFunctionsTest extends TestCase
{
    public function test_decks(): void
    {
        $codes = array_column(ql_decks(), 'code');
        foreach (['en-phonics', 'fr-basics', 'yo-basics', 'ig-basics', 'ha-basics'] as $c) {
            $this->assertContains($c, $codes);
        }
        foreach (ql_decks() as $d) {
            $this->assertGreaterThanOrEqual(QL_ROUND, count($d['cards']), $d['code']);
            $this->assertSame(count($d['cards']), count(array_unique(array_column($d['cards'], 0))), "{$d['code']} fronts are unique");
            if (in_array($d['language'], ['yo', 'ig', 'ha'], true)) {
                $this->assertFalse($d['reviewed'], 'heritage-language decks stay drafts until a native speaker reviews them');
            }
        }
        $this->assertNotContains('en-spelling', array_column(ql_decks('little'), 'code'), 'spelling is for 8+');
    }

    public function test_rounds_are_rebuilt_from_the_seed(): void
    {
        $deck = ql_deck('fr-basics');
        $a = ql_round($deck, 1234);
        $this->assertSame($a, ql_round($deck, 1234));
        $this->assertCount(QL_ROUND, $a);
        foreach ($a as $q) {
            $this->assertContains($q['answer'], $q['options']);
            $this->assertCount(4, array_unique($q['options']));
        }
        $spell = ql_round(ql_deck('en-spelling'), 9);
        foreach ($spell as $q) {
            $this->assertCount(4, $q['options'], 'spelling uses its own wrong spellings');
        }
        $this->assertSame([3, 2, 1, 0], [ql_stars(8), ql_stars(6), ql_stars(4), ql_stars(3)]);
    }
}
