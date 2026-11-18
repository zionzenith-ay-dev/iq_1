<?php
/** IQSkool — EdNet: my credentials (/teach/certificates): course certificates and CPD hours. Roles: teacher, tutor · Step 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/certificates', function (array $user): void {
    view('partials/certificates-list', ['user' => $user]);
});
