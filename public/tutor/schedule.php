<?php
/** IQSkool — tutor week schedule (/tutor/schedule?week=YYYY-MM-DD): sessions by day, previous and next week. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/schedule', function (array $user): void {
    $tz = new DateTimeZone((string) config('app.timezone', 'Africa/Lagos'));
    $today = new DateTimeImmutable('today', $tz);
    $pick = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['week'] ?? '')) ? (DateTimeImmutable::createFromFormat('!Y-m-d', (string) $_GET['week'], $tz) ?: $today) : $today;
    $monday = $pick->modify('monday this week');
    $days = tutoring_week($user['id'], $monday); ?>
  <section class="panel"><div class="report__head"><h2 class="panel__title"><?= e(t('tutoring.week_title', ['date' => $monday->format('j M Y')])) ?></h2>
    <nav class="tabs-nav"><a href="/tutor/schedule?week=<?= e($monday->modify('-7 days')->format('Y-m-d')) ?>"><?= e(t('tutoring.prev_week')) ?></a>
      <a href="/tutor/schedule"<?= $monday == $today->modify('monday this week') ? ' aria-current="page"' : '' ?>><?= e(t('tutoring.this_week')) ?></a>
      <a href="/tutor/schedule?week=<?= e($monday->modify('+7 days')->format('Y-m-d')) ?>"><?= e(t('tutoring.next_week')) ?></a></nav></div>
    <div class="week">
      <?php foreach ($days as $date => $list): $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date, $tz); ?>
        <div class="week__day<?= $date === $today->format('Y-m-d') ? ' is-today' : '' ?>"><h3><?= e($d->format('D j M')) ?></h3>
          <?php if ($list === []): ?><small class="muted"><?= e(t('tutoring.free_day')) ?></small><?php endif; ?>
          <?php foreach ($list as $s): ?><a class="week__session<?= $s['status'] === 'completed' ? ' is-done' : '' ?>" href="/tutor/sessions"><strong><?= e(tutoring_local($s['starts_at'], 'g:i a')) ?></strong> · <?= e(t('tutoring.minutes_n', ['n' => $s['minutes']])) ?><br><?= e($s['learner_name']) ?><br><small><?= e($s['topic']) ?></small></a><?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <p class="form-actions"><a class="btn btn--primary" href="/tutor/sessions"><?= e(t('tutoring.schedule_new')) ?></a></p></section>
<?php });
