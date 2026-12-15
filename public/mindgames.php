<?php
/**
 * IQSkool — MindGames landing page (/mindgames): "What you get" as one card per game with its own play link
 * (partials/game-picks, PL-069; the IQSkool Olympiad as a wide flagship card), then the
 * leaderboards (#leaderboards: tabs for the Weekly Challenge, Monthly League and Olympiad top 10, from the database),
 * how it works, safety and questions.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (mindgames) · Boards: mg_public_boards(), partials/mindgames-boards
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$boards = site_safe(fn () => mg_public_boards(), []);
public_page(['key' => 'mindgames', 'title' => t('marketing.mindgames.meta.title'), 'description' => t('marketing.mindgames.meta.description')], function () use ($boards): void {
    view('sections/module-landing', ['code' => 'mindgames', 'copyKey' => 'mindgames', 'replaceFeatures' => function (): void {
        view('partials/game-picks', ['k' => 'marketing.mindgames']);
    }, 'extra' => function () use ($boards): void {
        view('partials/mindgames-boards', ['boards' => $boards]);
    }]);
});
