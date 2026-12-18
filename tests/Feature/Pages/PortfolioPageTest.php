<?php
/**
 * IQSkool — Feature test for /portfolio (PL-085): a guardian's read-only TechKids portfolio link opens with the first
 * name only, project stories and skills, never indexed and with no forms; a child cannot create one; bad, revoked or
 * replaced links are a 404. Renders the real page (tests/Support/PageClient.php). Step 1.3
 */
declare(strict_types=1);

namespace IQSkool\Tests\Feature\Pages;

use IQSkool\Tests\Support\PageTestCase;

final class PortfolioPageTest extends PageTestCase
{
    public function test_bad_links_are_404(): void
    {
        foreach ([[], ['t' => 'nope'], ['t' => str_repeat('A', 32)]] as $q) {
            $r = $this->page('/portfolio', $q);
            $this->assertSame(404, $r['status']);
            $this->assertStringContainsString('noindex', $r['html']);
            $this->assertStringContainsString(e(self::copy('learner.portfolio_public_invalid')), $r['html']);
        }
    }

    public function test_guardian_link_opens_read_only_then_stops(): void
    {
        $this->needsDatabase();
        $parent = auth_find_user_by_email('parent@demo.iqskool.com');
        $child = child_list_for_guardian($parent['id'])[0] ?? null;
        $this->assertNotNull($child, 'demo data loaded');
        $profile = authz_profile((string) $child['id']);
        $this->assertTrue(tk_portfolio_can_share($parent, $profile));
        $token = tk_portfolio_share_create($parent, $profile, 7);
        try {
            $html = $this->assertHtmlPage($this->page('/portfolio', ['t' => $token]));
            $first = (string) strtok((string) $child['display_name'], ' ');
            $this->assertStringContainsString(e(self::copy('learner.portfolio_public_title', ['name' => $first])), $html);
            $this->assertStringContainsString('noindex', $html);
            $this->assertStringContainsString(tk_portfolio_view($profile)['items'] === [] ? e(self::copy('learner.portfolio_public_empty')) : 'class="tk-pf"', $html);
            $main = substr($html, (int) strpos($html, '<main'), (int) strpos($html, '</main>') - (int) strpos($html, '<main'));
            $this->assertStringNotContainsString('<form', $main, 'read-only: no remove buttons or forms');
            $this->assertSame(1, (int) tk_portfolio_share_active($profile['id'])['view_count'], 'the view is counted');

            $newer = tk_portfolio_share_create($parent, $profile, 30);
            $this->assertSame(404, $this->page('/portfolio', ['t' => $token])['status'], 'a new link replaces the old one');
            $this->assertTrue(tk_portfolio_share_revoke($parent, $profile));
            $this->assertSame(404, $this->page('/portfolio', ['t' => $newer])['status'], 'a turned-off link stops working');
            $this->assertNull(tk_portfolio_share_active($profile['id']));
        } finally {
            db_exec('DELETE FROM tk_portfolio_shares WHERE learner_id = ?', [$profile['id']]);
        }
    }

    public function test_a_child_cannot_share_their_own_portfolio(): void
    {
        $this->needsDatabase();
        $parent = auth_find_user_by_email('parent@demo.iqskool.com');
        $child = child_list_for_guardian($parent['id'])[0] ?? null;
        $this->assertNotNull($child);
        $profile = authz_profile((string) $child['id']);
        $kid = ['id' => 'child-session', 'is_child' => true, 'learner_id' => $profile['id'], 'roles' => ['learner']];
        $this->assertFalse(tk_portfolio_can_share($kid, $profile));
    }
}
