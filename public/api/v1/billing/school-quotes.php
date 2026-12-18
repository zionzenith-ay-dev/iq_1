<?php
/**
 * IQSkool — POST /api/v1/billing/school-quotes: issue an invoice for school seats (bank transfer). Body (JSON):
 * {"org": "<id>", "seats": 120, "po": "PO-2026-14"}. Auth: a school administrator's session + X-CSRF-Token.
 * Returns the invoice number, totals and due date. Step 2.5 · docs/API.md §8 · billing_school_invoice()
 */
declare(strict_types=1);

require __DIR__ . '/../../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    api_error(405, 'method_not_allowed');
}
$user = current_user();
if ($user === null) {
    api_error(401, 'sign_in_required');
}
if (!csrf_verify()) {
    api_error(403, 'csrf_failed', 'Refresh the page and try again.');
}
$body = json_decode((string) file_get_contents('php://input', false, null, 0, 10000), true);
$org = is_array($body) && in_array('school', $user['roles'], true) ? school_for_admin($user, (string) ($body['org'] ?? '')) : null;
if ($org === null) {
    api_error(403, 'forbidden');
}
if (!rate_limit('school-quote:' . $user['id'], 10, 3600)) {
    api_error(429, 'rate_limited');
}
$r = billing_school_invoice($user, $org, is_int($body['seats'] ?? null) ? $body['seats'] : 0, (string) ($body['po'] ?? ''));
if (!$r['ok']) {
    api_error(422, 'invalid', $r['error']);
}
$i = $r['invoice'];
api_json(['data' => ['id' => $i['id'], 'number' => $i['number'], 'status' => $i['status'], 'currency' => $i['currency'], 'total_minor' => (int) $i['total_minor'],
    'tax_minor' => (int) $i['tax_minor'], 'due_at' => $i['due_at'], 'po_number' => $i['po_number']]], 201);
