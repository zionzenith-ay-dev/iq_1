<?php
/**
 * IQSkool — EdNet hub (/ednet): the heroes for Main EdTech, Parents, Specialists and eTutors on the page, then tabs that
 * hold only each role's "What you get" (the Specialists tab also lists open Ed-specialist programmes with "Add to cart",
 * PL-070), then testimonials. The school demo request form opens in a pop-up from the Main EdTech hero (#demo, posts to
 * /handlers/school-demo-request). ?tab= opens a tab (the old /parents, /schools and /teachers pages redirect here).
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (ednet, ednet.hub, parents, schools, teachers)
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

csrf_token();   // start the session before any output (the school demo form needs a CSRF token)
[$errors, $old] = form_state('school_demo');
$tab = ednet_hub_tab($_GET['tab'] ?? null);
$specialists = array_values(array_filter(site_safe(fn () => mentoring_browse(), []), fn ($o) => (int) $o['mentees'] < (int) $o['max_mentees']));
public_page(['key' => 'ednet', 'title' => t('marketing.ednet.meta.title'), 'description' => t('marketing.ednet.meta.description')], function () use ($tab, $errors, $old, $specialists): void {
    view('partials/ednet-hub', ['tab' => $tab, 'errors' => $errors, 'old' => $old, 'specialists' => $specialists]);
});
