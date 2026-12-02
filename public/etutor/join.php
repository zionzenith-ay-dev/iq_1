<?php
/**
 * IQSkool — join an educator (/etutor/join?code=…): the page an eTutor registration link opens. Shows who the educator
 * is and what the link offers (a plan or a live class). Visitors create a parent or student account (the link's
 * code goes with them) or sign in; signed-in adults choose which child (or themself) joins, then go to checkout for the
 * plan or class. Joining lets the educator see the learner's progress until the family ends it.
 * Roles: public · Step 2.4 · docs/CLIENT_REQUIREMENTS.md FR-EN-15–17
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$code = etutor_code_normalise((string) ($_GET['code'] ?? ''));
$link = $code !== '' ? etutor_link_by_code($code) : null;
$problem = etutor_link_problem($link) ?? ($link['educator_status'] !== 'active' ? 'off' : null);
if ($problem === null && isset($_GET['signin'])) {
    require_login();   // returns here after signing in
}
$user = current_user();
csrf_token();
$offer = $problem === null && $link['offer_id'] ? etutor_offer((string) $link['offer_id']) : null;
$plans = etutor_plan_choices();
$learners = [];
if ($user !== null && empty($user['is_child'])) {
    foreach (child_list_for_guardian($user['id']) as $c) {
        $learners[$c['id']] = $c['display_name'];
    }
    $self = current_learner_profile();
    if ($self !== null) {
        $learners[$self['id']] = t('etutor.myself', ['name' => $self['display_name']]);
    }
}

auth_page(['key' => 'etutor-join', 'title' => t('etutor.join_title') . ' | IQSkool', 'aside' => 'none'], function () use ($code, $link, $problem, $user, $offer, $plans, $learners): void { ?>
  <h1><?= e(t('etutor.join_title')) ?></h1>
  <?php if ($problem !== null): ?>
    <div class="alert alert--warning" role="status"><?= e(t('etutor.link_' . $problem)) ?></div>
    <form class="form" method="get" action="/etutor/join"><div class="field"><label for="et-code"><?= e(t('etutor.enter_code')) ?></label><input id="et-code" name="code" autocomplete="off" maxlength="12" value="<?= e($code) ?>" required></div>
      <button class="btn btn--secondary" type="submit"><?= e(t('etutor.continue')) ?></button></form>
  <?php return; endif; ?>
  <p class="lead"><?= e(t('etutor.join_lead', ['name' => $link['educator_name']])) ?></p>
  <?php if ($link['headline']): ?><p class="muted"><?= e((string) $link['headline']) ?></p><?php endif; ?>
  <?php if ($offer): ?>
    <div class="card"><h2 class="card__title"><?= e($offer['title']) ?></h2>
      <p class="muted"><?= e(t('etutor.class_line', ['subject' => $offer['subject'], 'n' => $offer['lessons_per_month'], 'min' => $offer['lesson_minutes'], 'price' => format_money((int) $offer['monthly_price_minor'])])) ?></p>
      <?php if ($offer['description']): ?><p><?= e((string) $offer['description']) ?></p><?php endif; ?></div>
  <?php elseif ($link['plan_code']): ?>
    <p><?= e(t('etutor.join_plan', ['plan' => $plans[$link['plan_code']] ?? $link['plan_code']])) ?> <a href="/pricing"><?= e(t('etutor.see_plans')) ?></a></p>
  <?php endif; ?>
  <ul><li><?= e(t('etutor.join_point_progress')) ?></li><li><?= e(t('etutor.join_point_classes')) ?></li><li><?= e(t('etutor.join_point_leave')) ?></li></ul>

  <?php if ($user === null): ?>
    <p class="form-actions"><a class="btn btn--primary" href="/register?role=parent&amp;etutor=<?= e($code) ?>"><?= e(t('etutor.join_as_parent')) ?></a>
      <a class="btn btn--secondary" href="/register?role=student&amp;etutor=<?= e($code) ?>"><?= e(t('etutor.join_as_student')) ?></a></p>
    <p><?= e(t('etutor.have_account')) ?> <a href="/etutor/join?code=<?= e($code) ?>&amp;signin=1"><?= e(t('etutor.sign_in')) ?></a></p>
    <p class="field__hint"><?= e(t('etutor.under13')) ?></p>
  <?php elseif (!empty($user['is_child'])): ?>
    <div class="alert alert--info" role="status"><?= e(t('etutor.child_ask_parent')) ?></div>
  <?php elseif ($learners === []): ?>
    <div class="alert alert--info" role="status"><?= e(t('etutor.no_learner')) ?> <a href="/children/add"><?= e(t('etutor.add_child')) ?></a></div>
  <?php else: ?>
    <form class="form" method="post" action="/handlers/etutor-join"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($code) ?>">
      <fieldset class="role-picker"><legend><?= e(t('etutor.who_joins')) ?></legend>
        <?php $first = true; foreach ($learners as $id => $name): ?>
          <label class="role-option"><input type="radio" name="learner" value="<?= e($id) ?>"<?= $first ? ' checked' : '' ?>><span><strong><?= e($name) ?></strong></span></label>
        <?php $first = false; endforeach; ?></fieldset>
      <?php if ($offer): ?>
        <div class="field"><label for="et-months"><?= e(t('etutor.term')) ?></label><select id="et-months" name="months"><?php foreach ((array) config('payments.etutor_months') as $m): ?><option value="<?= e((string) $m) ?>"><?= e(t('etutor.months_n', ['n' => $m])) ?></option><?php endforeach; ?></select></div>
      <?php endif; ?>
      <button class="btn btn--primary btn--lg btn--block" type="submit"><?= e(t('etutor.join_button', ['name' => $link['educator_name']])) ?></button>
    </form>
  <?php endif; ?>
<?php });
