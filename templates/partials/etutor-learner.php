<?php
/**
 * One learner's eTutoring: the educators they joined, their classes with this month's lessons delivered against those
 * promised, waiting places (pay or cancel when $canPay), the month's and upcoming lessons with a Join button while a
 * lesson is live (under-13s join with a parent, as for tutoring sessions), and the open classes of their educators.
 * Vars: $learnerId, $name, $canPay (bool), $heading (bool: the parent view)
 */
declare(strict_types=1);
$period = etutor_period();
$subs = etutor_subscriptions_for_learner($learnerId);
$lessons = etutor_lessons_for_learner($learnerId, $period);
$educators = etutor_educators_for($learnerId);
$open = [];
foreach ($educators as $ed) {
    foreach (etutor_offers($ed['educator_user_id']) as $o) {
        if ($o['status'] === 'open' && !in_array($o['id'], array_column(array_filter($subs, fn ($s) => $s['status'] !== 'ended'), 'offer_id'), true)) {
            $open[] = $o + ['educator_name' => $ed['educator_name']];
        }
    }
}
$hid = 'et-' . substr(md5($learnerId), 0, 8);
$profileRow = authz_profile($learnerId);
$canJoin = !empty($heading) || ($profileRow !== null && learner_age($profileRow) >= 13);
?>
<section class="panel" aria-labelledby="<?= e($hid) ?>">
  <h2 class="panel__title" id="<?= e($hid) ?>"><?= e(!empty($heading) ? t('etutor.family_for', ['name' => $name]) : t('etutor.my_classes')) ?></h2>
  <?php if ($educators === []): ?><p class="muted"><?= e(t('etutor.no_educators')) ?></p><?php else: ?>
    <p><?= e(t('etutor.your_educators')) ?>
      <?php foreach ($educators as $ed): ?><span class="chip"><?= e($ed['educator_name']) ?></span>
        <form class="form form--inline" method="post" action="/handlers/etutor-student"><?= csrf_field() ?><input type="hidden" name="learner" value="<?= e($learnerId) ?>"><input type="hidden" name="educator" value="<?= e($ed['educator_user_id']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('etutor.leave')) ?><span class="visually-hidden"> — <?= e($ed['educator_name']) ?></span></button></form>
      <?php endforeach; ?></p>
  <?php endif; ?>

  <?php if ($subs !== []): ?><h3><?= e(t('etutor.classes_heading')) ?></h3>
  <ul class="list-plain"><?php foreach ($subs as $s): $delivered = etutor_lessons_delivered($s['offer_id'], $period); ?>
    <li class="row-card"><span><strong><?= e($s['title']) ?></strong> · <?= e($s['educator_name']) ?> <span class="chip"><?= e(t('etutor.place_' . $s['status'])) ?></span><br>
      <small class="muted"><?php if ($s['status'] === 'active'): ?><?= e(t('etutor.month_usage', ['done' => $delivered, 'n' => $s['lessons_per_month']])) ?> · <?= e(t('etutor.until', ['date' => (string) $s['ends_on']])) ?>
        <?php else: ?><?= t_money('etutor.term_price', ['price' => (int) $s['total_minor']], ['months' => $s['months']]) ?><?php endif; ?></small></span>
      <?php if ($s['status'] === 'pending_payment'): ?><span class="chips">
        <?php if (!empty($canPay)): ?><a class="btn btn--primary btn--sm" href="/checkout?type=etutoring&amp;booking=<?= e($s['id']) ?>"><?= e(t('etutor.pay')) ?><span class="visually-hidden"> — <?= e($s['title']) ?></span></a>
          <form class="form form--inline" method="post" action="/handlers/etutor-subscribe"><?= csrf_field() ?><input type="hidden" name="action" value="cancel"><input type="hidden" name="id" value="<?= e($s['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('etutor.cancel_place')) ?><span class="visually-hidden"> — <?= e($s['title']) ?></span></button></form>
        <?php else: ?><small class="muted"><?= e(t('etutor.waiting_parent')) ?></small><?php endif; ?></span><?php endif; ?>
      <?php if ($s['status'] === 'active' && !empty($heading)): $rated = etutor_rated_this_month($s['id']); ?>
        <?php if ($rated !== null): ?><small class="muted"><?= e(t('etutor.you_rated', ['n' => $rated])) ?></small>
        <?php else: $rid = 'r-' . substr(md5($s['id']), 0, 8); ?><form class="form form--inline" method="post" action="/handlers/etutor-rate"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>">
          <div class="field"><label for="<?= e($rid) ?>"><?= e(t('etutor.rate_month')) ?><span class="visually-hidden"> — <?= e($s['title']) ?></span></label><select id="<?= e($rid) ?>" name="rating"><?php for ($i = 5; $i >= 1; $i--): ?><option value="<?= $i ?>"><?= e(t('etutor.stars', ['n' => $i])) ?></option><?php endfor; ?></select></div>
          <div class="form-actions"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t('etutor.rate')) ?><span class="visually-hidden"> — <?= e($s['title']) ?></span></button></div></form><?php endif; ?>
      <?php endif; ?></li>
  <?php endforeach; ?></ul><?php endif; ?>

  <?php if ($lessons !== []): ?><h3<?= empty($heading) ? ' id="et-lessons"' : '' ?>><?= e(t('etutor.lessons_heading')) ?></h3>
  <ul class="list-plain"><?php foreach ($lessons as $l): ?>
    <li class="row-card"><span><strong><?= e(tutoring_local($l['starts_at'])) ?></strong> · <?= e($l['class_title']) ?> — <?= e($l['topic']) ?>
      <span class="chip"><?= e(t('etutor.lesson_' . $l['status'])) ?></span><?= $l['attendance'] ? ' <span class="chip">' . e(t('etutor.att_' . $l['attendance'])) . '</span>' : '' ?>
      <?php if ($l['status'] === 'completed' && $l['homework']): ?><br><small><?= e(t('etutor.homework')) ?>: <?= e((string) $l['homework']) ?></small><?php endif; ?></span>
      <?php if (etutor_can_join($learnerId, $l) && !$canJoin): ?><small class="muted"><?= e(t('learner.join_parent')) ?></small>
      <?php elseif (etutor_can_join($learnerId, $l)): ?>
        <form class="form form--inline" method="post" action="/handlers/etutor-lesson-join"><?= csrf_field() ?><input type="hidden" name="lesson" value="<?= e($l['id']) ?>"><input type="hidden" name="learner" value="<?= e($learnerId) ?>">
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('etutor.join_lesson')) ?><span class="visually-hidden"> — <?= e($l['topic']) ?></span></button></form>
      <?php endif; ?></li>
  <?php endforeach; ?></ul><?php endif; ?>

  <?php if ($open !== []): ?><h3><?= e(t('etutor.open_classes')) ?></h3>
  <div class="grid grid--2"><?php foreach ($open as $o): ?>
    <article class="card"><h4 class="card__title"><?= e($o['title']) ?></h4><p class="muted"><small><?= e($o['educator_name']) ?> · <?= t_money('etutor.class_line', ['price' => (int) $o['monthly_price_minor']], ['subject' => $o['subject'], 'n' => $o['lessons_per_month'], 'min' => $o['lesson_minutes']]) ?></small></p>
      <?php if ($o['description']): ?><p><?= e((string) $o['description']) ?></p><?php endif; ?>
      <form class="form form--inline" method="post" action="/handlers/etutor-subscribe"><?= csrf_field() ?><input type="hidden" name="action" value="subscribe"><input type="hidden" name="offer" value="<?= e($o['id']) ?>"><input type="hidden" name="learner" value="<?= e($learnerId) ?>">
        <div class="field"><label for="m-<?= e($o['id'] . $hid) ?>"><?= e(t('etutor.term')) ?></label><select id="m-<?= e($o['id'] . $hid) ?>" name="months"><?php foreach ((array) config('payments.etutor_months') as $m): ?><option value="<?= e((string) $m) ?>"><?= e(t_count('etutor.months_n', (int) $m)) ?></option><?php endforeach; ?></select></div>
        <div class="form-actions"><button class="btn btn--secondary btn--sm" type="submit"><?= e(t(!empty($canPay) ? 'etutor.take_place' : 'etutor.ask_place')) ?><span class="visually-hidden"> — <?= e($o['title']) ?></span></button></div></form></article>
  <?php endforeach; ?></div><?php endif; ?>
</section>
