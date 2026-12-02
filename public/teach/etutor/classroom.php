<?php
/**
 * IQSkool — the live classroom for eTutor classes (/teach/etutor/classroom?month=YYYY-MM): for each direct eTutoring class, the lessons
 * it promises this month against those scheduled and delivered, a form to schedule the month's lessons (never more than
 * the class promises), and the month's lessons to open, start and complete. Roles: teacher, tutor · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/teach/etutor/classroom', function (array $user): void {
    $period = etutor_period(isset($_GET['month']) ? (string) $_GET['month'] : null);
    $summary = etutor_month_summary($user['id'], $period);
    $lessons = etutor_month_lessons($user['id'], $period);
    $monthName = (new DateTimeImmutable($period . '-01', etutor_tz()))->format('F Y');
    [$errors, $old] = form_state('etutor_lesson');
    $classes = [];
    foreach ($summary as $c) {
        if ($c['status'] !== 'closed') {
            $classes[$c['id']] = $c['title'];
        }
    }
    $minutes = [];
    foreach (TUTORING_MINUTES as $m) {
        $minutes[$m] = t('etutor.minutes_n', ['n' => $m]);
    } ?>
  <section class="panel"><p class="eyebrow"><a href="/teach/etutor"><?= e(t('etutor.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('video') ?> <?= e(t('etutor.classroom_title', ['month' => $monthName])) ?></h2>
    <p class="muted"><?= e(t('etutor.classroom_lead')) ?></p>
    <nav class="chips" aria-label="<?= e(t('etutor.month_nav')) ?>">
      <a class="btn btn--ghost btn--sm" href="/teach/etutor/classroom?month=<?= e(etutor_period_shift($period, -1)) ?>"><?= e(t('etutor.prev_month')) ?></a>
      <a class="btn btn--ghost btn--sm" href="/teach/etutor/classroom"><?= e(t('etutor.this_month')) ?></a>
      <a class="btn btn--ghost btn--sm" href="/teach/etutor/classroom?month=<?= e(etutor_period_shift($period, 1)) ?>"><?= e(t('etutor.next_month')) ?></a>
    </nav>
  </section>

  <section class="panel" aria-labelledby="cr-month"><h2 class="panel__title" id="cr-month"><?= e(t('etutor.month_summary')) ?></h2>
    <?php if ($summary === []): ?><p class="muted"><?= e(t('etutor.classroom_none')) ?> <a href="/teach/etutor#et-class-form"><?= e(t('etutor.class_new')) ?></a></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('etutor.month_summary')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('etutor.class_title')) ?></th><th scope="col"><?= e(t('etutor.paid_places')) ?></th><th scope="col"><?= e(t('etutor.promised')) ?></th><th scope="col"><?= e(t('etutor.scheduled')) ?></th><th scope="col"><?= e(t('etutor.delivered')) ?></th><th scope="col"><?= e(t('etutor.to_schedule')) ?></th></tr></thead>
      <tbody><?php foreach ($summary as $c): ?>
        <tr><td><?= e($c['title']) ?> <span class="chip"><?= e(t('etutor.status_' . $c['status'])) ?></span></td><td><?= e((string) $c['active_students']) ?></td>
          <td class="num"><?= e((string) $c['lessons_per_month']) ?></td><td class="num"><?= e((string) $c['counted']) ?></td><td class="num"><?= e((string) $c['delivered']) ?></td>
          <td class="num"><?= (int) $c['to_schedule'] > 0 ? '<strong>' . e((string) $c['to_schedule']) . '</strong>' : '0' ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <?php if ($classes !== []): ?>
  <section class="panel" aria-labelledby="cr-new"><h2 class="panel__title" id="cr-new"><?= e(t('etutor.schedule_title')) ?></h2>
    <form class="form" method="post" action="/handlers/etutor-lesson" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="schedule"><input type="hidden" name="month" value="<?= e($period) ?>">
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'offer_id', 'label' => t('etutor.class_title'), 'type' => 'select', 'options' => $classes, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'topic', 'label' => t('etutor.topic'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'date', 'label' => t('etutor.date'), 'type' => 'date', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'time', 'label' => t('etutor.time'), 'type' => 'time', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'minutes', 'label' => t('etutor.lesson_minutes'), 'type' => 'select', 'options' => $minutes, 'errors' => $errors, 'old' => $old]); ?>
        <?php view('partials/field', ['name' => 'room_url', 'label' => t('etutor.room_url'), 'type' => 'url', 'errors' => $errors, 'old' => $old, 'hint' => t('etutor.room_lesson_hint')]); ?>
      </div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('etutor.schedule')) ?></button></p>
    </form>
  </section>
  <?php endif; ?>

  <section class="panel" aria-labelledby="cr-lessons"><h2 class="panel__title" id="cr-lessons"><?= e(t('etutor.month_lessons')) ?></h2>
    <?php if ($lessons === []): ?><p class="muted"><?= e(t('etutor.month_lessons_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($lessons as $l): ?>
      <li class="row-card"><span><strong><?= e(tutoring_local($l['starts_at'])) ?></strong> · <?= e($l['class_title']) ?> — <?= e($l['topic']) ?>
        <span class="chip"><?= e(t('etutor.lesson_' . $l['status'])) ?></span><?php if ($l['status'] === 'completed'): ?> <small class="muted"><?= e(t('etutor.present_n', ['n' => $l['present']])) ?></small><?php endif; ?></span>
        <a class="btn btn--<?= $l['status'] === 'live' ? 'primary' : 'ghost' ?> btn--sm" href="/teach/etutor/lesson?id=<?= e($l['id']) ?>"><?= e(t('etutor.open_lesson')) ?><span class="visually-hidden"> — <?= e($l['topic']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
