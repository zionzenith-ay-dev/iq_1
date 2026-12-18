<?php
/**
 * IQSkool — /healthz: a small JSON answer for load balancers and uptime monitors (200 ok, 503 degraded). It reports
 * only whether the web server, database and cache respond: no versions, hosts or personal data. Human status page:
 * /status. Spec: docs/observability.md · docs/security-qa-checklist.md SQ-O01
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$h = ops_health();
http_response_code($h['status'] === 'ok' ? 200 : 503);
header('Content-Type: application/json');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex');
echo json_encode($h, JSON_UNESCAPED_SLASHES);
