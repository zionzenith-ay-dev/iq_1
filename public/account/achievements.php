<?php
/** IQSkool — achievements (/account/achievements): certificates earned and CPD hours. Roles: all signed-in · Step 0.8 / 2.4 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/achievements', function (array $user): void {
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t('dashboard.empty_text')) . '</p><a class="btn btn--primary" href="/learn/reports">' . e(t('report.types.olympiad')) . '</a></section>';
        return;
    }
    view('partials/certificates-list', ['user' => $user]);
});
