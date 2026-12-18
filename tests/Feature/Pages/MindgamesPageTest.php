<?php
/**
 * IQSkool — Feature test for /mindgames: the MindGames landing page shows its hero, a card per game with its own play link (PL-069), a photo hero with sample app cards, why players come back, the Olympiad as a flagship card,
 * the tabbed top-10 leaderboards (Weekly Challenge, Monthly League, Olympiad), the first-term journey, steps,
 * outcomes and a link to its questions on /faq from marketing.mindgames, and links to the waitlist and pricing.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks. Step 0.6
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class MindgamesPageTest extends PageTestCase
{
    public function test_landing_shows_hero_features_and_outcomes(): void
    {
        $html = $this->assertHtmlPage($this->page('/mindgames'), 200, self::copy('marketing.mindgames.meta.title'));
        $this->assertStringContainsString(self::copy('marketing.mindgames.hero.title'), $html);
        foreach (trans_raw('marketing.mindgames.games.items') as $g) {
            $this->assertStringContainsString(e($g['title']), $html);
        }
        foreach (t_list('marketing.mindgames.outcomes') as $o) {
            $this->assertStringContainsString(e($o), $html);
        }
        $this->assertStringContainsString('href="/contact?topic=waitlist"', $html);
        $this->assertStringContainsString('href="/pricing-v2"', $html);
    }

    public function test_how_it_works_and_faq_without_the_skills_section(): void
    {
        $html = $this->page('/mindgames')['html'];
        $this->assertStringNotContainsString('id="skills"', $html, '"What each game builds" was removed (PL-061)');
        $this->assertNull(trans_raw('marketing.mindgames.skills_title'));
        foreach (t_list('marketing.mindgames.how') as $h) {
            $this->assertNotSame('', trim((string) ($h['text'] ?? '')), 'every step is explained');
        }
        $this->assertStringContainsString('href="/faq#mindgames"', $html, 'questions live on /faq');
        $this->assertStringContainsString('class="hero-media"', $html);
        foreach (['loop', 'journey'] as $part) {
            foreach (t_list("marketing.mindgames.engage.$part") as $item) {
                $this->assertStringContainsString(e($item['title']), $html, $part);
            }
        }
    }

    public function test_what_you_get_is_a_card_per_game_with_its_own_play_link(): void
    {
        $html = $this->page('/mindgames')['html'];
        $this->assertNull(trans_raw('marketing.mindgames.features'), 'the plain feature list was replaced (PL-069)');
        $section = substr($html, (int) strpos($html, 'id="what-you-get"'), 20000);
        $want = ['chess' => '/play/chess', 'wordduel' => '/play/wordduel', 'ninja' => '/play/ninja', 'league' => '/play/leagues'];
        $items = trans_raw('marketing.mindgames.games.items');
        $this->assertSame(array_keys($want), array_column($items, 'key'));
        foreach ($items as $g) {
            $this->assertStringContainsString('class="game-pick game-pick--' . $g['key'] . '"', $section);
            $this->assertStringContainsString('href="' . $want[$g['key']] . '"', $section, $g['key'] . ' has its own play link');
            $this->assertCount(3, $g['points']);
            foreach ($g['skills'] as $sk) {
                $this->assertStringContainsString(e($sk), $section);
            }
        }
        $this->assertStringContainsString('Sqrabble', $section);
        $this->assertStringNotContainsStringIgnoringCase('scrabble', $html, 'never the trademarked name');
        $this->assertSame(1, substr_count($html, 'class="card feature-special game-pick--flagship"'), 'one flagship card');
        $special = substr($html, (int) strpos($html, 'game-pick--flagship'), 1500);
        $this->assertStringContainsString(e('The IQSkool Olympiad'), $special);
        $this->assertStringContainsString('href="/olympiad"', $special);
        foreach (['The Weekly Cup and leagues', 'Word-tile game'] as $old) {
            $this->assertStringNotContainsString(e($old), $html);
        }
    }

    public function test_tabbed_top_ten_leaderboards(): void
    {
        $html = $this->page('/mindgames')['html'];
        $this->assertStringContainsString('id="leaderboards"', $html);
        foreach (['weekly', 'monthly', 'olympiad'] as $i => $k) {
            $this->assertMatchesRegularExpression('#<input class="board-tabs__input" type="radio" name="mg-board" id="board-' . $k . '" value="' . $k . '"' . ($i === 0 ? ' checked' : '') . '>#', $html);
            $this->assertStringContainsString('<label class="board-tabs__tab board-tabs__tab--' . $k . '" for="board-' . $k . '">', $html);
            $this->assertStringContainsString('class="board-tabs__panel board-tabs__panel--' . $k . '"', $html);
        }
        $this->assertLabelsMatchFields($html);
        $this->assertStringNotContainsString('<script', substr($html, (int) strpos($html, 'id="leaderboards"'), 8000), 'tabs work without JavaScript');
    }

    public function test_board_data_is_real_capped_at_ten_and_hides_ages_5_to_7(): void
    {
        $this->needsDatabase();
        $boards = mg_public_boards();
        foreach (['weekly', 'monthly', 'olympiad'] as $k) {
            $this->assertLessThanOrEqual(10, count($boards[$k]['rows']), $k);
            foreach ($boards[$k]['rows'] as $i => $r) {
                $this->assertSame($i + 1, (int) $r['rank'], "$k ranks run 1, 2, 3…");
                $this->assertNotSame('little', $r['band'], "$k never shows ages 5–7");
                $this->assertStringNotContainsString(' ', $r['name'], 'first names only');
            }
        }
        $html = $this->page('/mindgames')['html'];
        foreach (['weekly', 'monthly', 'olympiad'] as $k) {
            if ($boards[$k]['rows'] === []) {
                $this->assertStringContainsString(self::copy("marketing.mindgames.boards.empty.$k"), $html, "$k says it is empty instead of inventing rows");
            }
        }
        $this->assertSame(array_sum(array_map(fn ($b) => count($b['rows']), $boards)), preg_match_all('#class="board__row[ "]#', $html));
    }
}
