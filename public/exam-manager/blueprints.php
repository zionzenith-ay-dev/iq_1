<?php
/**
 * IQSkool — mock blueprints (/exam-manager/blueprints?exam=): for each exam with prepared subjects, how many questions
 * per subject (0 leaves it out; capped by the reviewed pool) and the time allowed; or go back to the default (10 per
 * subject, a minute each). Roles: exam-manager · Step 2.1 · em_blueprint_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/exam-manager/blueprints', function (array $user): void {
    $exams = array_values(array_filter(em_exams(), fn ($e) => $e['subjects'] !== []));
    $code = (string) ($_GET['exam'] ?? ($exams[0]['code'] ?? ''));
    [$errors, $old] = form_state('blueprint'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.em_blueprints')) ?></h2><p class="muted"><?= e(t('examprep.em_bp_lead')) ?></p>
    <?php if ($exams === []): ?><p class="muted"><?= e(t('examprep.em_bank_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($exams as $e): $bp = $e['blueprint']; ?>
      <li class="row-card"><span><strong><?= e($e['name']) ?></strong> <?= $bp && $bp['custom'] ? '<span class="chip">' . e(t('examprep.em_bp_custom')) . '</span>' : '<span class="chip">' . e(t('examprep.em_bp_default')) . '</span>' ?><br>
        <small class="muted"><?= $bp ? e(t('examprep.em_bp_summary', ['n' => $bp['items'], 'm' => $bp['minutes']])) : '—' ?></small></span>
        <a class="btn btn--ghost btn--sm" href="/exam-manager/blueprints?exam=<?= e(rawurlencode($e['code'])) ?>#bp-form"><?= e(t('examprep.em_edit')) ?><span class="visually-hidden"> — <?= e($e['name']) ?></span></a></li>
    <?php endforeach; ?></ul></section>
  <?php foreach ($exams as $e): if ($e['code'] !== $code) { continue; } $bp = $e['blueprint']; $per = array_column($bp['sections'] ?? [], 'items', 'subject'); ?>
  <section class="panel" id="bp-form" aria-labelledby="bp-h"><h2 class="panel__title" id="bp-h"><?= e($e['name']) ?></h2>
    <form class="form" method="post" action="/handlers/exam-manager-save" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="blueprint"><input type="hidden" name="code" value="<?= e($e['code']) ?>">
      <?php view('partials/field', ['name' => 'title', 'label' => t('examprep.em_bp_title'), 'errors' => $errors, 'old' => $old ?: ['title' => $bp['title'] ?? $e['name'] . ' mock']]); ?>
      <?php view('partials/field', ['name' => 'minutes', 'label' => t('examprep.em_bp_minutes'), 'type' => 'number', 'errors' => $errors, 'old' => $old ?: ['minutes' => $bp['minutes'] ?? 30]]); ?>
      <fieldset><legend><?= e(t('examprep.em_bp_per_subject')) ?></legend>
        <?php if (isset($errors['items'])): ?><p class="field__error"><?= e($errors['items']) ?></p><?php endif; ?>
        <?php foreach ($e['subjects'] as $s): $pool = ep_subject_pool($s['level'], $s['subject']); ?>
          <div class="field"><label for="bp-<?= e($s['subject']) ?>"><?= e($s['title']) ?> <small class="muted"><?= e(t('examprep.em_bp_pool', ['n' => $pool])) ?></small></label>
            <input id="bp-<?= e($s['subject']) ?>" name="items[<?= e($s['subject']) ?>]" type="number" min="0" max="<?= e((string) $pool) ?>" value="<?= e((string) ($old['items'][$s['subject']] ?? $per[$s['subject']] ?? 0)) ?>"></div>
        <?php endforeach; ?></fieldset>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('examprep.em_save')) ?></button>
        <?php if ($bp && $bp['custom']): ?><button class="btn btn--ghost" type="submit" name="action" value="reset" formnovalidate><?= e(t('examprep.em_bp_reset')) ?></button><?php endif; ?></p>
    </form></section>
  <?php endforeach; ?>
<?php });
