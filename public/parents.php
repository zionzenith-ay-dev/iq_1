<?php
/**
 * IQSkool — audience page (/parents): problems, how IQSkool helps, getting started.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (parents)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'parents', 'title' => t('marketing.parents.meta.title'), 'description' => t('marketing.parents.meta.description')], function (): void {
    view('partials/audience', ['key' => 'parents']);
    view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
