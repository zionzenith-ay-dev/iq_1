<?php
/**
 * IQSkool — Feature test for /invite (PL-082): the products in the link come first as "Suggested for you", the page
 * is not indexed, and unknown products are ignored. Also: the curriculum page has a Share button.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class InvitePageTest extends PageTestCase
{
    public function test_chosen_products_first(): void
    {
        $html = $this->assertHtmlPage($this->page('/invite', ['for' => 'techkids,ednet,evil']), 200, self::copy('invite.meta.title'));
        $this->assertStringContainsString('noindex', $html);
        $prio = strpos($html, self::copy('invite.priority'));
        $also = strpos($html, self::copy('invite.also'));
        $this->assertNotFalse($prio);
        $this->assertGreaterThan($prio, $also);
        $this->assertLessThan($also, strpos($html, 'inv-card--techkids'));
        $this->assertLessThan($also, strpos($html, 'inv-card--ednet'));
        $this->assertGreaterThan($also, strpos($html, 'inv-card--studymate'));
        $this->assertStringNotContainsString('evil', $html);
        $this->assertStringContainsString('href="/start"', $html);
    }

    public function test_curriculum_page_has_a_share_button(): void
    {
        $html = $this->page('/curriculum', ['class' => 'middle-school', 'subject' => 'mathematics'])['html'];
        $this->assertStringContainsString('<details class="share">', $html);
        $this->assertStringContainsString('https://wa.me/?text=', $html);
        $this->assertStringContainsString('curriculum%3Fclass%3Dmiddle-school%26subject%3Dmathematics', $html, 'shares this exact view');
        $this->assertStringContainsString('class="cur-bar cur-bar--class"', $html);
        $this->assertStringContainsString('class="cur-bar cur-bar--subject"', $html);
    }
}
