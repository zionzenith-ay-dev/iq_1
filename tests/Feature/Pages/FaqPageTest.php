<?php
/**
 * IQSkool — Feature test for /faq: every question from every page is on the FAQ page, grouped by topic with jump links
 * (a question shared by two topics shows once); no other public page shows questions any more, each links to its topic
 * on /faq instead; the footer links to it under Company.
 * Renders the real page (tests/Support/PageClient.php) and runs the shared layout checks.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class FaqPageTest extends PageTestCase
{
    public function test_every_question_grouped_by_topic(): void
    {
        $html = $this->assertHtmlPage($this->page('/faq'), 200, self::copy('marketing.faq.meta.title'));
        $topics = (array) trans_raw('marketing.faq.topics');
        $this->assertCount(12, $topics);
        foreach ($topics as $key => $label) {
            $this->assertNotSame([], t_list("marketing.$key.faq"), "$key has questions");
            $this->assertStringContainsString('id="' . $key . '"', $html, "$key section");
            $this->assertStringContainsString('href="#' . $key . '"', $html, "$key jump link");
            foreach (t_list("marketing.$key.faq") as $q) {
                $this->assertStringContainsString('<summary>' . e($q['q']) . '</summary>', $html);
            }
        }
        $this->assertSame(1, substr_count($html, '<summary>' . e('Can I change or cancel my plan?') . '</summary>'), 'shared questions show once');
        $this->assertStringContainsString('<a href="/faq">', substr($html, (int) strpos($html, '<footer')), 'footer link');
    }

    public function test_other_pages_link_to_the_faq_instead(): void
    {
        foreach (['/' => 'home', '/pricing' => 'pricing', '/studymate' => 'studymate', '/techkids' => 'techkids', '/examprep' => 'examprep',
                  '/mindgames' => 'mindgames', '/ednet' => 'ednet', '/q-fit-academy' => 'qfit'] as $url => $topic) {
            $html = $this->page($url)['html'];
            $this->assertStringNotContainsString('class="faq__item"', $html, "$url has no questions of its own");
            $this->assertStringContainsString('href="/faq#' . $topic . '"', $html, "$url links to its FAQ topic");
        }
        $this->assertStringNotContainsString('class="faq__item"', $this->page('/resource-hub')['html'], 'the Resource Hub ends with its samples');
        $ednet = $this->page('/ednet')['html'];
        foreach (['parents', 'schools', 'teachers'] as $topic) {
            $this->assertStringContainsString('href="/faq#' . $topic . '"', $ednet, "the EdNet hub links to the $topic questions");
        }
    }
}
