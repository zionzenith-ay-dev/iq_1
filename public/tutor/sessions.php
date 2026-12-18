<?php
/**
 * IQSkool — tutor sessions (/tutor/sessions): schedule a session in an active booking; complete started sessions with
 * notes and homework; cancel upcoming ones; recent sessions with ratings. Roles: tutor · Step 4.x
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/sessions', function (array $user): void {
    [$errors, $old] = form_state('session');
    $bookings = market_active_bookings($user['id']);
    $old += ['booking_id' => $_GET['booking'] ?? '', 'date' => gmdate('Y-m-d', time() + 86400), 'time' => '16:00', 'minutes' => '60', 'topic' => '', 'meeting_link' => ''];
    $upcoming = tutoring_upcoming_for_tutor($user['id']);
    $now = time();
    $ready = array_filter($upcoming, fn ($s) => strtotime($s['starts_at'] . ' UTC') <= $now);
    $future = array_filter($upcoming, fn ($s) => strtotime($s['starts_at'] . ' UTC') > $now);
    $recent = tutoring_past_for_tutor($user['id'], 15); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('tutoring.schedule_new')) ?></h2><p class="muted"><?= e(t('tutoring.sessions_lead')) ?></p>
    <?php if ($bookings === []): ?><p class="muted"><?= e(t('tutoring.no_bookings')) ?></p><?php else: ?>
    <form class="form" method="post" action="/handlers/tutor-session-schedule"><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'booking_id', 'label' => t('tutoring.booking'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'required' => true,
          'options' => array_column(array_map(fn ($b) => ['id' => $b['id'], 'l' => $b['learner_name'] . ' — ' . strtoupper($b['exam_code']) . ($b['subject'] ? ' · ' . $b['subject'] : '')], $bookings), 'l', 'id')]); ?>
      <div class="field-row">
        <?php view('partials/field', ['name' => 'date', 'label' => t('tutoring.date'), 'type' => 'date', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'time', 'label' => t('tutoring.time'), 'type' => 'time', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'minutes', 'label' => t('tutoring.minutes'), 'type' => 'select', 'errors' => $errors, 'old' => $old,
            'options' => array_combine(TUTORING_MINUTES, array_map(fn ($m) => t('tutoring.minutes_n', ['n' => $m]), TUTORING_MINUTES))]); ?>
      </div>
      <?php view('partials/field', ['name' => 'topic', 'label' => t('tutoring.topic'), 'errors' => $errors, 'old' => $old, 'required' => true]); ?><p class="field__hint"><?= e(t('tutoring.topic_hint')) ?></p>
      <?php view('partials/field', ['name' => 'meeting_link', 'label' => t('tutoring.link'), 'type' => 'url', 'errors' => $errors, 'old' => $old]); ?><p class="field__hint"><?= e(t('tutoring.link_hint')) ?></p>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('tutoring.schedule')) ?></button></div>
    </form><?php endif; ?></section>
  <?php if ($ready): ?><section class="panel"><h2 class="panel__title"><?= e(t('tutoring.to_complete')) ?></h2>
    <?php foreach ($ready as $s): ?><form class="row-card row-card--block" method="post" action="/handlers/tutor-session-complete"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>">
      <p><strong><?= e(tutoring_local($s['starts_at'])) ?></strong> · <?= e($s['learner_name']) ?> · <?= e($s['topic']) ?></p>
      <div class="field"><label for="n-<?= e($s['id']) ?>"><?= e(t('tutoring.notes')) ?></label><textarea id="n-<?= e($s['id']) ?>" name="notes" required minlength="10"></textarea><p class="field__hint"><?= e(t('tutoring.notes_hint')) ?></p></div>
      <div class="field"><label for="h-<?= e($s['id']) ?>"><?= e(t('tutoring.homework')) ?></label><input id="h-<?= e($s['id']) ?>" name="homework"></div>
      <button class="btn btn--primary btn--sm" type="submit"><?= e(t('tutoring.complete')) ?></button></form>
    <?php endforeach; ?></section><?php endif; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('tutoring.upcoming')) ?></h2>
    <?php if ($future === []): ?><p class="muted"><?= e(t('tutoring.none_upcoming')) ?></p><?php else: ?><ul class="list-plain">
    <?php foreach ($future as $s): ?><li class="row-card"><span><strong><?= e(tutoring_local($s['starts_at'])) ?></strong> · <?= e(t('tutoring.minutes_n', ['n' => $s['minutes']])) ?><br><?= e($s['learner_name']) ?> · <?= e($s['topic']) ?></span>
      <span class="topic-row__actions"><?php if ($s['meeting_link']): ?><a class="btn btn--secondary btn--sm" href="<?= e($s['meeting_link']) ?>" rel="noopener" target="_blank"><?= e(t('tutoring.join')) ?></a><?php endif; ?>
        <form method="post" action="/handlers/tutor-session-cancel"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>"><input type="hidden" name="back" value="/tutor/sessions"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('tutoring.cancel')) ?></button></form></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('tutoring.recent')) ?></h2>
    <?php if ($recent === []): ?><p class="muted"><?= e(t('tutoring.none_recent')) ?></p><?php else: ?>
    <table class="table"><thead><tr><th><?= e(t('tutoring.date')) ?></th><th><?= e(t('market.learner')) ?></th><th><?= e(t('tutoring.topic')) ?></th><th><?= e(t('tutoring.notes_label')) ?></th><th><?= e(t('tutoring.rating_label')) ?></th></tr></thead><tbody>
    <?php foreach ($recent as $s): ?><tr><td><?= e(tutoring_local($s['starts_at'], 'j M, g:i a')) ?><br><span class="chip"><?= e(t('tutoring.statuses.' . $s['status'])) ?></span></td><td><?= e($s['learner_name']) ?></td><td><?= e($s['topic']) ?></td>
      <td><?= e((string) ($s['tutor_notes'] ?? $s['cancel_reason'] ?? '')) ?><?php if ($s['homework']): ?><br><small class="muted"><?= e(t('tutoring.homework_label')) ?>: <?= e($s['homework']) ?></small><?php endif; ?></td>
      <td><?= $s['rating'] ? '<span class="stars">' . e(str_repeat('★', (int) $s['rating'])) . '</span>' : '—' ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?></section>
<?php });
