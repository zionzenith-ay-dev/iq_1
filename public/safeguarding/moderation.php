<?php
/** IQSkool — moderation (/safeguarding/moderation): EdNet posts held by filters or reports, with the text, community and author; approve to publish or remove. Roles: safeguarding · Step 3.4 (PL-071) */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/safeguarding/moderation', function (array $user): void {
    $status = in_array($_GET['status'] ?? '', ['approved', 'removed'], true) ? (string) $_GET['status'] : 'pending';
    $counts = sg_moderation_counts();
    $items = sg_moderation_items($status); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('console.mod.title')) ?></h2><p class="muted"><?= e(t('console.mod.lead')) ?></p>
    <nav class="diary__stages" aria-label="<?= e(t('console.mod.title')) ?>"><?php foreach (t_list('console.mod.tabs') as $k => $label): ?><a class="chip<?= $k === $status ? ' chip--pro' : '' ?>" href="/safeguarding/moderation?status=<?= e($k) ?>"<?= $k === $status ? ' aria-current="page"' : '' ?>><?= e($label) ?> · <?= e((string) (int) ($counts[$k] ?? 0)) ?></a> <?php endforeach; ?></nav>
    <?php if ($items === []): ?><?php view('partials/empty-state', ['text' => t('console.mod.none')]); ?><?php endif; ?>
    <ul class="list-plain"><?php foreach ($items as $q): ?>
      <li class="row-card row-card--block"><p><span class="chip"><?= e(console_label('console.mod.reasons', (string) $q['reason'])) ?></span>
          <?php if ($q['classifier_score'] !== null): ?><small class="muted"><?= e(t('console.mod.score', ['n' => round((float) $q['classifier_score'], 2)])) ?></small><?php endif; ?>
          <small class="muted"> · <?= e(format_date((string) $q['created_at'])) ?><?= $q['community'] ? ' · ' . e(t('console.mod.in', ['community' => $q['community']])) : '' ?><?= $q['author'] ? ' · ' . e(t('console.mod.by', ['author' => $q['author']])) : '' ?></small></p>
        <blockquote class="mod-quote"><?= nl2br(e(mb_strimwidth((string) $q['body'], 0, 600, '…'))) ?></blockquote>
        <?php if ($status === 'pending'): ?><form class="inline-form" method="post" action="/handlers/moderation"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($q['id']) ?>">
          <button class="btn btn--primary btn--sm" type="submit" name="decision" value="approved"><?= e(t('console.mod.approve')) ?></button>
          <button class="btn btn--secondary btn--sm" type="submit" name="decision" value="removed"><?= e(t('console.mod.remove')) ?></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
<?php });
