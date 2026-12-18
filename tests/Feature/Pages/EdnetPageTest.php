<?php
/**
 * IQSkool — Feature test for /ednet: the EdNet hub is one page with a single heading and four role tabs (Main EdTech,
 * Parents, Specialists (key schools), eTutors (key teachers)). Each tab keeps its hero (title, lead, call to action, photo with sample app cards) and
 * its "What you get"; ?tab= opens a tab; the Schools tab holds the demo request form; the old /parents, /schools and
 * /teachers pages redirect to their tab.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class EdnetPageTest extends PageTestCase
{
    public function test_one_page_keeps_every_hero_and_what_you_get(): void
    {
        $html = $this->assertHtmlPage($this->page('/ednet'), 200, self::copy('marketing.ednet.meta.title'));
        $this->assertSame(1, substr_count($html, '<h1'), 'one page heading');
        $this->assertStringContainsString(self::copy('marketing.ednet.hub.title'), $html);
        $this->assertStringContainsString(self::copy('marketing.ednet.hero.title'), $html, 'main hero');
        foreach (['parents', 'specialists', 'teachers'] as $key) {
            foreach (['title', 'lead', 'cta'] as $k) {
                $this->assertStringContainsString(self::copy("marketing.$key.$k"), $html, "$key $k");
            }
        }
        foreach (['ednet', 'parents', 'specialists', 'teachers'] as $key) {
            foreach (t_list("marketing.$key.features") as $f) {
                $this->assertStringContainsString(e($f['title']), $html, "$key feature");
            }
        }
        $this->assertSame(4, substr_count($html, 'class="hero-media"'), 'a photo hero for every role');
        $this->assertSame(4, substr_count($html, 'class="ednet-hub__features-title"'), 'what you get in every tab');
        foreach (t_list('marketing.ednet.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing-v2"', $html);
        $this->assertStringNotContainsString('class="ednet-tabs"', $html, 'the old link tabs are gone');
    }

    public function test_heroes_sit_on_the_page_and_tabs_hold_only_what_you_get(): void
    {
        $html = $this->page('/ednet')['html'];
        $tabsAt = (int) strpos($html, 'id="ednet-tabs"');
        $this->assertGreaterThan(0, $tabsAt);
        $heroes = substr($html, 0, $tabsAt);
        $tabs = substr($html, $tabsAt, (int) strpos($html, 'id="demo"') - $tabsAt);
        foreach (array_keys(ednet_hub_tabs()) as $key) {
            $this->assertStringContainsString('id="hero-' . $key . '"', $heroes, "$key hero above the tabs");
            $this->assertStringContainsString('href="/ednet?tab=' . $key . '#ednet-tabs"', $heroes, "$key hero links to its tab");
        }
        $this->assertSame(4, substr_count($heroes, 'class="hero-media"'));
        $this->assertSame(0, substr_count($tabs, 'class="hero-media"'), 'no hero inside the tabs');
        $this->assertSame(4, substr_count($tabs, 'class="ednet-hub__features-title"'));
        $this->assertStringContainsString(self::copy('marketing.ednet.hub.tabs_title'), $tabs);
    }

    public function test_tabs_are_radio_buttons_and_tab_query_opens_one(): void
    {
        $html = $this->page('/ednet')['html'];
        foreach (ednet_hub_tabs() as $key => [$label]) {
            $this->assertStringContainsString('<label class="ednet-hub__tab ednet-hub__tab--' . $key . '" for="ednet-' . $key . '">', $html);
            $this->assertStringContainsString(self::copy($label), $html);
        }
        $this->assertStringContainsString('id="ednet-main" value="main" checked', $html, 'main tab opens by default');
        $html = $this->page('/ednet', ['tab' => 'teachers'])['html'];
        $this->assertStringContainsString('id="ednet-teachers" value="teachers" checked', $html);
        $this->assertSame(1, substr_count($html, ' checked>'), 'one open tab');
        $this->assertStringContainsString('id="ednet-main" value="main" checked', $this->page('/ednet', ['tab' => 'nope'])['html'], 'unknown tab');
        $this->assertStringContainsString('id="ednet-schools" value="schools" checked', $this->page('/ednet', ['tab' => 'specialists'])['html'], 'specialists alias');
        $this->assertStringContainsString('id="ednet-teachers" value="teachers" checked', $this->page('/ednet', ['tab' => 'etutors'])['html'], 'etutors alias');
    }

    public function test_tab_names_are_specialists_and_etutors(): void
    {
        $html = $this->page('/ednet')['html'];
        $this->assertSame('Specialists', self::copy('common.nav.schools'));
        $this->assertSame('eTutors', self::copy('common.nav.teachers'));
        $this->assertStringContainsString('<span>Specialists</span>', $html);
        $this->assertStringContainsString('<span>eTutors</span>', $html);
    }

    public function test_schools_tab_has_the_demo_form_in_a_pop_up(): void
    {
        $html = $this->page('/ednet', ['tab' => 'schools'])['html'];
        $this->assertStringContainsString(self::copy('marketing.schools.form_title'), $html);
        $this->assertStringContainsString('<details class="modal" id="demo" data-modal>', $html, 'the demo form opens in a pop-up (PL-069); /ednet#demo opens it');
        $this->assertStringNotContainsString('href="#demo"', $html);
        $this->assertForm($html, '/handlers/school-demo-request', ['name', 'email', 'phone', 'organisation', 'role', 'learners_count', 'message', 'website']);
        $this->assertLabelsMatchFields($html);
    }

    public function test_labelled_sample_testimonials_from_the_database(): void
    {
        // PL-070: testimonials live in mkt_testimonials (managed at /admin/testimonials); samples are labelled
        $this->needsDatabase();
        $items = testimonials_for('ednet');
        $this->assertGreaterThanOrEqual(6, count($items));
        $this->assertSame(['parents', 'students'], array_values(array_unique(array_column($items, 'audience'))), 'parents first, then students');
        $html = $this->page('/ednet')['html'];
        foreach ($items as $it) {
            $this->assertStringContainsString(e($it['quote']), $html);
        }
        $samples = count(array_filter($items, fn ($i) => $i['is_sample'] === 1));
        $this->assertSame($samples, substr_count($html, 'class="testimonial__sample"'), 'every sample is labelled');
        if ($samples > 0) {
            $this->assertStringContainsString(e(self::copy('marketing.ednet.hub.testimonials.note')), $html);
        }
        $this->assertNull(trans_raw('marketing.ednet.hub.testimonials.items'), 'no copies of the testimonials in the language file');
        $this->assertStringNotContainsString('class="section ednet-hub__demo"', $html, 'the standalone demo section was replaced');
    }

    public function test_real_testimonials_need_consent(): void
    {
        $this->needsDatabase();
        $staff = ['id' => db_one("SELECT user_id AS id FROM acc_staff_roles WHERE role = 'admin' LIMIT 1")['id'] ?? ''];
        if ($staff['id'] === '') {
            $this->markTestIncomplete('no admin user in this database');
        }
        $base = ['quote' => 'A real test testimonial with enough words.', 'who' => 'Parent of a test learner', 'audience' => 'parents', 'page' => 'ednet', 'sort_order' => '99'];
        $r = testimonial_save($staff, $base);
        $this->assertFalse($r['ok'], 'not a sample and no consent');
        $this->assertArrayHasKey('consent', $r['errors']);
        $r = testimonial_save($staff, $base + ['consent' => '1']);
        $this->assertTrue($r['ok']);
        $row = db_one('SELECT is_sample, consent_at FROM mkt_testimonials WHERE id = ?', [$r['id']]);
        $this->assertSame(0, (int) $row['is_sample']);
        $this->assertNotNull($row['consent_at']);
        $this->assertStringContainsString(e($base['quote']), $this->page('/ednet')['html']);
        $this->assertTrue(testimonial_set_archived($staff, $r['id'], true));
        $this->assertStringNotContainsString(e($base['quote']), $this->page('/ednet')['html'], 'archived ones are hidden');
        db_exec('DELETE FROM mkt_testimonials WHERE id = ?', [$r['id']]);   // test clean-up only; the app never deletes
    }

    public function test_old_pages_redirect_to_their_tab(): void
    {
        foreach (['parents', 'schools', 'teachers'] as $key) {
            $this->assertRedirect($this->page("/$key"), "/ednet?tab=$key");
        }
    }

    public function test_specialist_programmes_are_a_three_column_section_before_how_it_works(): void
    {
        // PL-074: "Book a specialist or eTutor" is its own section after the tabs, before "How it works".
        $html = $this->page('/ednet')['html'];
        $at = strpos($html, '<section class="section specialists" id="specialists"');
        $this->assertNotFalse($at);
        $this->assertGreaterThan((int) strpos($html, '</fieldset>'), $at, 'outside the tabs');
        $this->assertLessThan((int) strpos($html, self::copy('marketing.module.how_title'), (int) $at), $at, 'before How it works');
        $this->assertStringContainsString(self::copy('marketing.specialists.book.title'), $html);
        $this->assertStringContainsString('href="/get-a-tutor"', substr($html, (int) $at, 60000), 'eTutor classes link');
        $css = (string) file_get_contents(IQS_ROOT . '/public/assets/css/marketing.css');
        $this->assertStringContainsString('.specialists__grid { grid-template-columns: repeat(3, 1fr); }', $css);
        if (!db_available()) {
            return;
        }
        foreach (mentoring_browse() as $o) {
            $this->assertStringContainsString(e(mentoring_offer_summary($o)), $html, 'short card text');
            $this->assertStringNotContainsString(e((string) $o['description']), $html, 'not the full description');
        }
    }
}
