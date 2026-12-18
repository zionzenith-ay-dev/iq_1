<?php
/** IQSkool — safeguarding queue (/safeguarding): open reports by risk with response-time timers. Roles: safeguarding · Step 0.10 · SG-11 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/safeguarding', function (array $user): void {
    $risk = (string) ($_GET['risk'] ?? '');
    $rows = sg_queue(['risk' => $risk]);
    $c = sg_queue_counts();
    view('partials/sg-queue', ['rows' => $rows, 'counts' => $c, 'risk' => $risk, 'action' => '/safeguarding']);
});
