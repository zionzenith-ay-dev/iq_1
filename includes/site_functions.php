<?php
/**
 * IQSkool — public-site helpers: modules, navigation, safe data loading, contact and demo requests,
 * search, sitemap and status checks.
 * Spec: docs/a0_dev.md step 0.6 · docs/page-features.md
 */
declare(strict_types=1);

/** The six learner/educator modules plus the Resource Hub, in display order. */
function site_modules(): array
{
    return [
        'studymate' => ['url' => '/studymate', 'icon' => '📘', 'color' => 'studymate'],
        'techkids'  => ['url' => '/techkids',  'icon' => '💻', 'color' => 'techkids'],
        'examprep'  => ['url' => '/examprep',  'icon' => '📝', 'color' => 'examprep'],
        'mindgames' => ['url' => '/mindgames', 'icon' => '♟️', 'color' => 'mindgames'],
        'olympiad'  => ['url' => '/olympiad',  'icon' => '🏆', 'color' => 'olympiad'],
        'ednet'     => ['url' => '/ednet',     'icon' => '🎓', 'color' => 'ednet'],
        'resources' => ['url' => '/resource-hub', 'icon' => '📚', 'color' => 'resources'],
    ];
}

/** Run a data loader; on database failure log it and return $default so the page still renders. */
function site_safe(callable $loader, mixed $default = []): mixed
{
    if (!db_available()) {
        return $default;
    }
    try {
        return $loader();
    } catch (Throwable $e) {
        app_log('error', 'public_data_failed', ['message' => $e->getMessage()]);
        return $default;
    }
}

/** Store a contact or school-demo request as a support ticket. Returns the ticket ID. */
function site_create_ticket(string $kind, array $data): string
{
    $id = uuid7();
    db_tx(function () use ($id, $kind, $data): void {
        db_exec('INSERT INTO sup_tickets (id, kind, name, email, phone, organisation, role, learners_count, subject, message, request_id)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $kind, $data['name'], $data['email'] ?? null, $data['phone'] ?? null, $data['organisation'] ?? null,
             $data['role'] ?? null, $data['learners_count'] ?? null, $data['subject'], $data['message'], request_id()]);
        emit_event('support.ticket.created', 'ticket', $id, ['kind' => $kind]);
    });
    audit('support.ticket.create', 'public', null, 'ticket', $id, ['kind' => $kind]);
    return $id;
}

/** Simple public search across courses, subjects, exams and Resource Hub items. */
function site_search(string $q): array
{
    $q = trim($q);
    if (mb_strlen($q) < 2) {
        return [];
    }
    $like = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $q) . '%';
    $results = [];
    foreach (db_all("SELECT slug, title, summary FROM tk_courses WHERE status = 'published' AND (title LIKE ? OR summary LIKE ?) ORDER BY sort_order LIMIT 20", [$like, $like]) as $r) {
        $results[] = ['type' => 'techkids', 'title' => $r['title'], 'summary' => $r['summary'], 'url' => '/techkids/course?slug=' . rawurlencode($r['slug'])];
    }
    foreach (db_all('SELECT s.level_code, s.name, l.name AS level_name FROM cur_subjects s JOIN cur_levels l ON l.code = s.level_code WHERE s.active = 1 AND s.name LIKE ? ORDER BY l.sort_order, s.sort_order LIMIT 20', [$like]) as $r) {
        $results[] = ['type' => 'studymate', 'title' => $r['name'] . ' — ' . $r['level_name'], 'summary' => '', 'url' => '/studymate/' . $r['level_code']];
    }
    foreach (db_all('SELECT code, name, full_name FROM ep_exams WHERE active = 1 AND (name LIKE ? OR full_name LIKE ?) LIMIT 20', [$like, $like]) as $r) {
        $results[] = ['type' => 'examprep', 'title' => $r['name'], 'summary' => $r['full_name'], 'url' => '/examprep/exam?slug=' . rawurlencode($r['code'])];
    }
    foreach (db_all("SELECT slug, title, summary FROM rs_items WHERE status IN ('published','coming_soon') AND (title LIKE ? OR summary LIKE ?) LIMIT 20", [$like, $like]) as $r) {
        $results[] = ['type' => 'resources', 'title' => $r['title'], 'summary' => $r['summary'], 'url' => '/resource-hub/item?slug=' . rawurlencode($r['slug'])];
    }
    return $results;
}

/** Health of each dependency for /status. */
function site_status(): array
{
    $checks = ['web' => true, 'database' => db_available()];
    $redisUrl = (string) config('redis.url');
    if ($redisUrl !== '' && class_exists('Redis')) {
        try {
            $parts = parse_url($redisUrl);
            $r = new Redis();
            $checks['cache'] = $r->connect($parts['host'] ?? '127.0.0.1', (int) ($parts['port'] ?? 6379), 1.0) && $r->ping();
        } catch (Throwable) {
            $checks['cache'] = false;
        }
    }
    return $checks;
}

/** Every public URL for sitemap.xml and the smoke test. */
function site_public_urls(): array
{
    $urls = ['/', '/studymate', '/techkids', '/techkids/courses', '/examprep', '/olympiad', '/mindgames', '/ednet',
             '/resource-hub', '/pricing', '/how-it-works', '/parents', '/schools', '/teachers', '/about', '/careers',
             '/contact', '/help', '/blog', '/search', '/status', '/changelog',
             '/legal/terms', '/legal/privacy', '/legal/cookies', '/legal/children-privacy', '/legal/refunds', '/legal/acceptable-use'];
    foreach (site_safe(fn () => curriculum_levels(), []) as $l) {
        $urls[] = '/studymate/' . $l['code'];
    }
    foreach (site_safe(fn () => techkids_courses(), []) as $c) {
        $urls[] = '/techkids/course?slug=' . $c['slug'];
    }
    foreach (site_safe(fn () => examprep_exams(), []) as $x) {
        $urls[] = '/examprep/exam?slug=' . $x['code'];
    }
    foreach (site_safe(fn () => rh_items(), []) as $i) {
        $urls[] = '/resource-hub/item?slug=' . $i['slug'];
    }
    return $urls;
}
