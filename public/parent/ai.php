<?php
/**
 * IQSkool — AI study helper (/parent/ai): for each child aged 12–17, whether the helper may answer their questions and
 * how much they used it in the last 30 days. The switch posts to /handlers/parent-ai-helper (records or withdraws the
 * ai_helper consent). Younger children only get teacher-written hints. Roles: parent · Step 2.3 · docs/ai-integration.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/ai', function (array $user): void {
    $kids = parent_ai_children($user); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('parent.ai_title')) ?></h2><p class="muted"><?= e(t('parent.ai_lead')) ?></p></section>
  <?php if ($kids === []): ?><section class="panel panel--empty"><?= icon('users', 'panel__empty-icon') ?><p><?= e(t('parent.ai_none')) ?></p></section><?php endif; ?>
  <ul class="list-plain">
  <?php foreach ($kids as $k): $c = $k['child']; ?>
    <li class="row-card">
      <span><strong><?= e($c['display_name']) ?></strong> <span class="chip<?= $k['on'] ? ' chip--win' : '' ?>"><?= e(t($k['on'] ? 'parent.ai_on' : 'parent.ai_off')) ?></span><br>
        <small class="muted"><?= e(t('parent.ai_use', ['c' => $k['conversations'], 'q' => $k['questions']])) ?></small></span>
      <form method="post" action="/handlers/parent-ai-helper"><?= csrf_field() ?><input type="hidden" name="child" value="<?= e($c['id']) ?>"><input type="hidden" name="on" value="<?= $k['on'] ? '0' : '1' ?>"><input type="hidden" name="return" value="/parent/ai">
        <button class="btn btn--<?= $k['on'] ? 'secondary' : 'primary' ?> btn--sm" type="submit"><?= e(t($k['on'] ? 'ai.guardian_disable' : 'ai.guardian_enable')) ?><span class="visually-hidden"> — <?= e($c['display_name']) ?></span></button></form>
    </li>
  <?php endforeach; ?>
  </ul>
<?php });
