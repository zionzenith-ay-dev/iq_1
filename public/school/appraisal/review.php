<?php
/**
 * IQSkool — appraiser review (/school/appraisal/review?id=…): read the educator's self-review, observations and
 * evidence, enter appraiser ratings and a summary, sign the review. Roles: school or club admin · Step 3.4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/school/appraisal/review', function (array $user): void {
    $a = appraisal_get((string) ($_GET['id'] ?? ''));
    if ($a === null || appraisal_access($user, $a) !== 'appraiser') {
        echo '<section class="panel"><p>' . e(t('appraisal.locked')) . '</p><a class="btn btn--secondary" href="/school/appraisal/cycles">' . e(t('appraisal.back')) . '</a></section>';
        return;
    }
    $editable = $a['manager_signed_at'] === null && $a['status'] !== 'signed_off'; ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><?= e($a['cycle_name']) ?></p><h2 class="panel__title"><?= e($a['educator_name']) ?></h2>
      <p class="muted"><?= e(t('appraisal.closes', ['date' => format_date($a['closes_on'])])) ?></p></div>
    <span><span class="chip chip--step"><?= e(t('appraisal.statuses.' . ($a['manager_signed_at'] && $a['status'] !== 'signed_off' ? 'awaiting_ack' : $a['status']))) ?></span>
      <a class="btn btn--secondary btn--sm" href="/school/appraisal/observe?id=<?= e($a['id']) ?>"><?= icon('eye') ?> <?= e(t('appraisal.observe')) ?></a></span>
  </section>
  <section class="panel"><h2 class="panel__title"><?= e(t('appraisal.compare')) ?></h2><?php view('partials/appraisal-compare', ['a' => $a]); ?></section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('appraisal.manager_review')) ?></h2>
    <?php if ($editable): ?>
      <form class="form" method="post" action="/handlers/appraisal-manager-save"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
        <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => $a['ratings']['manager'] ?? [], 'notes' => $a['ratings']['manager_notes'] ?? [], 'readonly' => false,
            'show' => [t('appraisal.self') => $a['ratings']['self'] ?? []]]); ?>
        <?php view('partials/field', ['name' => 'summary', 'label' => t('appraisal.summary'), 'type' => 'textarea', 'errors' => [], 'old' => ['summary' => (string) $a['summary']]]); ?>
        <div class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="save"><?= e(t('appraisal.save')) ?></button>
          <button class="btn btn--primary" type="submit" name="action" value="sign"><?= e(t('appraisal.sign')) ?></button></div>
      </form>
    <?php else: ?>
      <p><?= nl2br(e((string) $a['summary'])) ?></p>
      <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => $a['ratings']['manager'] ?? [], 'notes' => $a['ratings']['manager_notes'] ?? [], 'readonly' => true]); ?>
      <?php if ($a['educator_comment']): ?><p><strong><?= e(t('appraisal.educator')) ?>:</strong> <?= nl2br(e($a['educator_comment'])) ?></p><?php endif; ?>
    <?php endif; ?>
  </section>
  <section class="panel"><h2 class="panel__title"><?= e(t('appraisal.self_review')) ?></h2>
    <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => $a['ratings']['self'] ?? [], 'notes' => $a['ratings']['self_notes'] ?? [], 'readonly' => true]); ?></section>
  <?php view('partials/appraisal-extras', ['a' => $a, 'editable' => $a['status'] !== 'signed_off', 'courses' => cpd_course_options()]); ?>
<?php });
