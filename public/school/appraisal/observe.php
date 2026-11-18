<?php
/**
 * IQSkool — lesson observation (/school/appraisal/observe?id=…): pick an educator in an open cycle and rate only what
 * was seen, with strengths and next steps. Roles: school or club admin · Step 3.4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/school/appraisal/observe', function (array $user): void {
    $options = appraisal_observable_for_admin($user['id']);
    $a = isset($_GET['id']) ? appraisal_get((string) $_GET['id']) : null;
    if ($a !== null && appraisal_access($user, $a) !== 'appraiser') {
        $a = null;
    } ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('appraisal.observe')) ?></h2>
    <?php if ($options === []): ?><p class="muted"><?= e(t('appraisal.no_open')) ?></p><a class="btn btn--primary" href="/school/appraisal/cycles"><?= e(t('appraisal.new_cycle')) ?></a>
    <?php else: ?>
      <form class="report-controls" method="get" action="/school/appraisal/observe">
        <?php view('partials/field', ['name' => 'id', 'label' => t('appraisal.choose_educator'), 'type' => 'select',
            'options' => array_column(array_map(fn ($o) => ['id' => $o['id'], 'l' => $o['educator_name'] . ' — ' . $o['cycle_name']], $options), 'l', 'id'), 'errors' => [], 'old' => ['id' => $a['id'] ?? '']]); ?>
        <button class="btn btn--secondary" type="submit"><?= e(t('appraisal.open')) ?></button></form>
    <?php endif; ?>
  </section>
  <?php if ($a !== null): ?>
    <section class="panel">
      <h2 class="panel__title"><?= e($a['educator_name']) ?></h2>
      <p class="muted"><?= e(t('appraisal.observe_lead')) ?></p>
      <form class="form" method="post" action="/handlers/observation-save"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($a['id']) ?>">
        <div class="field-row">
          <?php view('partials/field', ['name' => 'observed_on', 'label' => t('appraisal.observed_on'), 'type' => 'date', 'errors' => [], 'old' => ['observed_on' => gmdate('Y-m-d')]]); ?>
          <?php view('partials/field', ['name' => 'class_ref', 'label' => t('appraisal.class_ref'), 'errors' => [], 'old' => []]); ?>
        </div>
        <?php view('partials/appraisal-ratings', ['framework' => $a['framework'], 'values' => [], 'notes' => [], 'readonly' => false]); ?>
        <?php view('partials/field', ['name' => 'strengths', 'label' => t('appraisal.strengths'), 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
        <?php view('partials/field', ['name' => 'next_steps', 'label' => t('appraisal.next_steps'), 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
        <button class="btn btn--primary" type="submit"><?= e(t('appraisal.observe')) ?></button>
      </form>
    </section>
  <?php endif; ?>
<?php });
