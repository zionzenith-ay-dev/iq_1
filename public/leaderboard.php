<?php
/**
 * IQSkool — public leaderboards (/leaderboard): upcoming contests with links to their event pages, and the top 10 of
 * each recent contest whose results are final. First names only (never surnames, schools or photos).
 * Roles: public · Step 3.1 · ol_public_contests(), ol_leaderboard()
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

public_page(['key' => 'leaderboard', 'title' => t('olympiad.lb_meta_title'), 'description' => t('olympiad.lb_meta_description')], function (): void {
    $list = site_safe(fn () => ol_public_contests(), ['upcoming' => [], 'recent' => []]); ?>
<section class="section"><div class="container">
  <h1><?= e(t('olympiad.lb_page_title')) ?></h1>
  <p class="lead"><?= e(t('olympiad.lb_page_lead')) ?></p>
  <h2><?= e(t('olympiad.lb_upcoming')) ?></h2>
  <?php if ($list['upcoming'] === []): ?><p class="muted"><?= e(t('olympiad.lb_upcoming_none')) ?></p><?php else: ?><ul class="list-plain"><?php foreach ($list['upcoming'] as $c): ?>
    <li class="row-card"><span><a href="/olympiad/event?slug=<?= e($c['slug']) ?>"><strong><?= e($c['name']) ?></strong></a><br><small class="muted"><?= e(t('bands.names.' . $c['division'])) ?> · <?= e(format_date($c['starts_at'], 'j M') . ' – ' . format_date($c['ends_at'], 'j M Y')) ?></small></span></li>
  <?php endforeach; ?></ul><?php endif; ?>
  <h2><?= e(t('olympiad.lb_recent')) ?></h2>
  <?php if ($list['recent'] === []): ?><p class="muted"><?= e(t('olympiad.lb_recent_none')) ?></p><?php endif; ?>
  <?php foreach ($list['recent'] as $c): $rows = ol_leaderboard($c, 10); if ($rows === []) { continue; } ?>
    <h3><a href="/olympiad/event?slug=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></h3>
    <?php view('partials/leaderboard', ['rows' => $rows, 'caption' => $c['name']]); ?>
  <?php endforeach; ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
