<?php
/** IQSkool — author home (/author): drafts, reviewer feedback, work waiting for my review. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author', function (array $user): void {
    $s = cnt_author_summary($user);
    $queue = cnt_review_queue($user);
    $drafts = cnt_my_drafts($user); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('edit') ?> <?= e(t('author.home_title')) ?></h2>
    <p class="muted"><?= e(t('author.home_lead')) ?></p>
    <div class="stats stats--small"><?php foreach (['drafts' => 'stat_drafts', 'in_review' => 'stat_in_review', 'published' => 'stat_published', 'to_review' => 'stat_to_review'] as $k => $l): ?>
      <div class="stat"><p class="stat__label"><?= e(t('author.' . $l)) ?></p><p class="stat__value"><?= e($s[$k]) ?></p></div><?php endforeach; ?></div>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/author/lessons?new=1"><?= e(t('author.new_lesson')) ?></a>
      <a class="btn btn--secondary btn--sm" href="/author/items?new=1"><?= e(t('author.new_item')) ?></a>
      <a class="btn btn--secondary btn--sm" href="/author/labs?new=1"><?= e(t('author.new_lab')) ?></a></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.to_review')) ?></h2>
    <?php if ($queue === []): ?><p class="muted"><?= e(t('author.nothing_to_review')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($queue as $q): ?>
      <li class="row-card"><span><span class="chip"><?= e(t('author.kind_' . $q['kind'])) ?></span> <strong><?= e($q['title']) ?></strong><br><small class="muted"><?= e(format_date($q['at'], 'j M H:i')) ?></small></span>
        <a class="btn btn--primary btn--sm" href="<?= e($q['url']) ?>"><?= e(t('author.open')) ?><span class="visually-hidden"> — <?= e($q['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.my_work')) ?></h2>
    <?php if ($drafts === []): ?><p class="muted"><?= e(t('author.no_drafts')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($drafts as $d): ?>
      <li class="row-card"><span><span class="chip"><?= e(t('author.statuses.' . $d['status'])) ?></span> <span class="chip"><?= e(t('author.kind_' . $d['kind'])) ?></span> <strong><?= e((string) $d['title']) ?></strong>
        <?php if (!empty($d['review_note'])): ?><br><small><?= e(t('author.review_note')) ?>: <?= e((string) $d['review_note']) ?></small><?php endif; ?></span>
        <a href="<?= e($d['url']) ?>"><?= e(t('author.open')) ?><span class="visually-hidden"> — <?= e((string) $d['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
