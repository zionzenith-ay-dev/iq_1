<?php
/**
 * IQSkool — public read-only TechKids portfolio (/portfolio?t=…), opened from a link a guardian (or adult learner)
 * created: first name only, project stories, milestones, skills and counts; noindex; expires; can be turned off.
 * Roles: public (link holder) · Step 1.3 · Spec: includes/techkids_functions.php tk_portfolio_share_open()
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

header('X-Robots-Tag: noindex, nofollow');
header('Referrer-Policy: no-referrer');
$profile = site_safe(fn () => tk_portfolio_share_open((string) ($_GET['t'] ?? '')), null);
$view = $profile !== null ? tk_portfolio_view($profile) : null;
if ($view === null) {
    http_response_code(404);
}
$name = $profile !== null ? (string) strtok((string) $profile['display_name'], ' ') : '';
public_page(['key' => 'shared-portfolio', 'title' => t('learner.portfolio_public_title', ['name' => $name ?: 'TechKids']) . ' | IQSkool', 'noindex' => true, 'css' => ['dashboard']], function () use ($view, $name): void { ?>
<section class="section"><div class="container">
  <?php if ($view === null): ?>
    <div class="prose"><h1><?= e(t('learner.portfolio_title')) ?></h1><p class="lead"><?= e(t('learner.portfolio_public_invalid')) ?></p>
      <p><a class="btn btn--primary" href="/techkids"><?= e(t('report.shared_cta')) ?></a></p></div>
  <?php else: ?>
    <header class="tk-head tk-head--public">
      <div class="tk-head__text"><p class="tk-head__eyebrow"><?= icon('code') ?> <?= e(t('learner.tk_eyebrow')) ?></p>
        <h1 class="tk-head__title"><?= e(t('learner.portfolio_public_title', ['name' => $name])) ?></h1>
        <p class="tk-head__lead"><?= e(t('learner.portfolio_public_lead', ['name' => $name])) ?></p></div>
      <dl class="tk-head__stats"><?php foreach (['modules', 'projects', 'pages', 'portfolio'] as $k): ?><div class="tk-stat"><dt><?= e(t('learner.tk_stat_' . $k)) ?></dt><dd><?= e($view['stats'][$k]) ?></dd></div><?php endforeach; ?></dl>
    </header>
    <?php if ($view['items'] === []): ?><p class="panel"><?= e(t('learner.portfolio_public_empty')) ?></p>
    <?php else: view('partials/tk-portfolio', ['view' => $view]); endif; ?>
    <p class="alert tk-public-note"><?= icon('shield') ?> <?= e(t('learner.portfolio_public_safe')) ?></p>
  <?php endif; ?>
</div></section>
<?php });
