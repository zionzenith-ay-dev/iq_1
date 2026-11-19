<?php
/**
 * IQSkool — My library (/library): eBooks, eWorkbooks and tools the learner's plan includes for their age, plus items a
 * parent or school added (until their end date), with reading progress. Only IQSkool's own items — no shopping or
 * affiliate links for learners (SG-09). Roles: learner · Step 2.7 · Spec: docs/resource-hub.md · includes/resourcehub_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/library', function (array $user): void {
    $profile = current_learner_profile();
    $items = $profile ? rh_library($profile) : []; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.library_title')) ?></h2><p class="muted"><?= e(t('learner.library_lead')) ?></p>
    <?php if ($items === []): ?><p><?= e(t('learner.library_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($items as $it): $pct = (int) ($it['progress']['percent'] ?? 0); ?>
      <li class="row-card"><span><strong><?= e($it['title']) ?></strong><br><small class="muted"><?= e($it['summary']) ?></small><br>
        <small><?= e(t($it['source'] === 'plan' ? 'learner.library_from_plan' : 'learner.library_from_purchase')) ?><?= $it['expires_at'] ? ' · ' . e(t('learner.library_until', ['date' => format_date(substr((string) $it['expires_at'], 0, 10))])) : '' ?><?= $pct ? ' · ' . e(t('learner.library_pct', ['pct' => $pct])) : '' ?></small></span>
        <?php if ($it['kind'] === 'book'): ?><a class="btn btn--<?= $pct ? 'secondary' : 'primary' ?> btn--sm" href="/library/read?item=<?= e(rawurlencode($it['slug'])) ?><?= $pct && $pct < 100 ? '&amp;ch=' . e((int) $it['progress']['position']) : '' ?>"><?= e(t($pct && $pct < 100 ? 'learner.library_continue' : 'learner.library_read')) ?></a>
        <?php else: ?><a class="btn btn--secondary btn--sm" href="/library/tool?item=<?= e(rawurlencode($it['slug'])) ?>"><?= e(t('learner.library_open_tool')) ?></a><?php endif; ?></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php });
