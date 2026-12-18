<?php
/**
 * IQSkool — code files that were deleted or moved in earlier releases. An upload that copies files over an old copy
 * (cPanel File Manager, FTP) leaves these behind; a stale page can then shadow the new one (an old
 * public/q-fit-academy.php in front of public/q-fit-academy/index.php showed a missing copy key) or keep an
 * old admin page reachable. scripts/stale-files.php lists and removes them. Add a path here whenever a file in
 * public/, includes/, templates/, lang/, config/ or scripts/ is deleted or moved. Step 0.4 · docs/deployment.md
 */
declare(strict_types=1);

return [
    'includes/ednet_marketplace_functions.php',
    'public/admin/affiliates.php',
    'public/admin/content/courses.php',
    'public/admin/content/items.php',
    'public/admin/content/labs.php',
    'public/admin/content/lessons.php',
    'public/admin/content/levels.php',
    'public/admin/content/skills.php',
    'public/admin/exams.php',
    'public/admin/games.php',
    'public/admin/moderation.php',
    'public/admin/olympiad.php',
    'public/admin/orders.php',
    'public/admin/quests.php',
    'public/admin/refunds.php',
    'public/admin/safeguarding.php',
    'public/admin/support.php',
    'public/creator.php',
    'public/parent/library.php',
    'public/q-fit-academy.php',
    'public/sponsor.php',
    'public/teach/cpd/course.php',
    'public/teach/cpd/index.php',
    'templates/menus.php',
    'templates/partials/audience.php',
    'templates/partials/ednet-tabs.php',
];
