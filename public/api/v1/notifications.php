<?php
/**
 * IQSkool — GET /api/v1/notifications: the token owner's in-app notifications (newest first, last 90 days) and the
 * unread count. ?unread=1 for unread only. Auth: app token with notifications:read. Step 1.4 / 2.6 · docs/API.md §8
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    header('Allow: GET');
    api_error(405, 'method_not_allowed');
}
$p = api_auth('notifications:read');
$items = array_map(fn ($n) => ['id' => $n['id'], 'created_at' => gmdate('c', (int) strtotime($n['created_at'] . ' UTC')), 'topic' => $n['topic'], 'title' => $n['title'],
    'body' => $n['body'], 'link' => $n['link'] ? url($n['link']) : null, 'read' => $n['read_at'] !== null], notify_list($p['user'], ($_GET['unread'] ?? '') === '1', 50));
api_json(['data' => $items, 'unread' => notify_unread_count($p['user'])]);
