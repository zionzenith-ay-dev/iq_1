<?php
/**
 * IQSkool — mindgames landing page (/mindgames).
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (mindgames)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'mindgames', 'title' => t('marketing.mindgames.meta.title'), 'description' => t('marketing.mindgames.meta.description')], function (): void {
    view('sections/module-landing', ['code' => 'mindgames', 'copyKey' => 'mindgames', 'extra' => null]);
});
