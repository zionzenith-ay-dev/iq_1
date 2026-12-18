<?php
/**
 * IQSkool — GET /api/v1/resource-hub/affiliate-click?item=<slug>: record a signed-in adult's click on a partner pick and
 * redirect to the partner with our click token. Learners and visitors never reach partner sites (SG-09): they get 403.
 * The partner receives only the random token (subid), never who clicked. Step 2.7 · docs/resource-hub.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    api_error(405, 'method_not_allowed');
}
$user = current_user();
if ($user === null || !rh_can_see_affiliate_links()) {
    api_error(403, 'adults_only', 'Partner links are for signed-in parents and educators.');
}
if (!rate_limit('aff-click:' . $user['id'], 60, 3600)) {
    api_error(429, 'rate_limited');
}
$target = aff_click($user, (string) ($_GET['item'] ?? ''));
if ($target === null) {
    api_error(404, 'not_found');
}
header('Referrer-Policy: no-referrer');
header('Location: ' . $target, true, 302);
exit;
