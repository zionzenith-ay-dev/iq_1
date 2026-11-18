<?php
/**
 * IQSkool — audience page (/teachers): problems, how IQSkool helps, getting started.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (teachers)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'teachers', 'title' => t('marketing.teachers.meta.title'), 'description' => t('marketing.teachers.meta.description')], function (): void {
    view('partials/audience', ['key' => 'teachers']);
    view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
