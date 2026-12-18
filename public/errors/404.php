<?php
/** IQSkool — 404 error page. Works when included by another page or served directly (Nginx error_page). Step 0.6 */
declare(strict_types=1);

require_once __DIR__ . '/../../includes/bootstrap.php';

if (!headers_sent()) {
    http_response_code(404);
}
$errorCode = '404';
require __DIR__ . '/_error.php';
