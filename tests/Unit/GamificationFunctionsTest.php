<?php
/**
 * IQSkool — Unit tests for includes/gamification_functions.php: XP rules, levels and the badge seed. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class GamificationFunctionsTest extends TestCase
{
    public function test_xp_rules(): void
    {
        $this->assertSame(10, gm_xp_for('studymate', 'completed', 'lesson', true));
        $this->assertSame(2, gm_xp_for('studymate', 'attempted', 'item', true));
        $this->assertSame(0, gm_xp_for('studymate', 'attempted', 'item', false), 'wrong answers earn nothing');
        $this->assertSame(0, gm_xp_for('studymate', 'attempted', 'item', null));
        $this->assertSame(50, gm_xp_for('studymate', 'mastered', 'topic', true));
        $this->assertSame(25, gm_xp_for('techkids', 'completed', 'assignment', true));
        $this->assertSame(0, gm_xp_for('studymate', 'viewed', 'page', true), 'unknown events earn nothing');
        foreach (array_keys(GM_XP_RULES) as $key) {
            $this->assertContains(explode('.', $key)[0], ['studymate', 'techkids', 'examprep', 'olympiad', 'mindgames', 'ednet', 'library'],
                "$key uses a module allowed by an_learning_events");
        }
    }

    public function test_levels(): void
    {
        $this->assertSame(['level' => 1, 'xp' => 0, 'from' => 0, 'to' => 100, 'pct' => 0], gm_level(0));
        $this->assertSame(1, gm_level(99)['level']);
        $this->assertSame(2, gm_level(100)['level']);
        $this->assertSame(50, gm_level(175)['pct'], 'halfway from 100 to 250');
        $top = gm_level(1000000);
        $this->assertSame(count(GM_LEVELS), $top['level']);
        $this->assertNull($top['to']);
        $this->assertSame(100, $top['pct']);
    }

    public function test_badge_seed_uses_known_metrics_and_icons(): void
    {
        $sql = (string) file_get_contents(IQS_ROOT . '/database/seeds/reference/badges.sql');
        preg_match_all("/VALUES \\('([a-z0-9-]+)', '[^']+', '[^']+', '([a-z-]+)', '([a-z]+)', (\\d+)/", $sql, $m, PREG_SET_ORDER);
        $this->assertGreaterThanOrEqual(10, count($m));
        $sprite = (string) file_get_contents(IQS_ROOT . '/public/assets/img/icons.svg');
        foreach ($m as [, $code, $icon, $metric, $threshold]) {
            $this->assertContains($metric, ['lessons', 'mastered', 'reviews', 'diagnostics', 'modules', 'courses', 'streak', 'xp', 'assignments'], $code);
            $this->assertStringContainsString('id="i-' . $icon . '"', $sprite, "$code icon exists");
            $this->assertGreaterThan(0, (int) $threshold);
        }
    }
}
