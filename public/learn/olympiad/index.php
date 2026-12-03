<?php
/** IQSkool — Olympiad (/learn/olympiad): daily challenge with streak; contests for the learner's age group grouped as the annual Olympiad (qualifiers and final), special competitions and practice rounds; results and certificates. Roles: learner · Step 3.1 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/olympiad', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $today = gmdate('Y-m-d');
    $q = ol_daily_question(sm_level_for_band((string) $profile['band']), $today);
    $done = ol_daily_answered($profile, $today);
    $flash = $_SESSION['daily_result'] ?? null;
    unset($_SESSION['daily_result']);
    $awards = (array) trans_raw('olympiad.awards'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('trophy') ?> <?= e(t('olympiad.title')) ?></h2>
    <p class="muted"><?= e(t('olympiad.lead')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('olympiad.daily')) ?> <span class="chip"><?= e(t('olympiad.streak', ['n' => ol_daily_streak($profile)])) ?></span></h2>
    <p class="muted"><?= e(t('olympiad.daily_lead')) ?></p>
    <?php if ($q === null): ?><p class="muted"><?= e(t('olympiad.no_daily')) ?></p>
    <?php else: ?>
      <p class="field__hint"><?= e(t('olympiad.from', ['subject' => $q['subject'], 'topic' => $q['topic']])) ?></p>
      <?php if ($flash !== null): ?><p class="alert alert--<?= $flash['correct'] ? 'success' : 'warning' ?>" role="status"><?= e($flash['correct'] ? t('olympiad.done_right') : t('olympiad.done_wrong', ['answer' => $flash['answer']])) ?><?= $flash['explain'] !== '' ? ' ' . e($flash['explain']) : '' ?></p>
      <?php elseif ($done !== null): ?><p><?= e((int) $done['success'] === 1 ? t('olympiad.done_right') : t('olympiad.done_wrong', ['answer' => (string) $q['options'][(int) $q['answer']]])) ?></p><?php endif; ?>
      <?php if ($done === null && $flash === null): ?>
        <form class="form" method="post" action="/handlers/olympiad-daily"><?= csrf_field() ?>
          <fieldset class="role-picker"><legend><strong><?= e((string) $q['q']) ?></strong></legend>
            <?php foreach ($q['options'] as $i => $o): ?><label class="role-option"><input type="radio" name="choice" value="<?= $i ?>" required><span><?= e((string) $o) ?></span></label><?php endforeach; ?></fieldset>
          <button class="btn btn--primary" type="submit"><?= e(t('olympiad.answer')) ?></button></form>
      <?php endif; ?>
    <?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('olympiad.contests')) ?></h2>
    <?php $contests = ol_contests_for($profile); if ($contests === []): ?><p class="muted"><?= e(t('olympiad.no_contests')) ?></p><?php endif; ?>
    <?php $groupNames = (array) trans_raw('olympiad.groups'); $groupLeads = (array) trans_raw('olympiad.group_leads');
    foreach (ol_contests_grouped($contests) as $group => $list): if ($contests === []) { break; } ?>
    <h3 id="ol-<?= e($group) ?>"><?= e((string) $groupNames[$group]) ?></h3>
    <p class="muted"><small><?= e((string) $groupLeads[$group]) ?></small></p>
    <?php if ($list === []): ?><p class="muted"><?= e(t('olympiad.group_none')) ?></p><?php endif; ?>
    <ul class="list-plain" aria-labelledby="ol-<?= e($group) ?>"><?php foreach ($list as $c): $rules = json_decode((string) $c['rules'], true) ?: []; $open = $c['starts_at'] <= gmdate('Y-m-d H:i:s'); ?>
      <li class="row-card"><span><strong><?= e($c['name']) ?></strong>
        <br><small class="muted"><?= e(olympiad_subjects()[$c['subject']] ?? $c['subject']) ?> · <?= e(t('olympiad.problems', ['n' => $c['problems']])) ?> · <?= e(t('olympiad.minutes', ['n' => (int) ($rules['minutes'] ?? 30)])) ?>
          · <?= e($open ? t('olympiad.closes', ['date' => format_date($c['ends_at'], 'j M H:i')]) : t('olympiad.opens', ['date' => format_date($c['starts_at'], 'j M H:i')])) ?> · <?= e(t('olympiad.free')) ?></small></span>
        <span class="row-card__actions">
          <?php if ($c['reg_status'] === null): ?><form method="post" action="/handlers/olympiad-register"><?= csrf_field() ?><input type="hidden" name="contest" value="<?= e($c['id']) ?>">
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('olympiad.register')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></button></form>
          <?php elseif ($c['finished_at'] !== null): ?><a class="btn btn--secondary btn--sm" href="/learn/olympiad/contest?id=<?= e($c['id']) ?>"><?= e(t('olympiad.finished')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></a>
          <?php elseif ($open): ?><a class="btn btn--primary btn--sm" href="/learn/olympiad/contest?id=<?= e($c['id']) ?>"><?= e(t('olympiad.enter')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></a>
          <?php else: ?><span class="chip"><?= e(t('olympiad.registered')) ?></span><?php endif; ?></span></li>
    <?php endforeach; ?></ul>
    <?php endforeach; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('olympiad.results')) ?></h2>
    <?php $res = ol_my_results($profile); if ($res === []): ?><p class="muted"><?= e(t('olympiad.no_results')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($res as $r): ?>
      <li class="row-card"><span><strong><?= e($r['name']) ?></strong><br><small class="muted"><?= e(t('olympiad.score', ['score' => (float) $r['score']])) ?><?= $r['rank_position'] ? ' · ' . e(t('olympiad.rank', ['rank' => $r['rank_position'], 'n' => $r['participants']])) : '' ?></small></span>
        <span class="row-card__actions"><?php if ($r['award']): ?><span class="chip"><?= e($awards[$r['award']] ?? $r['award']) ?></span><?php endif; ?>
          <?php if ($r['certificate_code']): ?><a href="/verify-certificate?code=<?= e($r['certificate_code']) ?>"><?= e(t('olympiad.certificate')) ?><span class="visually-hidden"> — <?= e($r['name']) ?></span></a><?php endif; ?></span></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
