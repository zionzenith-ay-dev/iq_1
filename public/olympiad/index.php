<?php
/**
 * IQSkool — the IQSkool Olympiad (/olympiad), part of MindGames: contests by age division, event pages (/olympiad/event) and
 * leaderboards.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (olympiad)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

public_page(['key' => 'olympiad', 'title' => t('marketing.olympiad.meta.title'), 'description' => t('marketing.olympiad.meta.description')], function (): void {
    view('sections/module-landing', ['code' => 'olympiad', 'copyKey' => 'olympiad', 'extra' => null]);
});
