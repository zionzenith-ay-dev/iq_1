<?php
/**
 * IQSkool — Unit tests for includes/examprep_functions.php: which subjects feed a mock, blueprints, question references,
 * question picking and readiness bands. No database needed (exam rows are passed in).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ExamprepFunctionsTest extends TestCase
{
    private const BECE = ['code' => 'bece', 'name' => 'BECE', 'level_code' => 'middle-school'];
    private const CE = ['code' => 'common-entrance', 'name' => 'Common Entrance (NCEE)', 'level_code' => 'elementary'];
    private const JAMB = ['code' => 'jamb-utme', 'name' => 'JAMB UTME (CBT)', 'level_code' => 'high-school'];

    public function test_mock_subjects_match_level_and_exam_name(): void
    {
        $this->assertSame(['basic-science', 'mathematics'], array_column(ep_mock_subjects(self::BECE), 'subject'));
        $this->assertSame(['english-language', 'mathematics'], array_column(ep_mock_subjects(self::CE), 'subject'), 'JSS Mathematics also names Common Entrance but is the wrong level');
        $this->assertSame([], ep_mock_subjects(self::JAMB), 'no High School subject has lessons yet');
    }

    public function test_blueprint(): void
    {
        $bp = ep_blueprint(self::BECE);
        $this->assertSame(20, $bp['items']);
        $this->assertSame(20, $bp['minutes'], 'one minute per question');
        $this->assertNull(ep_blueprint(self::JAMB));
    }

    public function test_picked_questions_are_real_and_unique(): void
    {
        $refs = ep_pick_items(ep_blueprint(self::CE));
        $this->assertCount(20, $refs);
        $this->assertSame($refs, array_values(array_unique($refs)));
        foreach ($refs as $ref) {
            $this->assertNotNull(ep_item($ref), $ref);
        }
    }

    public function test_item_references(): void
    {
        $t = sm_subject('middle-school', 'mathematics')['topics'][0];
        $it = ep_item('middle-school/mathematics/' . $t['code'] . '#2');
        $this->assertSame($t['practice'][2], $it['q']);
        $this->assertSame('Mathematics', $it['subject']['title']);
        $this->assertNull(ep_item('middle-school/mathematics/' . $t['code'] . '#99'));
        $this->assertNull(ep_item('../etc/passwd#0'));
    }

    public function test_readiness_bands(): void
    {
        $this->assertSame('ready', ep_readiness(75));
        $this->assertSame('nearly', ep_readiness(74));
        $this->assertSame('nearly', ep_readiness(50));
        $this->assertSame('not_yet', ep_readiness(49));
    }
}
