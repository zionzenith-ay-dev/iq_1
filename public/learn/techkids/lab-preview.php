<?php
/**
 * IQSkool — code-lab preview (/learn/techkids/lab-preview?id=…): the learner's own page as a standalone document,
 * shown in a sandboxed frame on /learn/techkids/lab. Its own headers: no scripts at all (CSP default-src 'none' +
 * sandbox), styles and data: images only, frameable only by IQSkool pages. Roles: the project's learner · Step 1.3
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

$user = require_login();
$profile = current_learner_profile();
$p = $profile !== null ? tk_lab_project($profile, (string) ($_GET['id'] ?? '')) : null;
if ($p === null) {
    http_response_code(404);
    exit;
}
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; img-src data:; frame-ancestors 'self'; sandbox");
header('X-Frame-Options: SAMEORIGIN');
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
echo tk_lab_document((string) $p['code']);
