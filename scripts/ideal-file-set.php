<?php
/**
 * IQSkool — ideal file set: every file the complete SaaS needs, from the file plan (scaffold.py → docs/file-plan.tsv),
 * with each file's real status — built, working shell, placeholder (planned, not written yet) or missing — grouped by
 * role and area, the files still needed grouped into ideal build stages (BUILD_STAGES), and each listed with its step and purpose. Also lists files that exist but
 * are not in the plan, so the plan stays complete. No database needed.
 *
 * Usage: php scripts/ideal-file-set.php            writes docs/ideal-file-set.md
 *        php scripts/ideal-file-set.php --check    exit 1 if it is out of date (CI)
 *        composer files
 * Spec: docs/a0_saas_dev.md §3 · scaffold.py (the plan) · includes/docs_functions.php file_build_status()
 */
declare(strict_types=1);

define('IQS_ROOT', dirname(__DIR__));
require IQS_ROOT . '/includes/docs_functions.php';

$check = in_array('--check', $argv ?? [], true);
$row = fn (array $c): string => '| ' . implode(' | ', array_map(fn ($v) => str_replace('|', '\|', (string) $v), $c)) . ' |';
$pct = fn (int $a, int $b): string => $b === 0 ? '—' : (string) round(100 * $a / $b) . '%';

/* ---------------------------------------------------------------- the plan and each file's status ------------- */
$plan = [];
$lines = file(IQS_ROOT . '/docs/file-plan.tsv', FILE_IGNORE_NEW_LINES) ?: [];
array_shift($lines);
foreach ($lines as $line) {
    [$path, $kind, $phase, $step, $purpose] = array_pad(explode("\t", $line), 5, '');
    $plan[$path] = ['path' => $path, 'kind' => $kind, 'phase' => (int) $phase, 'step' => $step, 'purpose' => $purpose, 'status' => file_build_status($path)];
}

/** Role or area for a dashboard page, from config/dashboards.json (path → first role that lists it). */
$dash = json_decode((string) file_get_contents(IQS_ROOT . '/config/dashboards.json'), true);
$roleOfUrl = [];
foreach ($dash['roles'] as $role => $def) {
    foreach ($def['groups'] as $g) {
        foreach ($g['items'] as $i) {
            $roleOfUrl[$i['path']] ??= $role;
        }
    }
}
foreach ($dash['account']['groups'] as $g) {
    foreach ($g['items'] as $i) {
        $roleOfUrl[$i['path']] ??= 'account';
    }
}
$authUrls = ['/login', '/register', '/verify-email', '/verify-phone', '/forgot-password', '/reset-password', '/2fa', '/child-login', '/class-login',
             '/parent-consent', '/children/add', '/auth/oauth', '/auth/oauth/callback', '/auth/social-complete'];
$roleNames = ['learner' => 'Learner pages', 'tutor' => 'Tutor pages', 'parent' => 'Parent pages', 'teacher' => 'Teacher pages', 'school' => 'School and club pages',
              'judge' => 'Judge pages', 'sponsor' => 'Sponsor pages', 'author' => 'Author pages', 'game_manager' => 'Game manager pages', 'exam_manager' => 'Exam manager pages',
              'safeguarding' => 'Safeguarding pages', 'support' => 'Support pages', 'finance' => 'Finance pages', 'admin' => 'Admin pages', 'account' => 'Account pages (all adults)'];

/** Area of a file: pages by role; everything else by folder. */
$area = function (string $path) use ($roleOfUrl, $authUrls, $roleNames): string {
    if (str_starts_with($path, 'public/') && str_ends_with($path, '.php')
        && !preg_match('#^public/(handlers|api|admin/api|webhooks|errors|dev|assets)/#', $path) && !str_contains($path, '/_')) {
        $url = preg_replace(['#^public#', '#/index\.php$#', '#\.php$#'], ['', '', ''], $path) ?: '/';
        $url = $url === '' ? '/' : $url;
        if (isset($roleOfUrl[$url])) {
            return $roleNames[$roleOfUrl[$url]] ?? ucfirst($roleOfUrl[$url]) . ' pages';
        }
        return in_array($url, $authUrls, true) ? 'Sign-in and consent pages' : 'Public website';
    }
    $map = [
        'public/handlers/' => 'Form handlers', 'public/api/' => 'App and partner API', 'public/admin/api/' => 'Staff API', 'public/webhooks/' => 'Webhooks',
        'public/assets/' => 'Front-end assets (CSS, JS, images)', 'public/errors/' => 'Error pages', 'public/' => 'Public website',
        'includes/' => 'Back-end functions (includes)', 'templates/' => 'Templates and emails', 'lang/' => 'Translations', 'config/' => 'Configuration',
        'database/migrations/' => 'Database migrations', 'database/seeds/' => 'Seeds (reference and demo)', 'database/' => 'Database (generated SQL)',
        'scripts/' => 'Scripts and scheduled jobs', 'services/' => 'Services (workers, realtime, code runner)', 'ai-gateway/' => 'Self-hosted AI gateway',
        'tests/' => 'Tests', 'content/' => 'Learning content', 'docs/' => 'Documentation', 'infra/' => 'Infrastructure and deployment', '.github/' => 'CI',
    ];
    foreach ($map as $prefix => $name) {
        if (str_starts_with($path, $prefix)) {
            return $name;
        }
    }
    return 'Repository root';
};

$byArea = [];
foreach ($plan as $f) {
    $byArea[$area($f['path'])][] = $f;
}
ksort($byArea);
$first = ['Learner pages', 'Tutor pages'];
uksort($byArea, fn ($a, $b) => [!in_array($a, $first, true), array_search($a, $first, true), $a] <=> [!in_array($b, $first, true), array_search($b, $first, true), $b]);

/* ---------------------------------------------------------------- files that exist but are not planned -------- */
$unplanned = [];
foreach (['public', 'includes', 'templates', 'scripts', 'services', 'ai-gateway', 'database', 'lang', 'config', 'tests', 'content', 'infra'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(IQS_ROOT . "/$dir", FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $rel = substr($file->getPathname(), strlen(IQS_ROOT) + 1);
        if (!isset($plan[$rel]) && !preg_match('#(/\.gitkeep$|^public/assets/(img|fonts|audio)/|^database/(schema|install|upgrade)\.sql$|/node_modules/)#', $rel)
            && preg_match('/\.(php|sql|js|css|json|md|yml|yaml|tsv)$/', $rel)) {
            $unplanned[] = $rel;
        }
    }
}
sort($unplanned);


/* ---------------------------------------------------------------- build stages ----------------------------------- */
/**
 * The ideal order to create the files still needed. Each stage is cohesive and depends only on stages before it.
 * A file belongs to the first stage whose rule matches (stage_of() below).
 */
const BUILD_STAGES = [
    1 => ['Foundation complete', 'Account pages and role homes, billing operations (refunds, invoices, reminders, reconciliation), and the staff consoles — admin, finance, safeguarding, support — with the consent and organisation functions they use.', '—'],
    2 => ['Quality and design system', 'The remaining design-system partials and scripts, a feature test for every public and sign-in page, unit tests for the built includes, browser journeys, static analysis and code style.', '1'],
    3 => ['Learning core to launch', 'The rest of phase 1: authoring studio and skill graph, StudyMate labs and quizzes, TechKids code labs, notifications, parent overview and weekly report, offline and the Android wrapper, school home.', '1, 2'],
    4 => ['Production operations', 'Infrastructure as code, CI preview, workers and cron jobs, backups, retention, partitions and launch hardening.', '1–3'],
    5 => ['App and partner API', 'API helpers and every /api/v1 and staff API endpoint with contract tests; app tokens; partner access.', '1, 4'],
    6 => ['ExamPrep and Resource Hub', 'Exam item bank and blueprints, predictions, essay feedback hooks, Resource Hub licences and affiliates.', '1–5'],
    7 => ['Realtime and MindGames', 'The realtime server, games between learners, leagues, tournaments, Q-Code Quest, word tiles and Q-Lang.', '1–5'],
    8 => ['Self-hosted AI platform', 'The AI gateway (guards, retrieval, prompts, metering, evals), the AI tutor and EdNet drafts — self-hosted models only.', '1–5'],
    9 => ['EdNet and schools at scale', 'Teacher planner, report comments, Ed-Connect, school seats and invoicing, SSO and the other EdNet v2 tools.', '1–5'],
    10 => ['Olympiad and code runner', 'Seasons, contests, judging, appeals and the sandboxed code runner for TechKids Elite and Genius.', '1–5, 7'],
    11 => ['Regional and ecosystem', 'Other languages and curricula, regional prices, the creator marketplace and the rest of phase 4.', 'all'],
];

/** Files that Stage 1 needs from earlier steps (the foundation's own functions, copy, emails and seeds). */
const STAGE1_EXTRAS = [
    'includes/consent_functions.php', 'includes/org_functions.php', 'tests/Unit/ConsentFunctionsTest.php', 'tests/Unit/OrgFunctionsTest.php',
    'templates/emails/otp.php', 'public/webhooks/termii.php', 'lang/en/admin.php', 'lang/en/parent.php', 'lang/en/school.php', 'lang/en/bands.php',
    'database/seeds/reference/bands.sql', 'database/seeds/demo/household_two_children.sql',
];

function stage_of(array $f): int
{
    $p = $f['path'];
    $st = $f['step'];
    $major = (int) explode('.', $st)[0];
    if (in_array($p, STAGE1_EXTRAS, true)) {
        return 1;
    }
    if ($f['kind'] === 'api' || str_starts_with($p, 'tests/Feature/Api/') || $st === '2.6' || in_array($p, ['includes/api_functions.php', 'tests/Unit/ApiFunctionsTest.php', 'includes/partner_functions.php', 'tests/Unit/PartnerFunctionsTest.php'], true)) {
        return 5;
    }
    if ($st === '2.3' || str_starts_with($p, 'ai-gateway/') || $p === 'config/ai.php') {
        return 8;
    }
    if (str_starts_with($p, 'lang/') && !str_starts_with($p, 'lang/en/')) {
        return 11;
    }
    if (in_array($st, ['0.8', '0.9', '0.10'], true) && !str_starts_with($p, 'services/') && !str_starts_with($p, 'tests/E2E/')) {
        return 1;
    }
    if (str_starts_with($p, 'tests/E2E/') || in_array($p, ['phpstan.neon', '.php-cs-fixer.dist.php', 'scripts/docs-drift.php', 'scripts/docs-pages.php'], true)
        || in_array($st, ['0.5', '0.6'], true) || ($f['kind'] === 'test' && $major === 0)) {
        return 2;
    }
    if (str_starts_with($p, 'infra/') || str_starts_with($p, 'services/workers/') || str_starts_with($p, 'services/supervisor/') || $p === 'scripts/backup.sh'
        || in_array($st, ['0.2', '0.3', '0.4', '3.6'], true) || str_starts_with($st, 'L.')) {
        return 4;
    }
    if ($major === 1) {
        return 3;
    }
    if (str_starts_with($p, 'services/code-runner/') || in_array($st, ['3.1', '3.2'], true)) {
        return 10;
    }
    if (str_starts_with($p, 'services/realtime/') || in_array($st, ['2.2', '3.3'], true)) {
        return 7;
    }
    return match ($st) {
        '2.1', '2.7' => 6,
        '2.4', '2.5', '3.4' => 9,
        default => 11,
    };
}

/* ---------------------------------------------------------------- write --------------------------------------- */
$count = fn (array $files, string $st): int => count(array_filter($files, fn ($f) => $f['status'] === $st));
$all = array_values($plan);
$md = [];
$md[] = '# IQSkool — Ideal File Set';
$md[] = '';
$md[] = '<!-- GENERATED by scripts/ideal-file-set.php from docs/file-plan.tsv (scaffold.py) and the files on disk — do not edit by hand. Run `composer files`; CI checks it. -->';
$md[] = '';
$md[] = '> Every file the complete IQSkool needs, by role and area, with its real status today, and the files still to write with their build step and purpose. The plan itself lives in `scaffold.py` ([file-structure.md](./file-structure.md) lists it by phase); build order: [a0_dev.md §2b](./a0_dev.md#2b-build-status-step-by-step-updated-19-nov-2026); what a customer can use: [functionality-summary.md](./functionality-summary.md).';
$md[] = '';
$md[] = '## How to read this';
$md[] = '';
$md[] = '| Status | Meaning |';
$md[] = '|---|---|';
$md[] = '| ✅ Built | Real code or content. |';
$md[] = '| 🟦 Working shell | A signed-in page that works (access, menu, plan check) and says what it will do; its tools come with the step named. |';
$md[] = '| ⬜ Placeholder | Planned and present as a scaffold file, not written yet — a file still needed. |';
$md[] = '| ❌ Missing | Planned but not on disk (CI\'s `scaffold.py --check` keeps this at 0). |';
$md[] = '';
$md[] = '## 1. Summary by role and area';
$md[] = '';
$md[] = '| Area | Planned | ✅ Built | 🟦 Shell | ⬜ Placeholder | ❌ Missing | Built share |';
$md[] = '|---|---|---|---|---|---|---|';
foreach ($byArea as $name => $files) {
    $md[] = $row([in_array($name, $first, true) ? "**$name**" : $name, count($files), $count($files, 'built'), $count($files, 'shell'), $count($files, 'placeholder'), $count($files, 'missing'), $pct($count($files, 'built'), count($files))]);
}
$md[] = $row(['**All files**', '**' . count($all) . '**', '**' . $count($all, 'built') . '**', '**' . $count($all, 'shell') . '**', '**' . $count($all, 'placeholder') . '**', '**' . $count($all, 'missing') . '**', '**' . $pct($count($all, 'built'), count($all)) . '**']);
$md[] = '';
$md[] = 'The learner and tutor rows count their pages. The functions, handlers, templates, content and tests behind those pages are counted in their own areas below.';
$md[] = '';

$md[] = '## 2. Learner and tutor pages still to finish';
$md[] = '';
$md[] = 'Every learner and tutor activity that runs on today\'s stack is built. The pages below wait for infrastructure or content from a later step, and say so on the page.';
$md[] = '';
$md[] = '| Page file | Status | Step | Purpose |';
$md[] = '|---|---|---|---|';
foreach ($first as $name) {
    foreach ($byArea[$name] ?? [] as $f) {
        if ($f['status'] !== 'built') {
            $md[] = $row(['`' . $f['path'] . '`', $f['status'] === 'shell' ? '🟦 Shell' : '⬜ Placeholder', $f['step'], $f['purpose']]);
        }
    }
}
$md[] = '';

$byStage = [];
foreach ($all as $f) {
    if ($f['status'] !== 'built') {
        $byStage[stage_of($f)][] = $f;
    }
}
ksort($byStage);
$md[] = '## 3. Build stages: the order to create what is still needed';
$md[] = '';
$md[] = 'Every file still needed belongs to one stage. A stage is cohesive (a reviewer can test it as a whole) and depends only on stages before it. Build them in order; within a stage, follow the build step.';
$md[] = '';
$md[] = '| Stage | Goal | Depends on | Files | Of which shells to finish |';
$md[] = '|---|---|---|---|---|';
foreach (BUILD_STAGES as $n => [$name, $goal, $deps]) {
    $files = $byStage[$n] ?? [];
    $md[] = $row(["**$n. $name**", $goal, $deps, count($files), $count($files, 'shell') ?: '—']);
}
$md[] = $row(['**All stages**', '', '', '**' . array_sum(array_map('count', $byStage)) . '**', '']);
$md[] = '';
foreach (BUILD_STAGES as $n => [$name]) {
    $files = $byStage[$n] ?? [];
    if ($files === []) {
        continue;
    }
    usort($files, fn ($a, $b) => strnatcmp($a['step'] . ' ' . $a['path'], $b['step'] . ' ' . $b['path']));
    $md[] = '<details><summary><b>Stage ' . $n . ' — ' . htmlspecialchars($name, ENT_NOQUOTES) . '</b> · ' . count($files) . ' files</summary>';
    $md[] = '';
    $md[] = '| File | Status | Step | Purpose |';
    $md[] = '|---|---|---|---|';
    foreach ($files as $f) {
        $md[] = $row(['`' . $f['path'] . '`', ['shell' => '🟦 Shell', 'placeholder' => '⬜ Placeholder', 'missing' => '❌ Missing'][$f['status']], $f['step'], $f['purpose']]);
    }
    $md[] = '';
    $md[] = '</details>';
    $md[] = '';
}

$md[] = '## 4. Files still needed, by area';
$md[] = '';
$md[] = 'The same files grouped by role and area (outside the learner and tutor pages): path, build step and what it is for.';
$md[] = '';
foreach ($byArea as $name => $files) {
    if (in_array($name, $first, true)) {
        continue;
    }
    $todo = array_values(array_filter($files, fn ($f) => $f['status'] !== 'built'));
    if ($todo === []) {
        continue;
    }
    usort($todo, fn ($a, $b) => [$a['step'], $a['path']] <=> [$b['step'], $b['path']]);
    $md[] = '<details><summary><b>' . htmlspecialchars($name, ENT_NOQUOTES) . '</b> — ' . count($todo) . ' still needed of ' . count($files) . '</summary>';
    $md[] = '';
    $md[] = '| File | Status | Step | Purpose |';
    $md[] = '|---|---|---|---|';
    foreach ($todo as $f) {
        $md[] = $row(['`' . $f['path'] . '`', ['shell' => '🟦 Shell', 'placeholder' => '⬜ Placeholder', 'missing' => '❌ Missing'][$f['status']], $f['step'], $f['purpose']]);
    }
    $md[] = '';
    $md[] = '</details>';
    $md[] = '';
}

$md[] = '## 5. Still needed, by build step';
$md[] = '';
$md[] = '| Step | Files still needed | Of which working shells |';
$md[] = '|---|---|---|';
$steps = [];
foreach ($all as $f) {
    if ($f['status'] !== 'built') {
        $steps[$f['step']] ??= ['n' => 0, 'shell' => 0];
        $steps[$f['step']]['n']++;
        $steps[$f['step']]['shell'] += $f['status'] === 'shell' ? 1 : 0;
    }
}
uksort($steps, fn ($a, $b) => strnatcmp(str_replace('L.', '1.9', $a), str_replace('L.', '1.9', $b)));
foreach ($steps as $step => $c) {
    $md[] = $row([$step, $c['n'], $c['shell'] ?: '—']);
}
$md[] = '';

$md[] = '## 6. Built outside the plan';
$md[] = '';
if ($unplanned === []) {
    $md[] = 'None — every file in the code folders is in the plan.';
} else {
    $md[] = 'These files exist but are not in `scaffold.py`. Add each one to the plan so it is counted and kept.';
    $md[] = '';
    foreach ($unplanned as $u) {
        $md[] = '- `' . $u . '`';
    }
}
$md[] = '';
$md[] = '## 7. Keeping this current';
$md[] = '';
$md[] = '1. A new file goes into `scaffold.py` first; run `python3 scaffold.py` (writes the placeholder and `docs/file-plan.tsv`).';
$md[] = '2. Write the file; its status changes from ⬜ to ✅ by itself (the scaffold\'s `STATUS: PLACEHOLDER` header line is gone).';
$md[] = '3. Run `composer files` and commit `docs/ideal-file-set.md`. CI fails if it is out of date.';
$md[] = '';

$out = implode("\n", $md) . "\n";
$file = IQS_ROOT . '/docs/ideal-file-set.md';
if ($check) {
    $same = is_file($file) && file_get_contents($file) === $out;
    echo $same ? "Ideal file set is up to date.\n" : "docs/ideal-file-set.md is out of date: run php scripts/ideal-file-set.php\n";
    exit($same ? 0 : 1);
}
file_put_contents($file, $out);
printf("Wrote docs/ideal-file-set.md (%d planned files: %d built, %d shells, %d placeholders, %d missing; %d unplanned).\n",
    count($all), $count($all, 'built'), $count($all, 'shell'), $count($all, 'placeholder'), $count($all, 'missing'), count($unplanned));
