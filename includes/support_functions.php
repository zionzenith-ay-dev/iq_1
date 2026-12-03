<?php
/**
 * IQSkool — support desk: tickets from the contact and school-demo forms, replies (emailed to the customer) and
 * internal notes, canned replies, read-only account look-up (audited), resending verification emails, school
 * onboarding requests. Support staff never see children's learning data or safeguarding cases.
 * Spec: docs/roles.md §3 (support) · docs/OPERATIONS.md (support SLAs)
 */
declare(strict_types=1);

const SUP_KINDS = ['contact', 'school_demo', 'support', 'billing', 'privacy'];
const SUP_STATUSES = ['new', 'open', 'pending', 'closed'];
/** First-response target in hours by ticket kind. */
const SUP_SLA_HOURS = ['privacy' => 24, 'billing' => 24, 'support' => 24, 'school_demo' => 48, 'contact' => 48];
/** Canned replies (lang keys under support.macros). */
const SUP_MACROS = ['thanks', 'verify_email', 'payment_help', 'privacy_request', 'school_demo'];

/**
 * Tickets for the desk: not closed by default, oldest first, with hours waiting and whether the first-response
 * target is missed. Filters: status (or "all"), kind.
 * @return list<array>
 */
function sup_queue(array $filters = [], int $limit = 100): array
{
    $where = [];
    $params = [];
    $status = (string) ($filters['status'] ?? '');
    if (in_array($status, SUP_STATUSES, true)) {
        $where[] = 't.status = ?';
        $params[] = $status;
    } elseif ($status !== 'all') {
        $where[] = "t.status <> 'closed'";
    }
    if (in_array($filters['kind'] ?? '', SUP_KINDS, true)) {
        $where[] = 't.kind = ?';
        $params[] = $filters['kind'];
    }
    $sql = "SELECT t.id, t.kind, t.status, t.name, t.email, t.organisation, t.subject, t.created_at, t.updated_at, a.display_name AS assignee,
                   TIMESTAMPDIFF(HOUR, t.created_at, UTC_TIMESTAMP()) AS hours_waiting,
                   (SELECT COUNT(*) FROM sup_ticket_messages m WHERE m.ticket_id = t.id AND m.author_type = 'staff' AND m.internal = 0) AS replies
            FROM sup_tickets t LEFT JOIN acc_users a ON a.id = t.assigned_to"
         . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where)) . ' ORDER BY t.created_at LIMIT ' . max(1, min(500, $limit));   // sql: fixed fragment
    $rows = db_all($sql, $params);
    foreach ($rows as &$r) {
        $r['overdue'] = (int) $r['replies'] === 0 && $r['status'] !== 'closed' && (int) $r['hours_waiting'] >= (SUP_SLA_HOURS[$r['kind']] ?? 24);
    }
    unset($r);
    return $rows;
}

/** One ticket with its messages (oldest first). The customer's original message is shown first. */
function sup_ticket(string $id): ?array
{
    $t = db_one('SELECT t.*, a.display_name AS assignee FROM sup_tickets t LEFT JOIN acc_users a ON a.id = t.assigned_to WHERE t.id = ?', [$id]);
    if ($t !== null) {
        $t['messages'] = db_all('SELECT m.*, u.display_name AS author_name FROM sup_ticket_messages m LEFT JOIN acc_users u ON u.id = m.author_id
                                 WHERE m.ticket_id = ? ORDER BY m.created_at', [$id]);
    }
    return $t;
}

/**
 * Reply to a ticket (emailed to the customer) or add an internal note, and set its status. The ticket is assigned to
 * the first person who handles it. Audited.
 * @return array{ok:bool, error?:string, emailed?:bool}
 */
function sup_reply(array $staff, string $ticketId, string $body, bool $internal, string $status): array
{
    $t = db_one('SELECT * FROM sup_tickets WHERE id = ?', [$ticketId]);
    if ($t === null) {
        return ['ok' => false, 'error' => t('support.ticket_missing')];
    }
    $body = trim($body);
    if (mb_strlen($body) < 2) {
        return ['ok' => false, 'error' => t('support.body_needed')];
    }
    $status = in_array($status, ['open', 'pending', 'closed'], true) ? $status : ($internal ? $t['status'] : 'pending');
    db_tx(function () use ($staff, $t, $body, $internal, $status): void {
        db_exec("INSERT INTO sup_ticket_messages (id, ticket_id, author_type, author_id, body, internal) VALUES (?, ?, 'staff', ?, ?, ?)",
            [uuid7(), $t['id'], $staff['id'], mb_substr($body, 0, 10000), $internal ? 1 : 0]);
        db_exec('UPDATE sup_tickets SET status = ?, assigned_to = COALESCE(assigned_to, ?) WHERE id = ?', [$status, $staff['id'], $t['id']]);
    });
    $emailed = false;
    if (!$internal && $t['email']) {
        $lines = array_merge(["Hi {$t['name']},"], preg_split('/\R{2,}/', $body) ?: [$body], ['— ' . $staff['name'] . ', IQSkool support']);
        $emailed = mail_send((string) $t['email'], 'Re: ' . $t['subject'], implode("\n\n", $lines) . "\n\nReply to this email to continue.",
            mail_html_layout('Reply from IQSkool support', $lines));
    }
    if (!$internal && $t['user_id']) {
        notify_in_app('user', (string) $t['user_id'], 'support', t('account.n_support', ['subject' => $t['subject']]), mb_substr($body, 0, 200));
    }
    audit($internal ? 'support.note' : 'support.reply', 'staff', $staff['id'], 'ticket', $t['id'], ['status' => $status, 'emailed' => $emailed]);
    return ['ok' => true, 'emailed' => $emailed];
}

/**
 * Read-only account look-up by email (exact) or name. Shows status and roles, never learning data. Audited.
 * @return list<array>
 */
function sup_user_lookup(array $staff, string $q): array
{
    $q = trim($q);
    if (mb_strlen($q) < 3) {
        return [];
    }
    $rows = str_contains($q, '@')
        ? db_all('SELECT id, display_name, email, role_primary, status, email_verified_at, created_at, last_login_at, deletion_due_at FROM acc_users WHERE email = ? LIMIT 5', [mb_strtolower($q)])
        : db_all("SELECT id, display_name, email, role_primary, status, email_verified_at, created_at, last_login_at, deletion_due_at FROM acc_users
                  WHERE display_name LIKE ? AND role_primary <> 'learner' ORDER BY created_at DESC LIMIT 20", ['%' . addcslashes($q, '%_') . '%']);
    foreach ($rows as &$r) {
        $r['children'] = count(child_list_for_guardian($r['id']));
        $r['has_2fa'] = auth_mfa_factor($r['id']) !== null;
        $r['open_tickets'] = (int) (db_one("SELECT COUNT(*) AS n FROM sup_tickets WHERE (user_id = ? OR email = ?) AND status <> 'closed'", [$r['id'], (string) $r['email']])['n'] ?? 0);
    }
    unset($r);
    audit('support.lookup', 'staff', $staff['id'], 'user', count($rows) === 1 ? $rows[0]['id'] : null, ['by' => str_contains($q, '@') ? 'email' : 'name', 'found' => count($rows)]);
    return $rows;
}

/** Resend the verification email to an account whose email is not confirmed yet. */
function sup_resend_verification(array $staff, string $userId): bool
{
    $u = auth_find_user($userId);
    if ($u === null || $u['email_verified_at'] !== null || empty($u['email']) || !rate_limit('resend-verify:' . $userId, 3, 3600)) {
        return false;
    }
    auth_send_verification($userId);
    audit('support.resend_verification', 'staff', $staff['id'], 'user', $userId);
    return true;
}

/** School onboarding: open demo requests and schools waiting for verification. */
function sup_schools(): array
{
    return [
        'requests' => sup_queue(['kind' => 'school_demo'], 100),
        'unverified' => org_list(['unverified' => true], 50),
    ];
}

/** Help centre articles as staff see them: slug, category and title, from lang/en/help.php. */
function sup_help_articles(): array
{
    $out = [];
    foreach ((array) trans_raw('help.articles') as $slug => $a) {
        $out[] = ['slug' => (string) $slug, 'category' => (string) $a['category'], 'title' => (string) $a['title'], 'paragraphs' => count((array) $a['body'])];
    }
    return $out;
}
