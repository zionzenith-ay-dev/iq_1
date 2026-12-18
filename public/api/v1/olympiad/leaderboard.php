<?php
/**
 * IQSkool — GET /api/v1/olympiad/leaderboard?contest=<slug>&limit=20: a contest's public leaderboard (rank, first name,
 * score, award) once results are final; before that, an empty list with "final": false. Public, cached for 5 minutes.
 * Step 3.1 · docs/API.md §8
 */
declare(strict_types=1);

require __DIR__ . '/../../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    api_error(405, 'method_not_allowed');
}
if (!rate_limit('ol-lb:' . bin2hex(client_ip_hash()), 120, 3600)) {
    api_error(429, 'rate_limited');
}
$c = ol_public_contest((string) ($_GET['contest'] ?? ''));
if ($c === null) {
    api_error(404, 'not_found');
}
header('Cache-Control: public, max-age=300');
api_json(['data' => ['contest' => ['slug' => $c['slug'], 'name' => $c['name'], 'starts_at' => $c['starts_at'], 'ends_at' => $c['ends_at'], 'division' => $c['division']],
    'final' => $c['final'], 'leaderboard' => $c['final'] ? ol_leaderboard($c, max(1, min(100, (int) ($_GET['limit'] ?? 20)))) : []]]);
