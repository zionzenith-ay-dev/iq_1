<?php
/**
 * IQSkool — Unit tests for the dashboard right sidebar (PL-080, includes/layout_functions.php): every dashboard role
 * plus the account pages is listed, the rail is on by default, the Layout manager switches it off per role, page
 * panels are collected for the layout, and account pages share one setting.
 */
declare(strict_types=1);

namespace IQSkool\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class LayoutTest extends TestCase
{
    public function testDashboardsAndPanels(): void
    {
        $d = layout_dashboards();
        $this->assertContains('learner', $d);
        $this->assertContains('admin', $d);
        $this->assertContains('account', $d);
        $this->assertSame('account', layout_dashboard_for('learner', ['path' => '/account/profile']));
        $this->assertSame('parent', layout_dashboard_for('parent', ['path' => '/parent']));
        $before = dashboard_rail_panels();
        dashboard_rail('<section>one</section>');
        $this->assertSame(array_merge($before, ['<section>one</section>']), dashboard_rail_panels());
        $GLOBALS['iqs_rail_panels'] = $before;
    }

    public function testLayoutManagerSwitchesRailPerRole(): void
    {
        if (!db_available() || ($admin = db_one("SELECT id FROM acc_users WHERE email = 'admin@demo.iqskool.com'")) === null) {
            $this->markTestSkipped('needs the database with the demo seed');
        }
        $saved = db_all('SELECT * FROM ui_layout_settings');
        try {
            db_exec('DELETE FROM ui_layout_settings');
            $this->assertTrue(layout_settings()['tutor']['on'], 'on by default');
            $on = array_values(array_diff(layout_dashboards(), ['tutor']));
            layout_save($admin, $on);
            $s = layout_settings();
            $this->assertFalse($s['tutor']['on']);
            $this->assertTrue($s['learner']['on']);
            $this->assertTrue($s['account']['on']);
        } finally {
            db_exec('DELETE FROM ui_layout_settings');
            foreach ($saved as $r) {
                db_exec('INSERT INTO ui_layout_settings (dashboard, right_sidebar, updated_by) VALUES (?, ?, ?)', [$r['dashboard'], $r['right_sidebar'], $r['updated_by']]);
            }
        }
    }
}
