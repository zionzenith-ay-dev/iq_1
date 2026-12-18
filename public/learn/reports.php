<?php
/**
 * IQSkool — learner: my reports (/learn/reports?type=&days=). Children see their own study, MindGames and Olympiad
 * reports; only an adult learner (18) can share. Roles: learner · Step 1.5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/reports', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('report.empty', ['name' => strtok((string) $user['name'], ' ')])) . '</p></section>';
        return;
    }
    $type = in_array($_GET['type'] ?? '', REPORT_TYPES, true) ? (string) $_GET['type'] : 'study';
    $report = report_build($type, $profile, (int) ($_GET['days'] ?? 30));
    view('partials/report-controls', ['action' => '/learn/reports', 'type' => $type, 'days' => $report['days'], 'children' => null, 'child' => null]);
    echo '<section class="panel">';
    view('partials/report', ['report' => $report, 'public' => false]);
    echo '</section>';
});
