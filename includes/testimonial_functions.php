<?php
/**
 * IQSkool — testimonials (mkt_testimonials): parent and student testimonials for public pages (first on /ednet), and
 * the admin tools to add, edit, order, archive and restore them (/admin/testimonials). PL-070.
 * Honesty policy: a sample (is_sample = 1) is always labelled "Sample" on the page; a real testimonial needs the
 * person's consent (consent_at). When the database is unreachable the section is simply left out.
 */
declare(strict_types=1);

const TESTIMONIAL_AUDIENCES = ['parents', 'students'];
const TESTIMONIAL_PAGES = ['ednet'];

/**
 * Active testimonials for a page, by audience then sort order. Empty when there are none or the database is down.
 * @return list<array{id: string, audience: string, quote: string, who: string, place: string, is_sample: int}>
 */
function testimonials_for(string $page): array
{
    $rows = site_safe(fn () => db_all("SELECT id, audience, quote, who, place, is_sample FROM mkt_testimonials
        WHERE page = ? AND status = 'active' ORDER BY FIELD(audience, 'parents', 'students'), sort_order, created_at LIMIT 24", [$page]), []);
    return is_array($rows) ? array_map(fn ($r) => ['is_sample' => (int) $r['is_sample']] + $r, $rows) : [];
}

/** Every testimonial for the admin page: active first, then archived. */
function testimonials_all(): array
{
    return db_all("SELECT t.*, u.display_name AS author FROM mkt_testimonials t LEFT JOIN acc_users u ON u.id = t.created_by
        ORDER BY t.status = 'archived', t.page, FIELD(t.audience, 'parents', 'students'), t.sort_order, t.created_at LIMIT 300");
}

/** Validate and store a testimonial (an update when $input['id'] names one). */
function testimonial_save(array $staff, array $input): array
{
    $quote = trim((string) ($input['quote'] ?? ''));
    $who = trim((string) ($input['who'] ?? ''));
    $place = trim((string) ($input['place'] ?? ''));
    $audience = (string) ($input['audience'] ?? '');
    $page = (string) ($input['page'] ?? 'ednet');
    $sample = !empty($input['is_sample']);
    $consent = !empty($input['consent']);
    $order = filter_var($input['sort_order'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => -999, 'max_range' => 999]]);
    $errors = [];
    if (mb_strlen($quote) < 10 || mb_strlen($quote) > 400) {
        $errors['quote'] = t('admin.ts_quote_err');
    }
    if (mb_strlen($who) < 3 || mb_strlen($who) > 80) {
        $errors['who'] = t('admin.ts_who_err');
    }
    if (mb_strlen($place) > 60) {
        $errors['place'] = t('admin.ts_place_err');
    }
    if (!in_array($audience, TESTIMONIAL_AUDIENCES, true)) {
        $errors['audience'] = t('admin.ts_audience_err');
    }
    if (!in_array($page, TESTIMONIAL_PAGES, true)) {
        $errors['page'] = t('admin.ts_page_err');
    }
    if ($order === false) {
        $errors['sort_order'] = t('admin.ts_order_err');
    }
    if (!$sample && !$consent) {
        $errors['consent'] = t('admin.ts_consent_err');   // a real testimonial is published only with the person's consent
    }
    if ($errors !== []) {
        return ['ok' => false, 'errors' => $errors];
    }
    $id = (string) ($input['id'] ?? '');
    $existing = $id !== '' ? db_one('SELECT id, consent_at FROM mkt_testimonials WHERE id = ?', [$id]) : null;
    $consentAt = $sample ? null : ($existing['consent_at'] ?? gmdate('Y-m-d H:i:s'));
    $vals = [$page, $audience, $quote, $who, $place, $sample ? 1 : 0, $consentAt, (int) $order];
    if ($existing !== null) {
        db_exec('UPDATE mkt_testimonials SET page = ?, audience = ?, quote = ?, who = ?, place = ?, is_sample = ?, consent_at = ?, sort_order = ? WHERE id = ?', [...$vals, $id]);
        audit('admin.testimonial_updated', 'staff', $staff['id'], 'testimonial', $id, ['sample' => $sample]);
        return ['ok' => true, 'id' => $id];
    }
    $id = uuid7();
    db_exec('INSERT INTO mkt_testimonials (id, page, audience, quote, who, place, is_sample, consent_at, sort_order, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$id, ...$vals, $staff['id']]);
    audit('admin.testimonial_created', 'staff', $staff['id'], 'testimonial', $id, ['sample' => $sample]);
    return ['ok' => true, 'id' => $id];
}

/** Archive (hide) or restore a testimonial. Rows are never deleted. */
function testimonial_set_archived(array $staff, string $id, bool $archived): bool
{
    $n = db_exec('UPDATE mkt_testimonials SET status = ? WHERE id = ?', [$archived ? 'archived' : 'active', $id]);
    if ($n > 0) {
        audit($archived ? 'admin.testimonial_archived' : 'admin.testimonial_restored', 'staff', $staff['id'], 'testimonial', $id);
    }
    return $n > 0;
}
