<?php
/**
 * IQSkool — a live eTutoring lesson (/teach/etutor/lesson?id=…): start it (learners can then join the room from
 * IQSkool), open the room, mark attendance (present, late, absent — learners who joined from IQSkool are marked present
 * by default), and complete it with notes and homework for the families, or cancel it with a reason.
 * Roles: teacher, tutor · Step 2.4
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/teach/etutor/lesson', function (array $user): void {
    $l = etutor_lesson_for_educator($user['id'], (string) ($_GET['id'] ?? ''));
    $back = '<p class="eyebrow"><a href="/teach/etutor/classroom">' . e(t('etutor.back_classroom')) . '</a></p>';
    if ($l === null) {
        echo '<section class="panel">' . $back . '<p>' . e(t('etutor.err_lesson')) . '</p></section>';
        return;
    }
    $marks = [];
    foreach (ETUTOR_ATTENDANCE as $a) {
        $marks[$a] = t('etutor.att_' . $a);
    }
    view('partials/etutor-head', ['role' => 'teach', 'active' => 'classroom', 'educatorId' => $user['id'], 'title' => (string) $l['class_title']]); ?>
  <section class="panel"><?= $back ?>
    <h2 class="panel__title"><?= icon('video') ?> <?= e($l['class_title']) ?> — <?= e($l['topic']) ?></h2>
    <p><?= e(tutoring_local($l['starts_at'])) ?> · <?= e(t('etutor.minutes_n', ['n' => $l['minutes']])) ?> <span class="chip"><?= e(t('etutor.lesson_' . $l['status'])) ?></span></p>
    <?php if ($l['status'] === 'scheduled'): ?>
      <form class="form form--inline" method="post" action="/handlers/etutor-lesson"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($l['id']) ?>"><input type="hidden" name="action" value="start">
        <button class="btn btn--primary" type="submit"><?= e(t('etutor.start_lesson')) ?></button></form>
      <p class="field__hint"><?= e(t('etutor.start_hint')) ?></p>
    <?php elseif ($l['status'] === 'live' && $l['room_url']): ?>
      <p><a class="btn btn--primary" href="<?= e($l['room_url']) ?>" rel="noopener noreferrer" target="_blank"><?= e(t('etutor.open_room')) ?></a></p>
    <?php elseif ($l['status'] === 'cancelled'): ?>
      <p class="muted"><?= e(t('etutor.cancelled_because', ['reason' => (string) $l['cancel_reason']])) ?></p>
    <?php endif; ?>
    <?php if ($l['status'] === 'completed'): ?>
      <?php if ($l['notes']): ?><h3><?= e(t('etutor.notes')) ?></h3><p><?= nl2br(e($l['notes'])) ?></p><?php endif; ?>
      <?php if ($l['homework']): ?><h3><?= e(t('etutor.homework')) ?></h3><p><?= nl2br(e($l['homework'])) ?></p><?php endif; ?>
    <?php endif; ?>
  </section>

  <section class="panel" aria-labelledby="ls-roster"><h2 class="panel__title" id="ls-roster"><?= e(t('etutor.roster', ['n' => count($l['roster'])])) ?></h2>
    <?php if ($l['roster'] === []): ?><p class="muted"><?= e(t('etutor.roster_none')) ?></p><?php endif; ?>
    <?php if ($l['roster'] !== [] && in_array($l['status'], ['live', 'completed'], true)): ?>
    <form class="form" method="post" action="/handlers/etutor-lesson"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($l['id']) ?>">
      <?php foreach ($l['roster'] as $r): $cur = $r['attendance'] ?? ($r['joined_at'] ? 'present' : ''); ?>
        <fieldset class="role-picker"><legend><?= e($r['display_name']) ?><?= $r['joined_at'] ? ' · ' . e(t('etutor.joined_at', ['time' => tutoring_local($r['joined_at'], 'g:i a')])) : '' ?></legend>
          <?php foreach ($marks as $v => $label): ?>
            <label class="role-option"><input type="radio" name="attendance[<?= e($r['learner_id']) ?>]" value="<?= e($v) ?>"<?= $cur === $v ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
          <?php endforeach; ?></fieldset>
      <?php endforeach; ?>
      <?php if ($l['status'] === 'live'): ?>
        <?php view('partials/field', ['name' => 'notes', 'label' => t('etutor.notes'), 'type' => 'textarea', 'errors' => [], 'old' => [], 'hint' => t('etutor.notes_hint')]); ?>
        <?php view('partials/field', ['name' => 'homework', 'label' => t('etutor.homework'), 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
      <?php endif; ?>
      <p class="form-actions"><button class="btn btn--secondary" type="submit" name="action" value="attendance"><?= e(t('etutor.save_attendance')) ?></button>
        <?php if ($l['status'] === 'live'): ?><button class="btn btn--primary" type="submit" name="action" value="complete"><?= e(t('etutor.complete_lesson')) ?></button><?php endif; ?></p>
    </form>
    <?php elseif ($l['roster'] !== []): ?>
      <ul class="list-plain"><?php foreach ($l['roster'] as $r): ?><li><?= e($r['display_name']) ?></li><?php endforeach; ?></ul>
    <?php endif; ?>
  </section>

  <?php if ($l['status'] === 'scheduled'): ?>
  <section class="panel" aria-labelledby="ls-cancel"><h2 class="panel__title" id="ls-cancel"><?= e(t('etutor.cancel_lesson')) ?></h2>
    <form class="form" method="post" action="/handlers/etutor-lesson"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($l['id']) ?>"><input type="hidden" name="action" value="cancel">
      <?php view('partials/field', ['name' => 'reason', 'label' => t('etutor.cancel_reason'), 'errors' => [], 'old' => [], 'required' => true, 'hint' => t('etutor.cancel_hint')]); ?>
      <p class="form-actions"><button class="btn btn--ghost" type="submit"><?= e(t('etutor.cancel_lesson')) ?></button></p></form>
  </section>
  <?php endif; ?>
<?php });
