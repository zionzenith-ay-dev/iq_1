<?php
/**
 * IQSkool — the announcement bar (ntf_announcements): live announcements for the top of every public page, and the
 * admin tools to add, schedule, end and archive them (/admin/announcements). Expired rows are kept as a record.
 * When the database is unreachable the bar falls back to the launch message in lang/en/marketing.php. Step 0.6 · PL-066
 */
declare(strict_types=1);

const ANNOUNCEMENT_TONES = ['info', 'promo', 'alert'];
const ANNOUNCEMENT_MAX_LIVE = 5;

/**
 * Announcements to show now, highest priority first (then newest). Falls back to the built-in launch message when the
 * database is down; an empty list (nothing live) hides the bar.
 * @return list<array{id: string, message: string, link_url: string, link_text: string, tone: string}>
 */
function announcements_live(): array
{
    static $live = null;
    if ($live !== null) {
        return $live;
    }
    $fallback = [['id' => 'fallback', 'message' => t('marketing.prelaunch'), 'link_url' => '', 'link_text' => '', 'tone' => 'info']];
    $rows = site_safe(fn () => db_all("SELECT id, message, link_url, link_text, tone FROM ntf_announcements
        WHERE status = 'active' AND starts_at <= UTC_TIMESTAMP(3) AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP(3))
        ORDER BY priority DESC, starts_at DESC LIMIT " . ANNOUNCEMENT_MAX_LIVE), null);   // sql: fixed fragment
    return $live = is_array($rows) ? $rows : $fallback;
}

/** Where an announcement is in its life: live, scheduled, expired or archived. */
function announcement_state(array $a, ?string $now = null): string
{
    $now ??= gmdate('Y-m-d H:i:s');
    if (($a['status'] ?? '') === 'archived') {
        return 'archived';
    }
    // Stored times carry milliseconds; compare to the second so "ended now" reads as expired straight away.
    if (substr((string) $a['starts_at'], 0, 19) > $now) {
        return 'scheduled';
    }
    return ($a['ends_at'] ?? null) !== null && substr((string) $a['ends_at'], 0, 19) <= $now ? 'expired' : 'live';
}

/** Every announcement for the admin page, live and scheduled first, then the record of past ones. */
function announcements_all(int $limit = 200): array
{
    $rows = db_all('SELECT a.*, u.display_name AS author FROM ntf_announcements a LEFT JOIN acc_users u ON u.id = a.created_by
        ORDER BY a.starts_at DESC LIMIT ' . max(1, min(500, $limit)));   // sql: fixed fragment
    $order = ['live' => 0, 'scheduled' => 1, 'expired' => 2, 'archived' => 3];
    foreach ($rows as &$r) {
        $r['state'] = announcement_state($r);
    }
    unset($r);
    usort($rows, fn ($a, $b) => [$order[$a['state']], -(int) $a['priority']] <=> [$order[$b['state']], -(int) $b['priority']]);
    return $rows;
}

/** A datetime-local value (UTC) as 'Y-m-d H:i:s', '' for empty, null when malformed. */
function announcement_time(string $v): ?string
{
    $v = trim($v);
    if ($v === '') {
        return '';
    }
    return preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $v) ? str_replace('T', ' ', $v) . ':00' : null;
}

/** Validate and store a new announcement (or update one when $input['id'] is set). */
function announcement_save(array $staff, array $input): array
{
    $message = trim((string) ($input['message'] ?? ''));
    $link = trim((string) ($input['link_url'] ?? ''));
    $linkText = trim((string) ($input['link_text'] ?? ''));
    $tone = (string) ($input['tone'] ?? 'info');
    $priority = filter_var($input['priority'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => -100, 'max_range' => 100]]);
    $starts = announcement_time((string) ($input['starts_at'] ?? ''));
    $ends = announcement_time((string) ($input['ends_at'] ?? ''));
    $errors = [];
    if (mb_strlen($message) < 5 || mb_strlen($message) > 240) {
        $errors['message'] = t('admin.an_message_err');
    }
    if ($link !== '' && !preg_match('#^(/[A-Za-z0-9/_\-?=&.%\#]*|https://[A-Za-z0-9.\-]+(/[A-Za-z0-9/_\-?=&.%\#]*)?)$#', $link)) {
        $errors['link_url'] = t('admin.an_link_err');
    }
    if (($link === '') !== ($linkText === '') || mb_strlen($linkText) > 60) {
        $errors['link_text'] = t('admin.an_link_text_err');
    }
    if (!in_array($tone, ANNOUNCEMENT_TONES, true)) {
        $errors['tone'] = t('admin.an_tone_err');
    }
    if ($priority === false) {
        $errors['priority'] = t('admin.an_priority_err');
    }
    if ($starts === null) {
        $errors['starts_at'] = t('admin.an_time_err');
    }
    $startsAt = $starts ?: gmdate('Y-m-d H:i:s');
    if ($ends === null || ($ends !== '' && $ends <= $startsAt)) {
        $errors['ends_at'] = t('admin.an_ends_err');
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = (string) ($input['id'] ?? '');
    $vals = [$message, $link, $linkText, $tone, (int) $priority, $startsAt, $ends ?: null];
    if ($id !== '' && db_one('SELECT id FROM ntf_announcements WHERE id = ?', [$id]) !== null) {
        db_exec("UPDATE ntf_announcements SET message = ?, link_url = ?, link_text = ?, tone = ?, priority = ?, starts_at = ?, ends_at = ?, status = 'active' WHERE id = ?", [...$vals, $id]);
        audit('admin.announcement_updated', 'staff', $staff['id'], 'announcement', $id);
        return ['ok' => true, 'id' => $id];
    }
    $id = uuid7();
    db_exec('INSERT INTO ntf_announcements (id, message, link_url, link_text, tone, priority, starts_at, ends_at, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, ...$vals, $staff['id']]);
    audit('admin.announcement_created', 'staff', $staff['id'], 'announcement', $id, ['starts_at' => $startsAt, 'ends_at' => $ends ?: null]);
    return ['ok' => true, 'id' => $id];
}

/** End a live announcement now (it stays on record as expired). */
function announcement_end(array $staff, string $id): bool
{
    $n = db_exec("UPDATE ntf_announcements SET ends_at = UTC_TIMESTAMP(3) WHERE id = ? AND status = 'active' AND (ends_at IS NULL OR ends_at > UTC_TIMESTAMP(3))", [$id]);
    if ($n > 0) {
        audit('admin.announcement_ended', 'staff', $staff['id'], 'announcement', $id);
    }
    return $n > 0;
}

/** Archive (hide) or restore an announcement. Rows are never deleted. */
function announcement_set_archived(array $staff, string $id, bool $archived): bool
{
    $n = db_exec('UPDATE ntf_announcements SET status = ? WHERE id = ?', [$archived ? 'archived' : 'active', $id]);
    if ($n > 0) {
        audit($archived ? 'admin.announcement_archived' : 'admin.announcement_restored', 'staff', $staff['id'], 'announcement', $id);
    }
    return $n > 0;
}
