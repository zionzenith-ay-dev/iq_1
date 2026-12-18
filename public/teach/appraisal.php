<?php
/**
 * IQSkool — EdNet: my appraisal (/teach/appraisal, /teach/appraisal?id=…). Educators see their appraisals, write their
 * self-review against the framework, add evidence and development goals, read the appraiser's signed review and
 * acknowledge it. Anyone can start a private self-appraisal. Roles: teacher, tutor · Step 3.4 · docs/ARCHITECTURE.md §8.6
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/appraisal', function (array $user): void {
    $id = (string) ($_GET['id'] ?? '');
    $a = $id !== '' ? appraisal_get($id) : null;
    $access = $a ? appraisal_access($user, $a) : null;
    if ($a === null || !in_array($access, ['educator', 'self'], true)) {
        $list = appraisal_list_for_educator($user['id']); ?>
      <section class="panel panel--hero">
        <div><h2 class="panel__title"><?= e(t('appraisal.mine')) ?></h2><p class="muted"><?= e(t('appraisal.lead')) ?></p></div>
        <form method="post" action="/handlers/appraisal-self-start"><?= csrf_field() ?><button class="btn btn--primary" type="submit"><?= icon('target') ?> <?= e(t('appraisal.self_start')) ?></button></form>
      </section>
      <?php if ($list === []): ?><section class="panel panel--empty"><?= icon('target', 'panel__empty-icon') ?><p><?= e(t('appraisal.none')) ?></p></section><?php endif; ?>
      <ul class="list-plain"><?php foreach ($list as $r): $st = $r['manager_signed_at'] && $r['status'] !== 'signed_off' ? 'awaiting_ack' : $r['status']; ?>
        <li class="row-card"><span><strong><?= e($r['cycle_name']) ?></strong><br><small class="muted"><?= e($r['org_name']) ?> · <?= e(t('appraisal.appraiser')) ?>: <?= e($r['appraiser_name']) ?> · <?= e(t('appraisal.closes', ['date' => format_date($r['closes_on'])])) ?></small></span>
          <span><span class="chip"><?= e(t("appraisal.statuses.$st")) ?></span> <a class="btn btn--secondary btn--sm" href="/teach/appraisal?id=<?= e($r['id']) ?>"><?= e(t('appraisal.open')) ?></a></span></li>
      <?php endforeach; ?></ul>
    <?php return; }
    $editable = $a['status'] !== 'signed_off' && ($access === 'self' || $a['self_submitted_at'] === null);
    $courses = cpd_course_options(); ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><?= e($a['org_name']) ?></p><h2 class="panel__title"><?= e($a['cycle_name']) ?></h2>
      <p class="muted"><?= e(t('appraisal.appraiser')) ?>: <?= e($a['appraiser_name']) ?> · <?= e(t('appraisal.closes', ['date' => format_date($a['closes_on'])])) ?></p></div>
    <span><span class="chip chip--step"><?= e(t('appraisal.statuses.' . ($a['manager_signed_at'] && $a['status'] !== 'signed_off' ? 'awaiting_ack' : $a['status']))) ?></span>
      <button class="btn btn--secondary btn--sm no-print" type="button" data-print><?= e(t('appraisal.print')) ?></button></span>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('appraisal.self_review')) ?></h2>
    <?php if ($editable): ?>
      <form class="form" method="post" action="/handlers/appraisal-self-save"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
        <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => $a['ratings']['self'] ?? [], 'notes' => $a['ratings']['self_notes'] ?? [], 'readonly' => false]); ?>
        <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="save"><?= e(t('appraisal.save')) ?></button>
          <button class="btn btn--primary" type="submit" name="action" value="submit"><?= e(t($access === 'self' ? 'appraisal.complete_self' : 'appraisal.submit_self')) ?></button></div>
      </form>
    <?php else: ?>
      <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => $a['ratings']['self'] ?? [], 'notes' => $a['ratings']['self_notes'] ?? [], 'readonly' => true]); ?>
    <?php endif; ?>
  </section>
  <?php if ($a['manager_signed_at'] !== null): ?>
    <section class="panel">
      <h2 class="panel__title"><?= e(t('appraisal.manager_review')) ?></h2>
      <?php view('partials/appraisal-compare', ['a' => $a]); ?>
      <h3><?= e(t('appraisal.summary')) ?></h3><p><?= nl2br(e((string) $a['summary'])) ?></p>
      <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => $a['ratings']['manager'] ?? [], 'notes' => $a['ratings']['manager_notes'] ?? [], 'readonly' => true]); ?>
      <?php if ($a['status'] !== 'signed_off'): ?>
        <form class="form" method="post" action="/handlers/appraisal-sign-off"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
          <?php view('partials/field', ['name' => 'comment', 'label' => t('appraisal.your_comment'), 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
          <button class="btn btn--primary" type="submit"><?= e(t('appraisal.acknowledge')) ?></button></form>
      <?php elseif ($a['educator_comment']): ?><p><strong><?= e(t('appraisal.your_comment')) ?>:</strong> <?= nl2br(e($a['educator_comment'])) ?></p><?php endif; ?>
    </section>
  <?php endif; ?>
  <?php view('partials/appraisal-extras', ['a' => $a, 'editable' => $a['status'] !== 'signed_off', 'courses' => $courses]); ?>
<?php });
