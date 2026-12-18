<?php
/**
 * IQSkool — POST /api/v1/sync/batches: practice sets answered offline, sent by offline-sync.js when the connection
 * returns. Body (JSON): {"items": [{"client_id", "level", "subject", "topic", "answers": [0,2,1,…], "answered_at"}]}.
 * Auth: the learner's session cookie + X-CSRF-Token header. The server re-marks every set; a set already received
 * (same client_id) comes back as "duplicate", so retries are safe. Step 1.6 · docs/API.md §8 · QA-08
 */
declare(strict_types=1);

require __DIR__ . '/../../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Allow: POST');
    api_error(405, 'method_not_allowed');
}
$user = current_user();
$profile = $user !== null && in_array('learner', $user['roles'], true) ? current_learner_profile() : null;
if ($profile === null) {
    api_error(401, 'sign_in_required');
}
if (!csrf_verify()) {
    api_error(403, 'csrf_failed', 'Refresh the page and try again.');   // 403, not 419: some servers turn unknown codes into 500
}
if (!rate_limit('sync:' . $profile['id'], 30, 300)) {
    api_error(429, 'rate_limited');
}
$raw = (string) file_get_contents('php://input', false, null, 0, 200000);
$body = json_decode($raw, true);
if (!is_array($body) || !isset($body['items']) || !is_array($body['items'])) {
    api_error(400, 'bad_request', 'Send {"items": [...]}');
}
$results = sync_apply_batch($profile, $body['items']);
api_json(['data' => $results, 'applied' => count(array_filter($results, fn ($r) => $r['status'] === 'applied'))]);
