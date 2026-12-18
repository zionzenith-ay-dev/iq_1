<?php
/**
 * IQSkool — mentoring (/teach/mentoring): find an educator who offers mentoring and ask them, answer requests, end or
 * complete a mentorship (completing logs CPD hours for both). Offer mentoring from your profile.
 * Roles: teacher · Step 2.4 · connect_mentors(), connect_mentorship_respond()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/mentoring', function (array $user): void {
    $subject = trim((string) ($_GET['subject'] ?? ''));
    $mentors = connect_mentors($user['id'], $subject);
    $mine = connect_mentorships($user['id']);
    $ask = (string) ($_GET['ask'] ?? '');
    $askMentor = null;
    foreach ($mentors as $m) {
        if ($m['id'] === $ask) {
            $askMentor = $m;
        }
    }
    [$errors, $old] = form_state('mentorship'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.mt_title')) ?></h2><p class="muted"><?= e(t('teach.mt_lead')) ?></p>
    <p><a href="/teach/profile"><?= e(t('teach.mt_offer')) ?></a></p></section>
  <?php if ($askMentor): ?>
  <section class="panel" aria-labelledby="mt-ask"><h2 class="panel__title" id="mt-ask"><?= e(t('teach.mt_ask_title', ['name' => $askMentor['display_name']])) ?></h2>
    <form class="form" method="post" action="/handlers/mentorship-request" novalidate><?= csrf_field() ?><input type="hidden" name="action" value="request"><input type="hidden" name="mentor" value="<?= e($askMentor['id']) ?>">
      <?php view('partials/field', ['name' => 'goals', 'label' => t('teach.mt_goals'), 'type' => 'textarea', 'errors' => $errors, 'old' => $old, 'required' => true, 'hint' => t('teach.mt_goals_hint')]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.mt_send')) ?></button><a class="btn btn--ghost" href="/teach/mentoring"><?= e(t('teach.cancel')) ?></a></p>
    </form></section>
  <?php endif; ?>
  <section class="panel" aria-labelledby="mt-mine"><h2 class="panel__title" id="mt-mine"><?= e(t('teach.mt_mine')) ?></h2>
    <?php if ($mine === []): ?><p class="muted"><?= e(t('teach.mt_mine_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($mine as $m): ?>
      <li class="row-card"><span><strong><?= e($m['other_name']) ?></strong> <span class="chip"><?= e(t('teach.mt_role_' . $m['my_role'])) ?></span> <span class="chip"><?= e(t('teach.mt_status_' . $m['status'])) ?></span>
        <?php if ($m['goals']): ?><br><small class="muted"><?= e(mb_strimwidth((string) $m['goals'], 0, 160, '…')) ?></small><?php endif; ?></span>
        <span class="chips">
        <?php foreach (match (true) {
            $m['status'] === 'proposed' && $m['my_role'] === 'mentor' => ['accept', 'decline'],
            $m['status'] === 'proposed' => ['end'],
            $m['status'] === 'active' && $m['my_role'] === 'mentor' => ['complete', 'end'],
            $m['status'] === 'active' => ['end'],
            default => [],
        } as $act): ?>
          <form class="form form--inline" method="post" action="/handlers/mentorship-request"><?= csrf_field() ?><input type="hidden" name="action" value="<?= e($act) ?>"><input type="hidden" name="id" value="<?= e($m['id']) ?>">
            <?php if ($act === 'complete'): ?><label class="visually-hidden" for="mt-h-<?= e($m['id']) ?>"><?= e(t('teach.mt_hours')) ?></label><input id="mt-h-<?= e($m['id']) ?>" name="hours" type="number" min="0.5" max="<?= e((string) CONNECT_MENTOR_MAX_HOURS) ?>" step="0.5" placeholder="<?= e(t('teach.mt_hours')) ?>" required><?php endif; ?>
            <button class="btn btn--<?= in_array($act, ['accept', 'complete'], true) ? 'primary' : 'ghost' ?> btn--sm" type="submit"><?= e(t('teach.mt_act_' . $act)) ?><span class="visually-hidden"> — <?= e($m['other_name']) ?></span></button></form>
        <?php endforeach; ?></span></li>
    <?php endforeach; ?></ul></section>
  <section class="panel" aria-labelledby="mt-find"><h2 class="panel__title" id="mt-find"><?= e(t('teach.mt_find')) ?></h2>
    <form class="form form--inline" method="get" action="/teach/mentoring"><div class="field"><label for="mt-subject"><?= e(t('teach.mt_subject')) ?></label><input id="mt-subject" name="subject" value="<?= e($subject) ?>"></div>
      <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('teach.res_filter')) ?></button></div></form>
    <?php if ($mentors === []): ?><p class="muted"><?= e(t('teach.mt_none')) ?></p><?php endif; ?>
    <div class="grid grid--2"><?php foreach ($mentors as $m): ?>
      <article class="card"><h3 class="card__title"><?= e($m['display_name']) ?><?php if ($m['verification'] !== 'none'): ?> <span class="chip chip--success"><?= e(t('teach.pf_verification_' . $m['verification'])) ?></span><?php endif; ?></h3>
        <p><?= e($m['headline']) ?></p><p class="muted"><small><?= e(implode(', ', $m['subjects'])) ?><?= $m['years_teaching'] ? ' · ' . e(t('teach.mt_years', ['n' => $m['years_teaching']])) : '' ?></small></p>
        <a class="btn btn--primary btn--sm" href="/teach/mentoring?ask=<?= e($m['id']) ?>#mt-ask"><?= e(t('teach.mt_ask')) ?><span class="visually-hidden"> — <?= e($m['display_name']) ?></span></a></article>
    <?php endforeach; ?></div></section>
<?php });
