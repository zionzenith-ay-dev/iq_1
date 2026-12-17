<?php
/**
 * IQSkool — public-site helpers: modules, navigation, safe data loading, contact and demo requests,
 * search, sitemap and status checks.
 * Spec: docs/a0_dev.md step 0.6 · docs/page-features.md
 */
declare(strict_types=1);

/** The learner and educator modules plus the Resource Hub, in display order. The Olympiad is part of MindGames. */
function site_modules(): array
{
    return [
        'studymate' => ['url' => '/studymate', 'icon' => '📘', 'color' => 'studymate'],
        'techkids' => ['url' => '/techkids',  'icon' => '💻', 'color' => 'techkids'],
        'examprep' => ['url' => '/examprep',  'icon' => '📝', 'color' => 'examprep'],
        'mindgames' => ['url' => '/mindgames', 'icon' => '♟️', 'color' => 'mindgames'],
        'ednet' => ['url' => '/ednet',     'icon' => '🎓', 'color' => 'ednet'],
        'resources' => ['url' => '/resource-hub', 'icon' => '📚', 'color' => 'resources'],
    ];
}

/** A module or a part of one (the Olympiad belongs to MindGames: 'parent' names the module it sits in). */
function site_module(string $code): array
{
    return site_modules()[$code] ?? ['olympiad' => ['url' => '/olympiad', 'icon' => '🏆', 'color' => 'olympiad', 'parent' => 'mindgames']][$code];
}

/** The EdNet hub tabs (/ednet): key => [label copy key, icon]. The old /parents, /schools and /teachers pages open these tabs. */
function ednet_hub_tabs(): array
{
    return ['main' => ['common.nav.ednet_main', 'layers'], 'parents' => ['common.nav.parents', 'heart'],
            'schools' => ['common.nav.schools', 'building'], 'teachers' => ['common.nav.teachers', 'briefcase']];
}

/** The EdNet tab to open from ?tab= (schools or specialists, teachers or etutors; unknown values open the main tab). */
function ednet_hub_tab(mixed $tab): string
{
    $alias = ['specialists' => 'schools', 'etutors' => 'teachers'];   // the tabs' display names (PL-064)
    $tab = is_string($tab) ? ($alias[$tab] ?? $tab) : '';
    return isset(ednet_hub_tabs()[$tab]) ? $tab : 'main';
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
    foreach (db_all('SELECT code, name, full_name FROM ep_exams WHERE active = 1 AND kind = \'external\' AND (name LIKE ? OR full_name LIKE ?) LIMIT 20', [$like, $like]) as $r) {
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
            $checks['cache'] = (bool) redis_connect()->ping();
        } catch (Throwable) {
            $checks['cache'] = false;
        }
    }
    return $checks;
}

/** Every public URL for sitemap.xml and the smoke test. */
function site_public_urls(): array
{
    $urls = ['/', '/products', '/studymate', '/techkids', '/techkids/courses', '/examprep', '/olympiad', '/mindgames', '/ednet',
             '/resource-hub', '/pricing-v2', '/curriculum', '/how-it-works', '/about', '/careers',
             '/contact', '/help', '/blog', '/search', '/status', '/changelog', '/newsletter', '/q-fit-academy', '/q-fit-academy/media', '/q-fit-academy/events', '/q-fit-academy/register', '/get-a-tutor', '/faq', '/start', '/roadmap',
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

// --- Newsletter (adults only, double opt-in) -----------------------------------------------------------------------

const NEWSLETTER_PENDING_DAYS = 30;

/**
 * Sign an adult up (or re-send the confirmation). Always looks the same from outside, so the form never reveals
 * whether an address is already on the list. A confirmed address is left alone; an unsubscribed one starts again as
 * pending. Sends one email with a confirm link. @return string the raw link token (tests), '' when nothing was sent.
 */
function newsletter_subscribe(string $email, string $source = 'footer'): string
{
    $email = mb_strtolower(trim($email));
    $row = db_one('SELECT id, status FROM mkt_newsletter_subscribers WHERE email = ?', [$email]);
    if ($row !== null && $row['status'] === 'confirmed') {
        return '';
    }
    $raw = bin2hex(random_bytes(32));
    $hash = hash('sha256', $raw, true);
    $consent = t('marketing.newsletter.consent');
    $id = $row['id'] ?? uuid7();
    if ($row === null) {
        db_exec('INSERT INTO mkt_newsletter_subscribers (id, email, token_hash, source, consent_text, ip_hash) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $email, $hash, mb_substr($source, 0, 32), $consent, client_ip_hash()]);
    } else {
        db_exec("UPDATE mkt_newsletter_subscribers SET status = 'pending', token_hash = ?, consent_text = ?, ip_hash = ?, created_at = CURRENT_TIMESTAMP(3),
                 confirmed_at = NULL, unsubscribed_at = NULL WHERE id = ?", [$hash, $consent, client_ip_hash(), $row['id']]);
    }
    mail_send_template($email, 'newsletter-confirm', ['url' => url('/newsletter?token=' . $raw)]);
    emit_event('newsletter.subscribed', 'newsletter', $id, ['source' => $source]);
    return $raw;
}

/** The sign-up a link token belongs to, or null. */
function newsletter_find(string $raw): ?array
{
    if (!preg_match('/^[a-f0-9]{64}$/', $raw)) {
        return null;
    }
    return db_one('SELECT id, email, status, created_at FROM mkt_newsletter_subscribers WHERE token_hash = ?', [hash('sha256', $raw, true)]);
}

/** Confirm from the emailed link (pending links expire after NEWSLETTER_PENDING_DAYS). */
function newsletter_confirm(string $raw): bool
{
    $row = newsletter_find($raw);
    if ($row === null || $row['status'] === 'unsubscribed') {
        return false;
    }
    if ($row['status'] === 'confirmed') {
        return true;
    }
    return db_exec("UPDATE mkt_newsletter_subscribers SET status = 'confirmed', confirmed_at = CURRENT_TIMESTAMP(3)
                    WHERE id = ? AND status = 'pending' AND created_at > DATE_SUB(CURRENT_TIMESTAMP(3), INTERVAL ? DAY)",
        [$row['id'], NEWSLETTER_PENDING_DAYS]) > 0;
}

/** Unsubscribe from the link in any newsletter email. Works at any time, needs no sign-in. */
function newsletter_unsubscribe(string $raw): bool
{
    $row = newsletter_find($raw);
    if ($row === null) {
        return false;
    }
    db_exec("UPDATE mkt_newsletter_subscribers SET status = 'unsubscribed', unsubscribed_at = COALESCE(unsubscribed_at, CURRENT_TIMESTAMP(3)) WHERE id = ?", [$row['id']]);
    return true;
}

/**
 * Retention: delete sign-ups never confirmed within NEWSLETTER_PENDING_DAYS, and replace the address of anyone who
 * unsubscribed more than 30 days ago with a one-way hash (kept only so a re-subscribe starts fresh). Returns rows changed.
 */
function newsletter_retention(): int
{
    $n = db_exec("DELETE FROM mkt_newsletter_subscribers WHERE status = 'pending' AND created_at < DATE_SUB(CURRENT_TIMESTAMP(3), INTERVAL ? DAY)", [NEWSLETTER_PENDING_DAYS]);
    $n += db_exec("UPDATE mkt_newsletter_subscribers SET email = CONCAT('erased:', SHA2(email, 256)), ip_hash = NULL
                   WHERE status = 'unsubscribed' AND unsubscribed_at < DATE_SUB(CURRENT_TIMESTAMP(3), INTERVAL 30 DAY) AND email NOT LIKE 'erased:%'");
    return $n;
}
