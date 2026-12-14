<?php
/**
 * IQSkool — old EdNet parents page (/parents): moved into the EdNet hub. Redirects to /ednet?tab=parents so old links keep working.
 * Roles: public · Step 0.6
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

redirect('/ednet?tab=parents');
