<?php
/**
 * IQSkool — weekly planner (/teach/planner?week=YYYY-MM-DD): Monday to Friday by period; each slot holds a subject,
 * class, linked lesson plan and a note. Edit a slot with ?edit=<date>:<period>. Prints as a timetable.
 * Roles: teacher · Step 2.4 · ws_week(), ws_planner_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/planner', function (array $user): void {
    $monday = ws_monday(isset($_GET['week']) ? (string) $_GET['week'] : null);
    $days = ws_week($user['id'], $monday);
    [$errors, $old] = form_state('planner');
    [$eDate, $ePeriod] = array_pad(explode(':', (string) ($_GET['edit'] ?? '')), 2, '');
    $editing = isset($days[$eDate]) && (int) $ePeriod >= 1 && (int) $ePeriod <= WS_PERIODS;
    $maxPeriod = 6;
    foreach ($days as $slots) {
        $maxPeriod = max($maxPeriod, ...array_keys($slots ?: [0 => 0]));
    }
    $prev = (new DateTimeImmutable($monday))->modify('-7 days')->format('Y-m-d');
    $next = (new DateTimeImmutable($monday))->modify('+7 days')->format('Y-m-d'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.pl_title')) ?></h2><p class="muted"><?= e(t('teach.pl_lead')) ?></p>
    <p class="chips no-print"><a class="btn btn--ghost btn--sm" href="/teach/planner?week=<?= e($prev) ?>"><?= e(t('teach.pl_prev')) ?></a>
      <strong><?= e(t('teach.pl_week_of', ['date' => format_date($monday)])) ?></strong>
      <a class="btn btn--ghost btn--sm" href="/teach/planner?week=<?= e($next) ?>"><?= e(t('teach.pl_next')) ?></a>
      <button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p>
    <div class="table-wrap"><table class="table planner"><caption class="visually-hidden"><?= e(t('teach.pl_week_of', ['date' => format_date($monday)])) ?></caption>
      <thead><tr><th scope="col"><?= e(t('teach.pl_period')) ?></th><?php foreach (array_keys($days) as $d): ?><th scope="col"><?= e(format_date($d)) ?></th><?php endforeach; ?></tr></thead>
      <tbody><?php for ($p = 1; $p <= min(WS_PERIODS, $maxPeriod); $p++): ?><tr><th scope="row"><?= e((string) $p) ?></th>
        <?php foreach ($days as $d => $slots): $s = $slots[$p] ?? null; ?><td>
          <?php if ($s): ?><strong><?= e($s['subject']) ?></strong><?= $s['class_name'] ? '<br><small>' . e($s['class_name']) . '</small>' : '' ?>
            <?php if ($s['lesson_plan_id']): ?><br><a href="/teach/lesson-plans?id=<?= e($s['lesson_plan_id']) ?>&amp;view=1"><small><?= e((string) $s['plan_topic']) ?></small></a><?php endif; ?>
            <?= $s['note'] ? '<br><small class="muted">' . e($s['note']) . '</small>' : '' ?><?php endif; ?>
          <a class="no-print" href="/teach/planner?week=<?= e($monday) ?>&amp;edit=<?= e($d . ':' . $p) ?>#pl-edit"><small><?= e(t($s ? 'teach.pl_change' : 'teach.pl_add')) ?></small><span class="visually-hidden"> — <?= e(format_date($d) . ', ' . t('teach.pl_period') . ' ' . $p) ?></span></a>
        </td><?php endforeach; ?></tr><?php endfor; ?></tbody></table></div>
    <?php if ($maxPeriod < WS_PERIODS): ?><p class="no-print"><a href="/teach/planner?week=<?= e($monday) ?>&amp;edit=<?= e($monday . ':' . ($maxPeriod + 1)) ?>#pl-edit"><?= e(t('teach.pl_more')) ?></a></p><?php endif; ?>
  </section>
  <?php if ($editing || $errors !== []):
      $slot = $days[$eDate][(int) $ePeriod] ?? null;
      $v = $old !== [] ? $old : ['lesson_date' => $eDate, 'period' => $ePeriod, 'subject' => $slot['subject'] ?? '', 'class_id' => $slot['class_id'] ?? '', 'lesson_plan_id' => $slot['lesson_plan_id'] ?? '', 'note' => $slot['note'] ?? ''];
      $classes = ['' => t('teach.pl_no_class')] + array_column(classes_for($user['id']), 'name', 'id');
      $plans = ['' => t('teach.pl_no_plan')] + array_column(en_lesson_plans_for($user['id']), 'topic', 'id'); ?>
  <section class="panel no-print" id="pl-edit" aria-labelledby="pl-edit-h"><h2 class="panel__title" id="pl-edit-h"><?= e(format_date((string) $v['lesson_date']) . ' · ' . t('teach.pl_period') . ' ' . $v['period']) ?></h2>
    <form class="form" method="post" action="/handlers/planner-save" novalidate><?= csrf_field() ?>
      <input type="hidden" name="lesson_date" value="<?= e((string) $v['lesson_date']) ?>"><input type="hidden" name="period" value="<?= e((string) $v['period']) ?>">
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'subject', 'label' => t('teach.pl_subject'), 'errors' => $errors, 'old' => $v, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'class_id', 'label' => t('teach.res_assign_class'), 'type' => 'select', 'options' => $classes, 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'lesson_plan_id', 'label' => t('teach.lp_title'), 'type' => 'select', 'options' => $plans, 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'note', 'label' => t('teach.pl_note'), 'errors' => $errors, 'old' => $v]); ?>
      </div>
      <p class="form-actions"><button class="btn btn--primary" type="submit" name="action" value="save"><?= e(t('teach.pl_save')) ?></button>
        <?php if ($slot): ?><button class="btn btn--ghost" type="submit" name="action" value="delete" formnovalidate><?= e(t('teach.pl_clear')) ?></button><?php endif; ?>
        <a class="btn btn--ghost" href="/teach/planner?week=<?= e($monday) ?>"><?= e(t('teach.cancel')) ?></a></p>
    </form></section>
  <?php endif; ?>
<?php });
