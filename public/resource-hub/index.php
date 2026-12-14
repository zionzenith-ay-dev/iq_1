<?php
/**
 * IQSkool — Resource Hub (/resource-hub): hero, what you get, "a library that grows with your child", then sample
 * resources (eBooks, eWorkbooks, ed-tools, software — IQSkool's own and partner picks). The page ends there.
 * Rules: partner (affiliate) links are never shown here; detail pages (/resource-hub/item) show them to signed-in adults only.
 * Roles: public · Step 0.6 (library and purchases in 2.7) · Spec: docs/resource-hub.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

public_page(['key' => 'resources', 'title' => t('marketing.resources.meta.title'), 'description' => t('marketing.resources.meta.description')], function (): void {
    view('sections/module-landing', ['code' => 'resources', 'copyKey' => 'resources', 'endAfterExtra' => true,
        'extra' => function (): void { view('partials/resource-samples'); }]);
});
