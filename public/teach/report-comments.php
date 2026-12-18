<?php
/**
 * IQSkool — report-card comments (/teach/report-comments?class=&term=): draft a comment for every learner from their
 * last 90 days and class work (rule-based, from real progress — no third-party AI), edit, save and approve. Approved
 * comments are final for the term. Roles: teacher · Step 2.4 · ws_report_comments(), ws_comment_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/report-comments', function (array $user): void {
    $classes = classes_for($user['id']);
    if ($classes === []) {
        echo '<section class="panel panel--empty"><p>' . e(t('teach.home_no_classes')) . '</p></section>';
        return;
    }
    $classId = (string) ($_GET['class'] ?? $classes[0]['id']);
    $term = preg_match('#^\d{4}/\d{2} T[123]$#', (string) ($_GET['term'] ?? '')) ? (string) $_GET['term'] : ws_term();
    $data = ws_report_comments($user, $classId, $term);
    if ($data === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('classroom.err_class')) . '</p></section>';
        return;
    }
    $missing = count(array_filter($data['items'], fn ($i) => $i['comment'] === null));
    $approved = count(array_filter($data['items'], fn ($i) => $i['comment'] !== null && $i['comment']['approved_at'] !== null)); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.cm_title')) ?></h2><p class="muted"><?= e(t('teach.cm_lead')) ?></p>
    <form class="form form--inline" method="get" action="/teach/report-comments">
      <div class="field"><label for="cm-class"><?= e(t('teach.res_assign_class')) ?></label>
        <select id="cm-class" name="class"><?php foreach ($classes as $c): ?><option value="<?= e($c['id']) ?>"<?= $c['id'] === $classId ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select></div>
      <div class="field"><label for="cm-term"><?= e(t('teach.cm_term')) ?></label><input id="cm-term" name="term" value="<?= e($term) ?>" pattern="\d{4}/\d{2} T[123]"></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.gb_show')) ?></button></div></form>
    <p><?= e(t('teach.cm_progress', ['approved' => $approved, 'total' => count($data['items'])])) ?></p>
    <?php if ($missing > 0): ?>
    <form method="post" action="/handlers/report-comment-approve"><?= csrf_field() ?><input type="hidden" name="action" value="draft"><input type="hidden" name="class" value="<?= e($classId) ?>"><input type="hidden" name="term" value="<?= e($term) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t('teach.cm_draft_all', ['n' => $missing])) ?></button></form>
    <p class="muted"><small><?= e(t('teach.cm_draft_note')) ?></small></p>
    <?php endif; ?></section>
  <?php foreach ($data['items'] as $i => $item): $c = $item['comment']; $done = $c !== null && $c['approved_at'] !== null; ?>
  <section class="panel" aria-labelledby="cm-<?= e((string) $i) ?>"><h3 class="panel__title" id="cm-<?= e((string) $i) ?>"><?= e($item['learner']['display_name']) ?>
      <?php if ($done): ?><span class="chip chip--success"><?= e(t('teach.cm_approved')) ?></span><?php elseif ($c): ?><span class="chip"><?= e(t('teach.cm_draft')) ?></span><?php endif; ?></h3>
    <form class="form" method="post" action="/handlers/report-comment-approve"><?= csrf_field() ?>
      <input type="hidden" name="class" value="<?= e($classId) ?>"><input type="hidden" name="term" value="<?= e($term) ?>"><input type="hidden" name="learner" value="<?= e($item['learner']['id']) ?>">
      <div class="field"><label for="cm-text-<?= e((string) $i) ?>"><?= e(t('teach.cm_comment')) ?></label>
        <textarea id="cm-text-<?= e((string) $i) ?>" name="text" rows="4" maxlength="1500"><?= e((string) ($c['final_text'] ?? $c['draft'] ?? '')) ?></textarea></div>
      <p class="form-actions"><button class="btn btn--secondary btn--sm" type="submit" name="action" value="save"><?= e(t('teach.cm_save')) ?></button>
        <button class="btn btn--primary btn--sm" type="submit" name="action" value="approve"><?= e(t($done ? 'teach.cm_reapprove' : 'teach.cm_approve')) ?></button></p>
    </form></section>
  <?php endforeach; ?>
<?php });
