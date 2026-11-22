<?php
/**
 * IQSkool — events (/teach/events): upcoming webinars and meet-ups for educators; register or cancel. Attending counts
 * towards CPD (hours shown on each event, logged when the host marks attendance). Past events you registered for are
 * listed below. Roles: teacher · Step 2.4 · connect_events(), connect_event_register()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/events', function (array $user): void {
    $events = connect_events($user['id']);
    $past = connect_events($user['id'], true); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.ev_title')) ?></h2><p class="muted"><?= e(t('teach.ev_lead')) ?></p>
    <?php if ($events === []): ?><p class="muted"><?= e(t('teach.ev_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($events as $ev): $full = $ev['capacity'] !== null && (int) $ev['registered'] >= (int) $ev['capacity']; $mine = $ev['my_status'] === 'registered'; ?>
      <li class="row-card"><span><strong><?= e($ev['title']) ?></strong> <?php if ($mine): ?><span class="chip chip--success"><?= e(t('teach.ev_registered')) ?></span><?php endif; ?><br>
        <?= e($ev['summary']) ?><br>
        <small class="muted"><?= e(format_date(substr((string) $ev['starts_at'], 0, 10))) ?> <?= e(substr((string) $ev['starts_at'], 11, 5)) ?> UTC · <?= e(t('examprep.minutes', ['n' => $ev['minutes']])) ?> · <?= e($ev['host']) ?> · <?= e($ev['location']) ?>
          · <?= e(t('teach.ev_cpd', ['h' => rtrim(rtrim((string) $ev['cpd_hours'], '0'), '.')])) ?><?php if ($ev['capacity'] !== null): ?> · <?= e(t('teach.ev_places', ['n' => max(0, (int) $ev['capacity'] - (int) $ev['registered'])])) ?><?php endif; ?></small></span>
        <form method="post" action="/handlers/event-register"><?= csrf_field() ?><input type="hidden" name="event" value="<?= e($ev['id']) ?>"><input type="hidden" name="action" value="<?= $mine ? 'cancel' : 'register' ?>">
          <?php if ($mine || !$full): ?><button class="btn btn--<?= $mine ? 'ghost' : 'primary' ?> btn--sm" type="submit"><?= e(t($mine ? 'teach.ev_cancel' : 'teach.ev_register')) ?><span class="visually-hidden"> — <?= e($ev['title']) ?></span></button>
          <?php else: ?><span class="chip"><?= e(t('teach.ev_full')) ?></span><?php endif; ?></form></li>
    <?php endforeach; ?></ul></section>
  <?php if ($past !== []): ?>
  <section class="panel" aria-labelledby="ev-past"><h2 class="panel__title" id="ev-past"><?= e(t('teach.ev_past')) ?></h2>
    <ul class="list-plain"><?php foreach ($past as $ev): ?><li class="row-card"><span><?= e($ev['title']) ?><br><small class="muted"><?= e(format_date(substr((string) $ev['starts_at'], 0, 10))) ?></small></span><span class="chip"><?= e(t('teach.ev_status_' . $ev['my_status'])) ?></span></li><?php endforeach; ?></ul></section>
  <?php endif; ?>
<?php });
