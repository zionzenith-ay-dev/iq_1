<?php
/**
 * IQSkool — Unit tests for includes/sync_functions.php: content packs (built only when content changes, signed,
 * tamper detected, listed for the learner's level) and offline sync (applied once, duplicates ignored, stale or
 * malformed items rejected; applying and re-marking are covered over HTTP in scripts/auth-smoke.php — QA-08). Step 1.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class SyncFunctionsTest extends TestCase
{
    protected function setUp(): void
    {
        if (!db_available()) {
            $this->markTestSkipped('Database not available');
        }
    }

    public function test_pack_data_and_signature(): void
    {
        $d = pack_build_data('middle-school', 'mathematics');
        $this->assertSame('middle-school', $d['level']);
        $this->assertNotEmpty($d['topics']);
        $this->assertArrayHasKey('practice', $d['topics'][0]);
        $this->assertNull(pack_build_data('middle-school', 'no-such-subject'));
        $this->assertSame(pack_sign('x'), pack_sign('x'));
        $this->assertNotSame(pack_sign('x'), pack_sign('y'));
    }

    public function test_build_is_idempotent_and_tamper_is_detected(): void
    {
        $first = pack_build('middle-school', 'mathematics');
        $this->assertContains($first['status'], ['built', 'unchanged']);
        $again = pack_build('middle-school', 'mathematics');
        $this->assertSame('unchanged', $again['status']);
        $body = pack_body('middle-school', 'mathematics');
        $this->assertNotNull($body);
        $this->assertSame('middle-school', json_decode($body['body'], true)['level']);
        $row = db_one('SELECT path FROM cnt_content_packs WHERE level_code = ? AND subject_code = ? AND is_current = 1', ['middle-school', 'mathematics']);
        $file = IQS_ROOT . '/' . $row['path'];
        $orig = (string) file_get_contents($file);
        try {
            file_put_contents($file, str_replace('"format":1', '"format":2', $orig));
            $this->assertNull(pack_body('middle-school', 'mathematics'), 'a changed file is refused');
        } finally {
            file_put_contents($file, $orig);
        }
        $this->assertNotNull(pack_body('middle-school', 'mathematics'));
    }

    public function test_offline_batch_is_applied_once(): void
    {
        $u = auth_find_user_by_email('learner@demo.iqskool.com');
        $profile = authz_profile((string) db_one('SELECT id FROM prf_learner_profiles WHERE user_id = ?', [$u['id']])['id']);
        pack_build('middle-school', 'mathematics');
        $this->assertContains('mathematics', array_column(pack_list_for($profile), 'subject_code'));
        $topic = sm_subject('middle-school', 'mathematics')['topics'][0];
        $answers = array_map(fn ($q) => (int) $q['answer'], $topic['practice']);
        $cid = 'unit_' . bin2hex(random_bytes(6));
        $item = ['client_id' => $cid, 'level' => 'middle-school', 'subject' => 'mathematics', 'topic' => $topic['code'], 'answers' => $answers, 'answered_at' => gmdate('c')];
        try {
            // Applying a set needs the learner's own session (marking checks access); scripts/auth-smoke.php §28 covers it over HTTP.
            db_exec("INSERT INTO sm_attempts (id, org_id, learner_id, item_ref, context, given, is_correct, client_id) VALUES (?, ?, ?, ?, 'practice', 0, 1, ?)",
                [uuid7(), $profile['org_id'], $profile['id'], sm_item_ref('middle-school', 'mathematics', $topic['code'], 0), $cid]);
            $this->assertSame('duplicate', sync_apply_batch($profile, [$item])[0]['status'], 'a set already received changes nothing');
            $stale = ['client_id' => 'unit_' . bin2hex(random_bytes(6)), 'answered_at' => gmdate('c', time() - 30 * 86400)] + $item;
            $this->assertSame('stale', sync_apply_batch($profile, [$stale])[0]['error']);
            $future = ['client_id' => 'unit_' . bin2hex(random_bytes(6)), 'answered_at' => gmdate('c', time() + 3600)] + $item;
            $this->assertSame('stale', sync_apply_batch($profile, [$future])[0]['error']);
            $this->assertSame('bad_client_id', sync_apply_batch($profile, [['client_id' => 'x'] + $item])[0]['error']);
            $locked = ['client_id' => 'unit_' . bin2hex(random_bytes(6))] + $item;
            $this->assertSame('rejected', sync_apply_batch($profile, [$locked])[0]['status'], 'no signed-in learner: nothing is marked');
            $this->assertCount(SYNC_MAX_ITEMS, sync_apply_batch($profile, array_fill(0, SYNC_MAX_ITEMS + 5, ['client_id' => 'x'])), 'batches are capped');
        } finally {
            db_exec("DELETE FROM sm_attempts WHERE learner_id = ? AND client_id LIKE 'unit\\_%'", [$profile['id']]);
        }
    }
}
