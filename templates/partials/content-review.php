<?php
/**
 * Review actions for a studio lesson, question or lab. Vars: $kind (lesson|item|lab), $row (with id, status,
 * author_id, review_note?), $user. Authors send their own drafts; a different author approves or asks for changes.
 * Step 1.1
 */
declare(strict_types=1);
$mine = $row['author_id'] === $user['id'];
$uid = 'rv-' . substr(md5((string) $row['id']), 0, 8);
?>
<section class="panel">
  <h2 class="panel__title"><?= icon('check') ?> <?= e(t('author.status')) ?>: <span class="chip"><?= e(t('author.statuses.' . $row['status'])) ?></span></h2>
  <?php if (!empty($row['review_note'])): ?><p class="alert alert--warning"><strong><?= e(t('author.review_note')) ?>:</strong> <?= e((string) $row['review_note']) ?></p><?php endif; ?>
  <?php if ($row['status'] === 'draft' && $mine): ?>
    <form method="post" action="/handlers/content-submit-review"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="id" value="<?= e($row['id']) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t('author.submit')) ?></button></form>
  <?php elseif ($row['status'] === 'review' && !$mine): ?>
    <form class="form" method="post" action="/handlers/content-approve"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="id" value="<?= e($row['id']) ?>">
      <div class="field"><label for="<?= e($uid) ?>"><?= e(t('author.note')) ?></label><textarea id="<?= e($uid) ?>" name="note" rows="3"></textarea></div>
      <div class="form-actions"><button class="btn btn--primary" type="submit" name="decision" value="approve"><?= e(t('author.approve')) ?></button>
        <button class="btn btn--secondary" type="submit" name="decision" value="changes"><?= e(t('author.changes')) ?></button></div></form>
  <?php elseif ($row['status'] === 'review'): ?><p class="muted"><?= e(t('author.err_own_review')) ?></p><?php endif; ?>
  <?php if (in_array($row['status'], ['published', 'draft'], true)): ?>
    <form class="form-actions" method="post" action="/handlers/content-publish"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($kind) ?>"><input type="hidden" name="id" value="<?= e($row['id']) ?>">
      <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('author.retire')) ?></button></form>
  <?php endif; ?>
</section>
