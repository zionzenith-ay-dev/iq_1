<?php
/**
 * IQSkool — Developer dashboard: user guides (/dev/guides?doc=<slug>). Renders one of the project's guides from docs/
 * (the list in lang/en/dev.php → guides) with md_html(); without ?doc= it lists them all. Only listed files can be
 * opened. Local and staging only (404 in production); needs the developer key where one is set.
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (!dev_hub_enabled()) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
if (!dev_access_ok()) {
    redirect('/dev');
}
header('Cache-Control: no-store');
$guides = dev_guides();
$slug = is_string($_GET['doc'] ?? null) ? $_GET['doc'] : '';
$guide = $guides[$slug] ?? null;
if ($slug !== '' && $guide === null) {
    http_response_code(404);
}
$md = $guide !== null ? (string) @file_get_contents(IQS_ROOT . '/' . $guide['file']) : '';
$md = (string) preg_replace('/\A#\s+.+\R/', '', $md);   // the page title replaces the file's own H1

dev_page(['title' => $guide['title'] ?? t('dev.guides_title'), 'current' => $guide !== null ? '/dev/guides?doc=' . $slug : '/dev/guides'], function () use ($guides, $guide, $md, $slug): void { ?>
  <?php if ($guide === null): ?>
    <h1><?= e(t('dev.guides_title')) ?></h1>
    <?php if ($slug !== ''): ?><p class="alert alert--error" role="alert"><?= e(t('dev.guide_missing')) ?></p><?php endif; ?>
    <p class="muted"><?= e(t('dev.guides_lead')) ?></p>
    <ul class="dev-guides"><?php foreach ($guides as $s => $g): ?><li><a href="/dev/guides?doc=<?= e($s) ?>"><?= icon('book') ?><span><strong><?= e($g['title']) ?></strong><small><?= e($g['group']) ?></small></span></a></li><?php endforeach; ?></ul>
  <?php else: ?>
    <p class="dev-crumb"><a href="/dev/guides"><?= e(t('dev.guides_title')) ?></a> › <?= e($guide['group']) ?></p>
    <h1><?= e($guide['title']) ?></h1>
    <p class="muted"><?= e(t('dev.guide_source', ['file' => $guide['file']])) ?></p>
    <article class="dev-card prose dev-guide"><?= md_html($md) ?></article>
  <?php endif; ?>
<?php });
