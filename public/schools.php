<?php
/**
 * IQSkool — old EdNet schools page (/schools): moved into the EdNet hub. Redirects to /ednet?tab=schools so old links keep working.
 * Roles: public · Step 0.6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

redirect('/ednet?tab=schools');
