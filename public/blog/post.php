<?php /** IQSkool — Blog post (/blog/post?slug=). No posts yet → 404 until the blog content exists. Roles: public · Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

http_response_code(404);
require IQS_ROOT . '/public/errors/404.php';
