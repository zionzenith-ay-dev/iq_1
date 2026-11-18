<?php
/**
 * IQSkool — ednet landing page (/ednet).
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (ednet)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'ednet', 'title' => t('marketing.ednet.meta.title'), 'description' => t('marketing.ednet.meta.description')], function (): void {
    view('sections/module-landing', ['code' => 'ednet', 'copyKey' => 'ednet', 'extra' => null]);
});
