<?php
/**
 * IQSkool — communities (/teach/connect, /teach/connect?c=<slug>): subject and regional groups for educators; start a
 * thread or reply. Posts with links, phone numbers or email addresses wait for review before others see them.
 * Roles: teacher · Step 2.4 · includes/ednet_connect_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/connect', function (array $user): void {
    $community = isset($_GET['c']) ? connect_community((string) $_GET['c']) : null;
    if ($community === null) {
        $list = connect_communities(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.cn_title')) ?></h2><p class="muted"><?= e(t('teach.cn_lead')) ?></p>
    <?php if ($list === []): ?><p class="muted"><?= e(t('teach.cn_none')) ?></p><?php endif; ?>
    <div class="grid grid--3"><?php foreach ($list as $c): ?>
      <article class="card"><h3 class="card__title"><a href="/teach/connect?c=<?= e($c['slug']) ?>"><?= e($c['name']) ?></a></h3>
        <p><?= e($c['description']) ?></p><p class="muted"><small><?= e(t('teach.cn_threads', ['n' => $c['posts']])) ?></small></p></article>
    <?php endforeach; ?></div>
    <p class="muted"><small><?= e(t('teach.cn_rules')) ?></small></p></section>
<?php
        return;
    }
    $threads = connect_posts($community['id'], $user['id']); ?>
  <section class="panel"><p class="eyebrow"><a href="/teach/connect"><?= e(t('teach.cn_title')) ?></a></p>
    <h2 class="panel__title"><?= e($community['name']) ?></h2><p class="muted"><?= e($community['description']) ?></p>
    <form class="form" method="post" action="/handlers/post-create"><?= csrf_field() ?><input type="hidden" name="c" value="<?= e($community['slug']) ?>">
      <div class="field"><label for="cn-body"><?= e(t('teach.cn_new')) ?></label><textarea id="cn-body" name="body" rows="3" maxlength="<?= e((string) CONNECT_POST_MAX) ?>" required></textarea></div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.cn_post')) ?></button></p></form>
    <p class="muted"><small><?= e(t('teach.cn_rules')) ?></small></p></section>
  <?php if ($threads === []): ?><section class="panel panel--empty"><p class="muted"><?= e(t('teach.cn_empty')) ?></p></section><?php endif; ?>
  <?php foreach ($threads as $th): ?>
  <article class="panel post" aria-labelledby="post-<?= e($th['id']) ?>">
    <p class="post__meta" id="post-<?= e($th['id']) ?>"><strong><?= e($th['author']) ?></strong> · <small class="muted"><?= e(format_date(substr((string) $th['created_at'], 0, 10))) ?></small>
      <?php if ($th['moderation'] === 'pending'): ?><span class="chip"><?= e(t('teach.cn_pending')) ?></span><?php endif; ?></p>
    <p><?= nl2br(e($th['body'])) ?></p>
    <?php foreach ($th['replies'] as $rp): ?>
      <div class="post post--reply"><p class="post__meta"><strong><?= e($rp['author']) ?></strong> · <small class="muted"><?= e(format_date(substr((string) $rp['created_at'], 0, 10))) ?></small>
        <?php if ($rp['moderation'] === 'pending'): ?><span class="chip"><?= e(t('teach.cn_pending')) ?></span><?php endif; ?></p><p><?= nl2br(e($rp['body'])) ?></p></div>
    <?php endforeach; ?>
    <?php if ($th['moderation'] === 'approved'): ?>
    <form class="form form--inline" method="post" action="/handlers/post-create"><?= csrf_field() ?><input type="hidden" name="c" value="<?= e($community['slug']) ?>"><input type="hidden" name="parent" value="<?= e($th['id']) ?>">
      <div class="field"><label for="rp-<?= e($th['id']) ?>"><?= e(t('teach.cn_reply')) ?><span class="visually-hidden"> — <?= e($th['author']) ?></span></label><input id="rp-<?= e($th['id']) ?>" name="body" maxlength="<?= e((string) CONNECT_POST_MAX) ?>" required></div>
      <div class="form-actions"><button class="btn btn--secondary btn--sm" type="submit"><?= e(t('teach.cn_reply_send')) ?></button></div></form>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
  <?php view('partials/report-concern', ['return' => '/teach/connect?c=' . $community['slug']]); ?>
<?php });
