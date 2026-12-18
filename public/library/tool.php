<?php
/**
 * IQSkool — Tool launcher (/library/tool?item=): a learning tool from the learner's library with what it does; it opens
 * here once published (file_ref). Roles: learner · Step 2.7 · Spec: docs/resource-hub.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/library/tool', function (array $user): void {
    $profile = current_learner_profile();
    $item = $profile ? rh_library_item($profile, (string) ($_GET['item'] ?? '')) : null;
    if ($item === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('learner.library_not_found')) . '</p><a class="btn btn--secondary" href="/library">' . e(t('learner.reader_back')) . '</a></section>';
        return;
    }
    $href = (string) ($item['file_ref'] ?? '');
    $launch = str_starts_with($href, '/') && !str_starts_with($href, '//') ? $href : ''; ?>
  <section class="panel"><p class="eyebrow"><a href="/library"><?= e(t('learner.reader_back')) ?></a></p>
    <h2 class="panel__title"><?= e($item['title']) ?></h2><p><?= e($item['summary']) ?></p><p class="muted"><?= e(t('learner.tool_lead')) ?></p>
    <?php if ($launch !== ''): ?><a class="btn btn--primary" href="<?= e($launch) ?>"><?= e(t('learner.library_open_tool')) ?></a>
    <?php else: ?><p class="alert alert--warning"><?= e(t('learner.library_soon')) ?></p><?php endif; ?></section>
<?php });
