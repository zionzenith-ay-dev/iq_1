<?php
/**
 * IQSkool — Unit tests for My Studybox (PL-080, includes/studybox_functions.php): study modes per category, planner
 * items with reminders and the weekly tracker, diary targets, Capacity Builder progress, and the pre-moderated Study
 * Forum (contact details refused, held until a moderator approves, then visible to classmates). Uses the demo seed (Tolu).
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class StudyboxTest extends TestCase
{
    private const TOLU = '2461c84f-ba83-566a-882b-0a9db2d7a100';
    private array $profile = [];

    protected function setUp(): void
    {
        if (!db_available() || ($p = db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [self::TOLU])) === null) {
            $this->markTestSkipped('needs the database with the demo seed');
        }
        $this->profile = $p;
        $this->clean();
    }

    protected function tearDown(): void
    {
        if ($this->profile !== []) {
            $this->clean();
        }
    }

    private function clean(): void
    {
        $id = self::TOLU;
        db_exec("DELETE q FROM sg_moderation_queue q JOIN sm_forum_posts f ON f.id = q.content_id WHERE f.learner_id = ? AND q.content_type = 'study_forum'", [$id]);
        db_exec('DELETE FROM sm_forum_posts WHERE learner_id = ? AND parent_id IS NOT NULL', [$id]);
        foreach (['sm_forum_posts', 'sm_planner_items', 'sm_diary_entries', 'sm_capacity_items'] as $t) {
            db_exec("DELETE FROM $t WHERE learner_id = ?", [$id]);
        }
    }

    public function testModesSuitEachCategory(): void
    {
        $this->assertContains('play', sb_modes('elementary'));
        $this->assertNotContains('cognitive', sb_modes('elementary'));
        $this->assertContains('cognitive', sb_modes('high-school'));
        $this->assertContains('associative', sb_modes('a-level'));
    }

    public function testPlannerRemindersAndTracker(): void
    {
        $today = gmdate('Y-m-d');
        $monday = date('Y-m-d', strtotime('monday this week', strtotime($today)));
        $this->assertFalse(sb_plan_add($this->profile, 'high-school', ['title' => 'x', 'mode' => 'formal', 'date' => $today])['ok']);
        $this->assertFalse(sb_plan_add($this->profile, 'high-school', ['title' => 'Play time', 'mode' => 'play', 'date' => $today])['ok'], 'Elementary mode refused');
        $this->assertTrue(sb_plan_add($this->profile, 'high-school', ['title' => 'Past questions', 'mode' => 'cognitive', 'date' => $today, 'time' => '18:00', 'minutes' => 40, 'remind' => '30'])['ok']);
        $this->assertTrue(sb_plan_add($this->profile, 'high-school', ['title' => 'Mind map', 'mode' => 'associative', 'date' => $today, 'minutes' => 20])['ok']);
        $items = sb_planner(self::TOLU, $monday, 7);
        $this->assertCount(2, $items);
        $withReminder = array_values(array_filter($items, fn ($i) => $i['remind_at'] !== null));
        $this->assertSame("$today 17:30:00", substr((string) $withReminder[0]['remind_at'], 0, 19));
        sb_plan_set($this->profile, $withReminder[0]['id'], 'done');
        $tr = sb_tracker(self::TOLU, 'high-school', $monday);
        $this->assertSame(60, $tr['planned']);
        $this->assertSame(40, $tr['done']);
        $this->assertSame(67, $tr['pct']);
        $this->assertSame(['planned' => 40, 'done' => 40], $tr['modes']['cognitive']);
        $this->assertSame(1, sb_counts(self::TOLU)['today']);
    }

    public function testDiaryAndCapacity(): void
    {
        $this->assertFalse(sb_diary_add($this->profile, ['kind' => 'wish', 'body' => 'Something'])['ok']);
        $this->assertTrue(sb_diary_add($this->profile, ['kind' => 'target', 'body' => 'Score 80% in the Physics mock'])['ok']);
        $entry = sb_diary(self::TOLU, 'target')[0];
        $this->assertSame(1, sb_counts(self::TOLU)['targets']);
        sb_diary_achieve($this->profile, $entry['id'], true);
        $this->assertSame(0, sb_counts(self::TOLU)['targets']);

        $this->assertTrue(sb_capacity_add($this->profile, ['kind' => 'skill', 'title' => 'Public speaking', 'next_step' => 'Join the debate club'])['ok']);
        $item = sb_capacity(self::TOLU)['skill'][0];
        sb_capacity_update($this->profile, $item['id'], 140, 'Give a talk');
        $item = sb_capacity(self::TOLU)['skill'][0];
        $this->assertSame(100, (int) $item['progress_pct']);
        $this->assertSame('Give a talk', $item['next_step']);
    }

    public function testForumIsPreModerated(): void
    {
        $this->assertFalse(sb_forum_post($this->profile, 'high-school', ['body' => 'Email me at a@b.com'])['ok']);
        $this->assertFalse(sb_forum_post($this->profile, 'high-school', ['body' => 'Call 0803 123 4567 now'])['ok']);
        $this->assertFalse(sb_forum_post($this->profile, 'high-school', ['body' => 'See https://example.com'])['ok']);
        $this->assertTrue(sb_forum_post($this->profile, 'high-school', ['body' => 'How do I find the range of a projectile?'])['ok']);
        $post = db_one('SELECT * FROM sm_forum_posts WHERE learner_id = ?', [self::TOLU]);
        $this->assertSame('pending', $post['moderation']);
        $this->assertNotNull(db_one("SELECT id FROM sg_moderation_queue WHERE content_type = 'study_forum' AND content_id = ? AND status = 'pending'", [$post['id']]));
        $this->assertCount(1, sb_forum('high-school', self::TOLU), 'the author sees their own pending post');
        $this->assertSame([], sb_forum('high-school', null), 'others do not');
        $this->assertFalse(sb_forum_post($this->profile, 'high-school', ['body' => 'My own answer here', 'parent' => $post['id']])['ok'], 'no answers before approval');
        $queued = array_values(array_filter(sg_moderation_items('pending', 200), fn ($i) => ($i['content_id'] ?? '') === $post['id']));
        $this->assertCount(1, $queued, 'the safeguarding queue lists the forum post');
        $this->assertStringContainsString('projectile', (string) $queued[0]['body']);
        $staff = db_one("SELECT id, email FROM acc_users WHERE email = 'admin@demo.iqskool.com'");
        $this->assertNotNull($staff);
        $this->assertTrue(sg_moderation_decide($staff, $queued[0]['id'], 'approved'));
        $this->assertSame('approved', db_one('SELECT moderation FROM sm_forum_posts WHERE id = ?', [$post['id']])['moderation']);
        $this->assertCount(1, sb_forum('high-school', null));
        $this->assertSame([], sb_forum('elementary', null), 'other categories do not see it');
        $this->assertTrue(sb_forum_post($this->profile, 'high-school', ['body' => 'Use R = u² sin 2θ / g', 'parent' => $post['id']])['ok']);
    }
}
