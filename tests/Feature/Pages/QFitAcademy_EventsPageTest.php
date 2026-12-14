<?php
/**
 * IQSkool — Feature test for /q-fit-academy/events: the Event Hub switches between upcoming events and the archive
 * (?view=archive); events come from qf_events (the demo seed marks its events "(demo)"); empty lists say so.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class QFitAcademy_EventsPageTest extends PageTestCase
{
    public function test_upcoming_and_archive_views(): void
    {
        $html = $this->assertHtmlPage($this->page('/q-fit-academy/events'), 200, self::copy('marketing.qfit.events.page.meta.title'));
        $this->assertStringContainsString('href="/q-fit-academy/events" aria-current="page"', $html);
        $archive = $this->assertHtmlPage($this->page('/q-fit-academy/events', ['view' => 'archive']), 200);
        $this->assertStringContainsString('href="/q-fit-academy/events?view=archive" aria-current="page"', $archive);
    }

    public function test_events_come_from_the_database(): void
    {
        $this->needsDatabase();
        $upcoming = qf_events('upcoming');
        $past = qf_events('archive');
        $html = $this->page('/q-fit-academy/events')['html'];
        $archive = $this->page('/q-fit-academy/events', ['view' => 'archive'])['html'];
        foreach ($upcoming as $ev) {
            $this->assertStringContainsString(e($ev['title']), $html);
            $this->assertStringNotContainsString(e($ev['title']), $archive);
            $this->assertGreaterThanOrEqual(time(), strtotime((string) ($ev['ends_at'] ?? $ev['starts_at']) . ' UTC'));
        }
        foreach ($past as $ev) {
            $this->assertStringContainsString(e($ev['title']), $archive);
        }
        if ($upcoming === []) {
            $this->assertStringContainsString(self::copy('marketing.qfit.events.empty'), $html);
        }
        foreach (array_merge($upcoming, $past) as $ev) {
            $this->assertContains($ev['location'], ['akobo', 'ui', 'online']);
        }
    }
}
