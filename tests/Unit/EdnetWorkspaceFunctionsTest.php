<?php
/**
 * IQSkool — Unit tests for includes/ednet_workspace_functions.php: terms and weeks; resource keys and visibility;
 * contribution checks; collections (owner only, limits); planner validation; gradebook scoping and CSV; comment drafts
 * and approval; the worksheet builder (seeded, bounded); practicum rules. Step 2.4
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class EdnetWorkspaceFunctionsTest extends TestCase
{
    private array $teacher;

    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
        $t = auth_find_user_by_email('teacher@demo.iqskool.com');
        $this->assertNotNull($t, 'demo data loaded');
        $this->teacher = $t + ['roles' => ['teacher']];
    }

    public function test_terms_and_weeks(): void
    {
        $this->assertSame('2026/27 T1', ws_term(gmmktime(12, 0, 0, 10, 1, 2026)));
        $this->assertSame('2026/27 T2', ws_term(gmmktime(12, 0, 0, 2, 1, 2027)));
        $this->assertSame('2026/27 T3', ws_term(gmmktime(12, 0, 0, 6, 1, 2027)));
        $this->assertSame('2026-11-16', ws_monday('2026-11-22'));
        $this->assertSame('2026-11-16', ws_monday('2026-11-16'));
    }

    public function test_resource_keys(): void
    {
        $ref = array_key_first(en_worksheets());
        $r = ws_resource($this->teacher, "worksheet:$ref");
        $this->assertSame('worksheet', $r['type'] ?? null);
        $this->assertNull(ws_resource($this->teacher, 'worksheet:nope/nope/nope'));
        $this->assertNull(ws_resource($this->teacher, 'res:not-a-uuid'));
        $this->assertNull(ws_resource($this->teacher, 'other:thing'));
    }

    public function test_contribution_validation(): void
    {
        $r = ws_contribute($this->teacher, ['kind' => 'video', 'title' => 'x', 'body' => 'short']);
        $this->assertFalse($r['ok']);
        $this->assertArrayHasKey('kind', $r['errors']);
        $this->assertArrayHasKey('title', $r['errors']);
        $this->assertArrayHasKey('body', $r['errors']);
        $this->assertArrayHasKey('licence', $r['errors']);
    }

    public function test_contributed_resource_hidden_from_others_until_published(): void
    {
        $r = ws_contribute($this->teacher, ['kind' => 'rubric', 'title' => 'Unit test rubric', 'body' => str_repeat('A clear criterion. ', 8), 'licence' => '1']);
        $this->assertTrue($r['ok']);
        $this->assertSame('in_review', ws_resource($this->teacher, 'res:' . $r['id'])['status'] ?? null);
        $other = auth_find_user_by_email('tutor@demo.iqskool.com');
        $this->assertNull(ws_resource($other, 'res:' . $r['id']));
        db_exec('DELETE FROM en_resources WHERE id = ?', [$r['id']]);
    }

    public function test_collections_owner_only(): void
    {
        $ref = array_key_first(en_worksheets());
        $r = ws_collection_save($this->teacher, ['action' => 'create', 'name' => 'Unit test set', 'key' => "worksheet:$ref"]);
        $this->assertTrue($r['ok']);
        $this->assertFalse(ws_collection_save($this->teacher, ['action' => 'create', 'name' => 'x'])['ok']);
        $other = auth_find_user_by_email('tutor@demo.iqskool.com');
        $this->assertFalse(ws_collection_save($other, ['action' => 'delete', 'id' => $r['id']])['ok']);
        $this->assertFalse(ws_collection_save($this->teacher, ['action' => 'add', 'id' => $r['id'], 'key' => 'worksheet:bad/bad/bad'])['ok']);
        $this->assertTrue(ws_collection_save($this->teacher, ['action' => 'remove', 'id' => $r['id'], 'key' => "worksheet:$ref"])['ok']);
        $mine = array_column(ws_collections($this->teacher['id']), 'items', 'id');
        $this->assertSame([], $mine[$r['id']]);
        $this->assertTrue(ws_collection_save($this->teacher, ['action' => 'delete', 'id' => $r['id']])['ok']);
    }

    public function test_planner_validation(): void
    {
        $r = ws_planner_save($this->teacher, ['lesson_date' => 'soon', 'period' => '0', 'subject' => 'x', 'class_id' => '00000000-0000-0000-0000-000000000000']);
        $this->assertFalse($r['ok']);
        $this->assertEqualsCanonicalizing(['lesson_date', 'period', 'subject', 'class_id'], array_keys($r['errors']));
        $this->assertTrue(ws_planner_save($this->teacher, ['lesson_date' => '2030-01-07', 'period' => '3', 'subject' => 'Unit test maths'])['ok']);
        $this->assertSame('Unit test maths', ws_week($this->teacher['id'], '2030-01-07')['2030-01-07'][3]['subject'] ?? null);
        ws_planner_save($this->teacher, ['lesson_date' => '2030-01-07', 'period' => '3', 'action' => 'delete']);
        $this->assertSame([], ws_week($this->teacher['id'], '2030-01-07')['2030-01-07']);
    }

    public function test_gradebook_scoped_and_csv(): void
    {
        $class = classes_for($this->teacher['id'])[0] ?? null;
        $this->assertNotNull($class);
        $book = ws_gradebook($this->teacher, $class['id']);
        $this->assertNotNull($book);
        $this->assertStringStartsWith('Learner,', ws_gradebook_csv($book));
        $tutor = auth_find_user_by_email('tutor@demo.iqskool.com');
        $this->assertNull(ws_gradebook($tutor, $class['id']));
    }

    public function test_comment_draft_and_save(): void
    {
        $class = classes_for($this->teacher['id'])[0];
        $learner = class_learners($class['id'])[0] ?? null;
        $this->assertNotNull($learner);
        $draft = ws_comment_draft($learner, [['completed_at' => '2026-11-01'], ['completed_at' => null]]);
        $this->assertStringContainsString((string) $learner['display_name'], $draft);
        $this->assertStringContainsString('1 of 2', $draft);
        $this->assertFalse(ws_comment_save($this->teacher, $class['id'], $learner['id'], '2099/00 T1', 'too short', true)['ok']);
        $this->assertTrue(ws_comment_save($this->teacher, $class['id'], $learner['id'], '2099/00 T1', 'A thoughtful learner who explains reasoning well.', true)['ok']);
        $row = db_one('SELECT final_text, approved_at FROM en_report_comments WHERE class_id = ? AND learner_id = ? AND term = ?', [$class['id'], $learner['id'], '2099/00 T1']);
        $this->assertNotNull($row['approved_at']);
        db_exec('DELETE FROM en_report_comments WHERE term = ?', ['2099/00 T1']);
    }

    public function test_worksheet_builder(): void
    {
        [$lv, $sj, $tp] = explode('/', (string) array_key_first(en_worksheets()));
        $this->assertFalse(ws_worksheet_build($this->teacher, ['level' => 'x', 'subject' => 'y'], false)['ok']);
        $this->assertFalse(ws_worksheet_build($this->teacher, ['level' => $lv, 'subject' => $sj, 'topics' => []], false)['ok']);
        $a = ws_worksheet_build($this->teacher, ['level' => $lv, 'subject' => $sj, 'topics' => [$tp], 'count' => 99, 'shuffle' => 1], false);
        $b = ws_worksheet_build($this->teacher, ['level' => $lv, 'subject' => $sj, 'topics' => [$tp], 'count' => 99, 'shuffle' => 1], false);
        $this->assertTrue($a['ok']);
        $this->assertLessThanOrEqual(30, count($a['sheet']['questions']));
        $this->assertSame(array_column($a['sheet']['questions'], 'ref'), array_column($b['sheet']['questions'], 'ref'), 'same choices, same paper');
    }

    public function test_practicum_requires_enrolment_and_length(): void
    {
        $this->assertFalse(ws_practicum_save($this->teacher, 'no-such-course', 0, str_repeat('x', 100))['ok']);
        $slug = array_key_first(cpd_catalog());
        $this->assertFalse(ws_practicum_save($this->teacher, $slug, 0, 'short')['ok']);
    }

    public function test_growth_shape(): void
    {
        $g = ws_growth($this->teacher['id']);
        foreach (['cpd_hours', 'cpd_year', 'cpd_recent', 'certificates', 'time_saved', 'time_by_tool', 'goals'] as $k) {
            $this->assertArrayHasKey($k, $g);
        }
    }
}
