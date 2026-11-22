<?php
/**
 * IQSkool — GET /api/v1/content-packs: offline content packs for the signed-in learner (session cookie; the service
 * worker calls it). Without parameters: the current packs for the learner's level and subjects they started
 * (level, subject, version, topics, bytes, sha256). With ?level=&subject=: that pack's JSON, with ETag (its sha256)
 * so an unchanged pack costs no data (304). Step 1.6 · docs/API.md §8 · includes/sync_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    api_error(405, 'method_not_allowed');
}
$user = current_user();
$profile = $user !== null && in_array('learner', $user['roles'], true) ? current_learner_profile() : null;
if ($profile === null) {
    api_error(401, 'sign_in_required', 'Sign in as a learner to download offline packs.');
}
$level = (string) ($_GET['level'] ?? '');
$subject = (string) ($_GET['subject'] ?? '');
if ($level === '' && $subject === '') {
    api_json(['data' => array_map(fn ($p) => ['level' => $p['level_code'], 'subject' => $p['subject_code'], 'version' => (int) $p['version'],
        'topics' => (int) $p['topics'], 'bytes' => (int) $p['bytes'], 'sha256' => $p['sha256'],
        'url' => '/api/v1/content-packs?level=' . rawurlencode($p['level_code']) . '&subject=' . rawurlencode($p['subject_code'])], pack_list_for($profile))]);
}
if (!preg_match('/^[a-z-]{3,30}$/', $level) || !preg_match('/^[a-z0-9-]{2,60}$/', $subject)) {
    api_error(400, 'bad_request', 'level and subject are required');
}
$pack = pack_body($level, $subject);
if ($pack === null) {
    api_error(404, 'not_found');
}
$etag = '"' . $pack['sha256'] . '"';
header('ETag: ' . $etag);
header('Cache-Control: private, max-age=0, must-revalidate');
if (trim((string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Type: application/json; charset=utf-8');
header('X-Pack-Version: ' . $pack['version']);
echo $pack['body'];
