<?php
/** IQSkool — Unit tests for includes/classroom_functions.php: join codes. */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class ClassroomFunctionsTest extends TestCase
{
    public function test_codes_are_forgiving_to_type(): void
    {
        $this->assertSame('QX7-4KD', class_code_normalise('qx7 4kd'));
        $this->assertSame('QX7-4KD', class_code_normalise('QX74KD'));
        $this->assertSame('QX7-4KD', class_code_normalise(' qx7-4kd '));
    }

    public function test_new_codes_avoid_look_alike_characters(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        for ($i = 0; $i < 20; $i++) {
            $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{3}-[A-HJ-NP-Z2-9]{3}$/', class_new_code());
        }
    }

    public function test_unknown_codes_find_no_class(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('database not available');
        }
        $this->assertNull(class_by_code('ZZZ-ZZZ'));
        $this->assertNull(class_by_code(''));
    }
    public function test_assignable_work_is_content_with_lessons(): void
    {
        $w = class_assignable();
        $this->assertArrayHasKey('elementary/mathematics/' . sm_subject('elementary', 'mathematics')['topics'][0]['code'], $w['studymate']);
        $this->assertArrayHasKey('python#0', $w['techkids']);
        foreach (array_keys($w['studymate']) as $ref) {
            [$level, $subject, $topic] = explode('/', $ref);
            [, $t] = sm_topic(sm_subject($level, $subject), $topic);
            $this->assertTrue(sm_topic_has_content($t), $ref);
        }
    }

    public function test_assignment_urls(): void
    {
        $this->assertSame('/learn/techkids/course?slug=python&m=2', class_assignment_url('techkids', 'python#2'));
        $this->assertSame(sm_url('practice', 'elementary', 'mathematics', 'time'), class_assignment_url('studymate', 'elementary/mathematics/time'));
    }
}
