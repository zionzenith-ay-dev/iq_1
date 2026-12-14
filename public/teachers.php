<?php
/**
 * IQSkool — old EdNet teachers page (/teachers): moved into the EdNet hub. Redirects to /ednet?tab=teachers so old links keep working.
 * Roles: public · Step 0.6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

redirect('/ednet?tab=teachers');
