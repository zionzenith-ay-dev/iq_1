<?php
/**
 * IQSkool — Unit test: the tk_tracks seed (database/seeds/reference/tk_tracks.sql) matches config/techkids_tracks.php —
 * same 24 tracks in the same order, the same courses per track, a self-hosted photo for each, and a photo for every
 * course that belongs to a track. No database needed.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class TechkidsTracksSeedTest extends TestCase
{
    public function test_seed_matches_config(): void
    {
        $sql = (string) file_get_contents(dirname(__DIR__, 2) . '/database/seeds/reference/tk_tracks.sql');
        preg_match_all("#INSERT INTO tk_tracks \\(code, title, photo_url, status, sort_order\\) VALUES \\('([a-z0-9-]+)', '(?:[^']|'')*', '([^']+)', '(live|coming)'#", $sql, $tracks, PREG_SET_ORDER);
        preg_match_all("#INSERT INTO tk_track_courses \\(track_code, course_slug, sort_order\\) VALUES \\('([a-z0-9-]+)', '([a-z0-9-]+)'#", $sql, $links, PREG_SET_ORDER);
        preg_match_all("#UPDATE tk_courses SET photo_url = '([^']+)' WHERE slug = '([a-z0-9-]+)'#", $sql, $photos, PREG_SET_ORDER);

        $config = (array) config('techkids_tracks');
        $this->assertSame(array_keys($config), array_column($tracks, 1), 'same tracks, same order');
        $seeded = [];
        foreach ($links as $l) {
            $seeded[$l[1]][] = $l[2];
        }
        $courses = [];
        foreach ($config as $code => $t) {
            $this->assertSame($t['courses'], $seeded[$code] ?? [], "courses of $code");
            $courses = array_merge($courses, $t['courses']);
        }
        foreach ($tracks as $t) {
            $this->assertSame("/assets/img/courses/{$t[1]}.jpg", $t[2]);
            $this->assertFileExists(dirname(__DIR__, 2) . '/public' . $t[2]);
            $this->assertSame($config[$t[1]]['courses'] === [] ? 'coming' : 'live', $t[3]);
        }
        $this->assertEqualsCanonicalizing(array_values(array_unique($courses)), array_column($photos, 2), 'every course in a track has a photo');
        foreach ($photos as $p) {
            $this->assertFileExists(dirname(__DIR__, 2) . '/public' . $p[1]);
        }
        $this->assertStringContainsString("'/assets/img/courses/networking.jpg' WHERE slug = 'game-development'", $sql, 'TECHKIDS_COURSE_PHOTOS override');
    }
}
