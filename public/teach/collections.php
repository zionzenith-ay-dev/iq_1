<?php
/**
 * IQSkool — collections (/teach/collections): named lists of resources (worksheets, lesson plans, shared resources) for
 * a unit or a class, up to 50 each. Add from any resource page. Roles: teacher · Step 2.4 · ws_collections()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/collections', function (array $user): void {
    $collections = ws_collections($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.col_title')) ?></h2><p class="muted"><?= e(t('teach.col_lead')) ?></p>
    <form class="form form--inline" method="post" action="/handlers/collection-save"><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="field"><label for="col-name"><?= e(t('teach.col_new')) ?></label><input id="col-name" name="name" maxlength="120" required></div>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.col_create')) ?></button>
        <a class="btn btn--secondary" href="/teach/resources"><?= e(t('teach.res_title')) ?></a></div></form></section>
  <?php if ($collections === []): ?><section class="panel panel--empty"><p class="muted"><?= e(t('teach.col_none')) ?></p></section><?php endif; ?>
  <?php foreach ($collections as $c): ?>
  <section class="panel" aria-labelledby="col-<?= e($c['id']) ?>"><h2 class="panel__title" id="col-<?= e($c['id']) ?>"><?= e($c['name']) ?> <small class="muted"><?= e(t('teach.res_count', ['n' => count($c['items'])])) ?></small></h2>
    <?php if ($c['items'] === []): ?><p class="muted"><?= e(t('teach.col_empty')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($c['items'] as $key): $res = ws_resource($user, $key); if ($res === null) { continue; } ?>
      <li class="row-card"><span><a href="/teach/resource?key=<?= e(rawurlencode($key)) ?>"><strong><?= e($res['title']) ?></strong></a><br><small class="muted"><?= e(t('teach.res_by', ['name' => $res['author'] ?: 'IQSkool'])) ?></small></span>
        <form method="post" action="/handlers/collection-save"><?= csrf_field() ?><input type="hidden" name="action" value="remove"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><input type="hidden" name="key" value="<?= e($key) ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('teach.col_remove')) ?><span class="visually-hidden"> — <?= e($res['title']) ?></span></button></form></li>
    <?php endforeach; ?></ul>
    <form method="post" action="/handlers/collection-save"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= e($c['id']) ?>">
      <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('teach.col_delete_confirm')) ?>"><?= e(t('teach.col_delete')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></button></form>
  </section>
  <?php endforeach; ?>
<?php });
