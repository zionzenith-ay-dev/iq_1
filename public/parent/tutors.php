<?php
/**
 * IQSkool — find a tutor (/parent/tutors?child=&exam=&subject=&months=): match a child with top-appraised tutors for any
 * exam, book for 3 or 6 months and pay upfront; see existing bookings. Roles: parent · Step 4.x · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/tutors', function (array $user): void {
    $children = billing_payable_learners($user);
    $exams = array_column(examprep_exams(), 'name', 'code');
    $child = array_key_exists($_GET['child'] ?? '', $children) ? (string) $_GET['child'] : (string) array_key_first($children);
    $exam = array_key_exists($_GET['exam'] ?? '', $exams) ? (string) $_GET['exam'] : '';
    $months = (int) ($_GET['months'] ?? 3) === 6 ? 6 : 3;
    $subject = mb_substr(trim((string) ($_GET['subject'] ?? '')), 0, 40);
    $matches = $exam !== '' ? market_match($exam, $subject) : [];
    $bookings = market_bookings_for_guardian($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('market.find_title')) ?></h2><p class="muted"><?= e(t('market.find_lead')) ?></p>
    <?php if ($children === []): ?><p><a class="btn btn--primary" href="/children/add"><?= e(t('child.add_cta')) ?></a></p><?php else: ?>
    <form class="report-controls" method="get" action="/parent/tutors">
      <?php view('partials/field', ['name' => 'child', 'label' => t('market.child'), 'type' => 'select', 'options' => $children, 'errors' => [], 'old' => ['child' => $child]]); ?>
      <?php view('partials/field', ['name' => 'exam', 'label' => t('market.exam_needed'), 'type' => 'select', 'options' => ['' => t('auth.register.choose')] + $exams, 'errors' => [], 'old' => ['exam' => $exam]]); ?>
      <?php view('partials/field', ['name' => 'subject', 'label' => t('market.subject_needed'), 'errors' => [], 'old' => ['subject' => $subject]]); ?>
      <?php view('partials/field', ['name' => 'months', 'label' => t('market.tenure'), 'type' => 'select', 'options' => t_list('market.tenures'), 'errors' => [], 'old' => ['months' => (string) $months]]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('market.search')) ?></button>
    </form><?php endif; ?>
    <p class="field__hint"><?= icon('shield') ?> <?= e(t('market.safeguard_note')) ?></p></section>
  <?php if ($exam !== ''): ?>
    <section><h2 class="section-title"><?= e(t('market.matches')) ?></h2>
      <?php if ($matches === []): ?><p class="panel muted"><?= e(t('market.no_matches')) ?></p><?php endif; ?>
      <?php foreach (array_slice($matches, 0, 6) as $tm): $total = (int) $tm['monthly_rate_minor'] * $months; ?>
        <article class="panel tutor-card">
          <div class="tutor-card__head"><h3><?= e($tm['display_name']) ?></h3><span><span class="chip chip--<?= e($tm['tier']) ?>"><?= icon('medal') ?> <?= e(t('market.tiers.' . $tm['tier'])) ?></span>
            <?php if ($tm['subject_match']): ?><span class="chip chip--win"><?= e(t('market.subject_match', ['subject' => $subject])) ?></span><?php endif; ?></span></div>
          <p><strong><?= e($tm['headline']) ?></strong></p><p class="muted"><?= e(mb_strimwidth((string) $tm['bio'], 0, 280, '…')) ?></p>
          <p><?= e(t('market.per_month', ['amount' => format_money((int) $tm['monthly_rate_minor'])])) ?> · <?= e(t('market.sessions_week', ['n' => $tm['sessions_per_week']])) ?> ·
            <strong><?= e(t('market.total_for', ['amount' => format_money($total), 'n' => $months])) ?></strong></p>
          <form method="post" action="/handlers/booking-create"><?= csrf_field() ?>
            <?php foreach (['tutor' => $tm['user_id'], 'learner' => $child, 'exam' => $exam, 'subject' => $subject, 'months' => $months] as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
            <?php view('partials/field', ['name' => 'notes', 'label' => t('market.notes'), 'errors' => [], 'old' => []]); ?>
            <button class="btn btn--primary" type="submit"><?= e(t('market.book', ['name' => strtok((string) $tm['display_name'], ' ')])) ?></button></form>
        </article>
      <?php endforeach; ?></section>
  <?php endif; ?>
  <?php if ($bookings !== []): ?>
    <section class="panel"><h2 class="panel__title"><?= e(t('market.my_bookings')) ?></h2>
      <ul class="list-plain"><?php foreach ($bookings as $b): ?>
        <li class="row-card"><span><strong><?= e($b['learner_name']) ?> · <?= e(strtoupper($b['exam_code'])) ?></strong> — <?= e($b['tutor_name']) ?><br>
          <small class="muted"><?= e(t('market.tenures.' . $b['tenure_months'])) ?> · <?= e(format_money((int) $b['total_minor'])) ?><?= $b['ends_on'] ? ' · ' . e(t('market.ends', ['date' => format_date($b['ends_on'])])) : '' ?></small></span>
          <span><span class="chip"><?= e(t('market.booking_statuses.' . $b['status'])) ?></span>
          <?php if ($b['status'] === 'pending_payment'): ?> <a class="btn btn--primary btn--sm" href="/checkout?type=tutoring&amp;booking=<?= e($b['id']) ?>"><?= e(t('market.pay_now')) ?></a><?php endif; ?></span></li>
      <?php endforeach; ?></ul></section>
  <?php endif; ?>
  <?php $sessions = tutoring_for_guardian($user['id']); if ($sessions !== []): ?>
    <section class="panel" id="sessions"><h2 class="panel__title"><?= e(t('tutoring.family_sessions')) ?></h2><ul class="list-plain">
      <?php foreach ($sessions as $s): $future = strtotime($s['starts_at'] . ' UTC') > time(); ?>
        <li class="row-card row-card--block"><p><strong><?= e(tutoring_local($s['starts_at'])) ?></strong> · <?= e($s['learner_name']) ?> · <?= e($s['topic']) ?> — <?= e($s['tutor_name']) ?>
          <span class="chip"><?= e(t('tutoring.statuses.' . $s['status'])) ?></span></p>
          <?php if ($s['status'] === 'scheduled' && $future): ?><div class="topic-row__actions">
            <?php if ($s['meeting_link']): ?><a class="btn btn--primary btn--sm" href="<?= e($s['meeting_link']) ?>" rel="noopener" target="_blank"><?= e(t('tutoring.join')) ?></a><?php endif; ?>
            <form method="post" action="/handlers/tutor-session-cancel"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('tutoring.cancel')) ?></button></form></div>
          <?php elseif ($s['status'] === 'completed'): ?>
            <p><strong><?= e(t('tutoring.notes_label')) ?>:</strong> <?= e((string) $s['tutor_notes']) ?></p>
            <?php if ($s['homework']): ?><p><strong><?= e(t('tutoring.homework_label')) ?>:</strong> <?= e($s['homework']) ?></p><?php endif; ?>
            <?php if ($s['rating']): ?><p class="muted"><?= e(t('tutoring.your_rating', ['n' => $s['rating']])) ?> <span class="stars"><?= e(str_repeat('★', (int) $s['rating'])) ?></span></p>
            <?php else: ?><form class="inline-form" method="post" action="/handlers/tutor-session-rate"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>">
              <fieldset class="rating-scale"><legend class="visually-hidden"><?= e(t('tutoring.rate')) ?></legend><?php for ($n = 1; $n <= 5; $n++): ?><label class="rating-scale__opt"><input type="radio" name="rating" value="<?= e($n) ?>" required><span><?= e($n) ?></span><span class="visually-hidden"><?= e(t('tutoring.stars', ['n' => $n])) ?></span></label><?php endfor; ?></fieldset>
              <div class="field"><label for="rv-<?= e($s['id']) ?>"><?= e(t('tutoring.review')) ?></label><input id="rv-<?= e($s['id']) ?>" name="review" maxlength="500"></div>
              <button class="btn btn--primary btn--sm" type="submit"><?= e(t('tutoring.rate')) ?></button></form><?php endif; ?>
          <?php endif; ?></li>
      <?php endforeach; ?></ul></section>
  <?php endif; ?>
<?php });
