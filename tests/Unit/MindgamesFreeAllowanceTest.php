<?php
/**
 * IQSkool — Unit tests for the free onboarding plan's MindGames allowance (PL-079, includes/mindgames_functions.php):
 * 5 plays a week in at most 2 of Chess, Sqrabble, IQ Ninja and IQ League; repeats of the same play count once; Pro and
 * above have no limit. Uses the demo seed (Ada is on Free, Tolu on Elite).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class MindgamesFreeAllowanceTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';
    private const ADA = 'a76c91a4-d21e-50cb-86f7-7015496d4949';

    protected function setUp(): void
    {
        if (!db_available() || authz_profile(self::ADA) === null) {
            $this->markTestSkipped('needs the database with demo seeds');
        }
        db_exec('DELETE FROM mg_free_plays WHERE learner_id = ?', [self::ADA]);
    }

    protected function tearDown(): void
    {
        if (db_available()) {
            db_exec('DELETE FROM mg_free_plays WHERE learner_id = ?', [self::ADA]);
        }
    }

    public function test_five_plays_in_two_games_a_week(): void
    {
        $ada = ['id' => self::ADA];
        $this->assertSame(5, mg_free_status($ada)['left']);
        $this->assertTrue(mg_free_use($ada, 'chess', 'chess:a'));
        $this->assertTrue(mg_free_use($ada, 'ninja', 'qm:w:1'));
        $this->assertTrue(mg_free_use($ada, 'ninja', 'qm:w:1'), 'the same round again counts once');
        $this->assertSame(3, mg_free_status($ada)['left']);
        $this->assertFalse(mg_free_use($ada, 'iqword', 'iqword:a'), 'a third game is refused');
        $this->assertSame(t('mindgames.free_two_games'), mg_free_refusal($ada));
        $this->assertTrue(mg_free_use($ada, 'chess', 'chess:b'));
        $this->assertTrue(mg_free_use($ada, 'ninja', 'qm:w:2'));
        $this->assertTrue(mg_free_use($ada, 'chess', 'chess:c'));
        $this->assertSame(0, mg_free_status($ada)['left']);
        $this->assertFalse(mg_free_use($ada, 'chess', 'chess:d'), 'a sixth play is refused');
        $this->assertSame(t('mindgames.free_out'), mg_free_refusal($ada));
        $this->assertTrue(mg_free_use($ada, 'chess', 'chess:a'), 'replaying a counted play is fine');
    }

    public function test_paid_plans_have_no_limit(): void
    {
        $this->assertNull(mg_free_status(['id' => self::TOLU]));
        $this->assertTrue(mg_free_use(['id' => self::TOLU], 'league', 'sprint:x'));
        $this->assertSame(0, (int) db_one('SELECT COUNT(*) AS n FROM mg_free_plays WHERE learner_id = ?', [self::TOLU])['n']);
    }
}
