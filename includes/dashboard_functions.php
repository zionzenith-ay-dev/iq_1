<?php
/**
 * IQSkool — role dashboards: sidebar navigation, access control and placeholder pages, all driven by
 * config/dashboards.json (the same file scaffold.py reads to generate the page files).
 * Spec: docs/roles.md · docs/a0_dev.md step 0.8 · docs/brand-and-design-system.md
 */
declare(strict_types=1);

function dashboards_config(): array
{
    static $cfg = null;
    return $cfg ??= json_decode((string) file_get_contents(IQS_ROOT . '/config/dashboards.json'), true, 32, JSON_THROW_ON_ERROR);
}

/** @return array<string,array> role key => role definition */
function dashboard_roles(): array
{
    return dashboards_config()['roles'];
}

function dashboard_home_url(string $role): string
{
    return dashboard_roles()[$role]['home'] ?? '/account/profile';
}

function dashboard_role_label(string $role): string
{
    return dashboard_roles()[$role]['label'] ?? ucfirst($role);
}

/**
 * Find a dashboard page by path.
 * @return array{item:array, roles:list<string>, account:bool}|null  roles = dashboard roles that may open it
 */
function dashboard_find(string $path): ?array
{
    $found = null;
    $roles = [];
    foreach (dashboard_roles() as $role => $def) {
        foreach ($def['groups'] as $g) {
            foreach ($g['items'] as $item) {
                if ($item['path'] === $path) {
                    $found ??= $item;
                    $roles[] = $role;
                }
            }
        }
    }
    foreach (dashboards_config()['account']['groups'] as $g) {
        foreach ($g['items'] as $item) {
            if ($item['path'] === $path) {
                return ['item' => $item, 'roles' => array_keys(dashboard_roles()), 'account' => true];
            }
        }
    }
    return $found === null ? null : ['item' => $found, 'roles' => array_values(array_unique($roles)), 'account' => false];
}

/** Sidebar groups for a role (role groups, then Account), without detail pages or adult-only items for learners. */
function dashboard_nav(string $role): array
{
    $def = dashboard_roles()[$role] ?? ['groups' => []];
    $groups = array_merge($def['groups'], dashboards_config()['account']['groups']);
    $out = [];
    foreach ($groups as $g) {
        $items = array_values(array_filter($g['items'], fn ($i) => empty($i['hidden']) && !(!empty($i['adult']) && $role === 'learner')));
        if ($items !== []) {
            $out[] = ['label' => $g['label'], 'items' => $items];
        }
    }
    return $out;
}

/** Is $path the current page or a parent of it (for aria-current in the sidebar)? */
function dashboard_is_current(string $itemPath, string $current, string $home): bool
{
    return $itemPath === $current || ($itemPath !== $home && str_starts_with($current, $itemPath . '/'));
}

/** Release date for a build step, from the dev timeline (docs/a0_dev.md). */
function dashboard_step_label(string $step): string
{
    $phase = match (true) {
        str_starts_with($step, '0.') => 'phase 0 (foundation)',
        str_starts_with($step, '1.') || $step === 'L.1' => 'phase 1 (core learning, launch 19 April 2027)',
        str_starts_with($step, '2.') => 'phase 2 (Q2–Q3 2027)',
        str_starts_with($step, '3.') => 'phase 3 (Q3–Q4 2027)',
        default => 'phase 4 (2028)',
    };
    return "Step $step · $phase";
}

/**
 * Render a dashboard page: checks sign-in and role, then the layout with the sidebar and the page body.
 * $body is optional; without it the page shows the planned features as a placeholder panel.
 */
function dashboard_page(string $path, ?callable $body = null): void
{
    $user = require_login();
    $match = dashboard_find($path);
    if ($match === null) {
        http_response_code(404);
        require IQS_ROOT . '/public/errors/404.php';
        exit;
    }
    if ($match['account']) {
        if (!empty($match['item']['adult']) && $user['active_role'] === 'learner') {
            http_response_code(403);
            require IQS_ROOT . '/public/errors/403.php';
            exit;
        }
    } else {
        $user = require_role(...$match['roles']);
    }
    $role = (string) $user['active_role'];
    // Learner pages that need a paid plan show an upgrade panel instead (docs/billing.md §1).
    if ($role === 'learner' && !empty($match['item']['requires'])) {
        $profile = current_learner_profile();
        if (!learner_has_tier($profile['id'] ?? null, (string) $match['item']['requires'])) {
            $body = function (array $u) use ($match, $profile): void {
                view('partials/plan-gate', ['user' => $u, 'item' => $match['item'], 'plan' => learner_plan($profile['id'] ?? null), 'profile' => $profile]);
            };
        }
    }
    view('dashboard-layout', [
        'user' => $user, 'role' => $role, 'item' => $match['item'], 'nav' => dashboard_nav($role),
        'current' => current_path(), 'home' => dashboard_home_url($role), 'body' => $body,
    ]);
}

/** Map a dashboard role to the session "role" other modules read (e.g. Resource Hub affiliate rules). */
function dashboard_session_role(?string $role): ?string
{
    return ['parent' => 'guardian', 'school' => 'school_admin'][$role ?? ''] ?? $role;
}

/** Switch the active dashboard role (POST /handlers/switch-role). */
function dashboard_switch_role(string $role): bool
{
    $user = current_user();
    if ($user === null || !in_array($role, $user['roles'], true)) {
        return false;
    }
    session_regenerate_id(true);
    $_SESSION['active_role'] = $role;
    $_SESSION['role'] = dashboard_session_role($role);
    audit('auth.role_switched', 'user', $user['id'], 'user', $user['id'], ['role' => $role]);
    return true;
}

/**
 * Extra scripts for a dashboard page (progressive enhancement only: every page works without them). Each script does
 * nothing unless its markers are on the page. Paths are the page's URL path.
 */
const DASH_PAGE_SCRIPTS = [
    '/learn/examprep/cbt' => ['cbt.js'],
    '/learn/olympiad/contest' => ['contest.js'],
    '/learn/studymate/practice' => ['practice.js'],
    '/learn/studymate/lesson' => ['lesson-player.js'],
    '/learn/studymate/helper' => ['ai-stream.js'],
    '/learn/techkids/project' => ['kanban.js'],
    '/learn/techkids/lab' => ['sandbox-preview.js', 'pyodide-runner.js', 'blockly-loader.js'],
    '/play/chess/game' => ['chess-board.js'],
    '/play/chess/puzzles' => ['chess-board.js'],
    '/play/qmaths' => ['qmaths.js'],
    '/play/words' => ['words.js'],
    '/play/qcode' => ['qcode.js'],
    '/play/qlang' => ['qlang.js'],
    '/school/appraisal/observe' => ['observation-offline.js'],
    '/school/reports' => ['charts.js'],
    '/exam-manager/results' => ['charts.js'],
    '/teach/gradebook' => ['charts.js'],
];

/** @return list<string> script file names under assets/js for this page */
function dashboard_page_scripts(string $path): array
{
    $scripts = DASH_PAGE_SCRIPTS[$path] ?? [];
    if ((string) config('app.realtime_url', '') !== '' && str_starts_with($path, '/play')) {
        $scripts[] = 'realtime-client.js';
    }
    return $scripts;
}
