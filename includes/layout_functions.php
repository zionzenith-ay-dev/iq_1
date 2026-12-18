<?php
/**
 * IQSkool — dashboard layout settings (PL-080): the collapsible right sidebar ("rail") on dashboard pages. A page body
 * adds its own panels with dashboard_rail() (StudyMate shows the learner card, plan and study trackers); without them
 * the rail shows the person's card and quick links. Admins switch the rail on or off per dashboard role on
 * /admin/layout (ui_layout_settings; a role with no row has it on). The layout prints it (templates/dashboard-rail.php).
 * Spec: docs/ux-ui-spec.md · Step 0.5
 */
declare(strict_types=1);

/** Dashboard roles the Layout manager lists (the keys of config/dashboards.json roles, plus the shared account pages). */
function layout_dashboards(): array
{
    $roles = array_keys(dashboard_roles());
    $roles[] = 'account';
    return $roles;
}

/** Is the right sidebar on for this dashboard role? On unless an admin switched it off. */
function layout_rail_enabled(string $dashboard): bool
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        foreach (site_safe(fn () => db_all('SELECT dashboard, right_sidebar FROM ui_layout_settings'), []) as $r) {
            $cache[$r['dashboard']] = (bool) $r['right_sidebar'];
        }
    }
    return $cache[$dashboard] ?? true;
}

/** Every dashboard role with its setting, for /admin/layout. */
function layout_settings(): array
{
    $rows = array_column(site_safe(fn () => db_all('SELECT dashboard, right_sidebar, updated_at FROM ui_layout_settings'), []), null, 'dashboard');
    $out = [];
    foreach (layout_dashboards() as $d) {
        $out[$d] = ['on' => isset($rows[$d]) ? (bool) $rows[$d]['right_sidebar'] : true, 'updated_at' => $rows[$d]['updated_at'] ?? null];
    }
    return $out;
}

/** Save the Layout manager: $on = dashboard roles with the right sidebar on. */
function layout_save(array $staff, array $on): void
{
    foreach (layout_dashboards() as $d) {
        $value = in_array($d, $on, true) ? 1 : 0;
        db_exec('INSERT INTO ui_layout_settings (dashboard, right_sidebar, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE right_sidebar = VALUES(right_sidebar), updated_by = VALUES(updated_by)',
            [$d, $value, $staff['id']]);
    }
    audit('admin.layout_saved', 'user', $staff['id'], 'layout', 'right_sidebar', ['on' => array_values(array_intersect(layout_dashboards(), $on))]);
}

/**
 * Add a panel to this page's right sidebar (call it from the page body; the layout prints the rail after the body
 * has run). $html is trusted markup built by the page with e()/t(). Returns nothing; read back with dashboard_rail_panels().
 */
function dashboard_rail(string $html): void
{
    $GLOBALS['iqs_rail_panels'][] = $html;
}

/** @return list<string> panels the page added */
function dashboard_rail_panels(): array
{
    return (array) ($GLOBALS['iqs_rail_panels'] ?? []);
}

/** The dashboard a path belongs to: account pages share one setting, otherwise the active role. */
function layout_dashboard_for(string $role, array $item): string
{
    return str_starts_with((string) ($item['path'] ?? ''), '/account') ? 'account' : $role;
}
