<?php
/**
 * IQSkool — ExamPrep mocks for one exam (/learn/examprep/mocks?exam=): what the mock contains, the rules, start or resume,
 * and past sittings with their reports. PL-081: choose the level (Standard, Advanced, Genius, Super-kid — each from its
 * own questions), one attempt a month, and "Set date" for the next attempt.
 * Roles: learner (Pro) · Step 2.1 · Spec: includes/examprep_functions.php ep_blueprint(), ep_difficulties()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep/mocks', function (array $user): void {
    $profile = current_learner_profile();
    $exam = examprep_exam((string) ($_GET['exam'] ?? ''));
    $bp = $exam ? ep_blueprint($exam) : null;
    if ($exam === null || $bp === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('examprep.no_mock')) . '</p><a class="btn btn--secondary" href="/learn/examprep">' . e(t('examprep.hub_title')) . '</a></section>';
        return;
    }
    $history = $profile ? ep_history($profile, $exam['code']) : [];
    $open = array_values(array_filter($history, fn ($h) => $h['status'] === 'in_progress' && strtotime((string) $h['deadline_at'] . ' UTC') > time()));
    $levels = ep_difficulties($exam, $bp);
    $plan = $profile ? ep_plan($profile, $exam['code']) : null;
    $next = $profile ? ep_next_allowed($profile, $exam['code']) : gmdate('Y-m-d');
    $locked = !$open && $next > gmdate('Y-m-d');
    $pick = $plan['difficulty'] ?? 'std';
    view('partials/ep-head', ['profile' => $profile, 'active' => 'mocks', 'exam' => $exam['code'], 'title' => (string) ($exam['full_name'] ?? $exam['name'])]); ?>
  <section class="panel"><p class="eyebrow"><a href="/learn/examprep"><?= e(t('examprep.hub_title')) ?></a></p>
    <h2 class="panel__title"><?= e(t('examprep.mocks_title', ['exam' => $exam['name']])) ?></h2><p class="muted"><?= e(t('examprep.mocks_lead')) ?></p>
    <div class="grid grid--2">
      <div class="card"><h3 class="card__title"><?= e(t('examprep.sections')) ?></h3>
        <ul><?php foreach ($bp['sections'] as $sec): ?><li><?= e(t('examprep.section_row', ['subject' => $sec['title'], 'n' => $sec['items']])) ?></li><?php endforeach; ?></ul>
        <p><strong><?= e(t('examprep.time')) ?>:</strong> <?= e(t('examprep.minutes', ['n' => $bp['minutes']])) ?></p></div>
      <div class="card"><h3 class="card__title"><?= e(t('examprep.rules')) ?></h3>
        <ul><?php foreach ([1, 2, 3, 4] as $i): ?><li><?= e(t('examprep.rule_' . $i)) ?></li><?php endforeach; ?></ul></div>
    </div>
    <div class="ep-start__bar"><form method="post" action="/handlers/examprep-cbt-start" class="ep-start"><?= csrf_field() ?>
      <input type="hidden" name="exam" value="<?= e($exam['code']) ?>">
      <?php if (!$open): ?>
      <fieldset class="ep-levels"><legend><?= e(t('examprep.difficulty')) ?></legend>
        <?php foreach ($levels as $d => $lv): ?>
        <label class="ep-level ep-level--<?= e($d) ?><?= $lv['ready'] ? '' : ' ep-level--off' ?>"><input type="radio" name="difficulty" value="<?= e($d) ?>"<?= $lv['ready'] ? '' : ' disabled' ?><?= $d === $pick && $lv['ready'] ? ' checked' : '' ?>>
          <span><strong><?= e(t("examprep.diff.$d")) ?></strong><small><?= e(t("examprep.diff_note.$d")) ?></small>
            <small class="ep-level__pool"><?= e($lv['ready'] ? t('examprep.diff_pool', ['n' => $lv['pool']]) : t('examprep.diff_soon')) ?></small></span></label>
        <?php endforeach; ?>
      </fieldset>
      <?php endif; ?>
      <p class="muted ep-start__rule"><?= icon('info') ?> <?= e($locked ? t('examprep.month_used', ['date' => format_date($next)]) : t('examprep.month_rule')) ?></p>
      <button class="btn btn--primary" type="submit"<?= $locked ? ' disabled' : '' ?>><?= e(t($open ? 'examprep.resume' : 'examprep.start')) ?></button></form>
      <?php if ($profile): view('partials/ep-set-date', ['exam' => $exam['code'], 'plan' => $plan, 'next' => $next, 'return' => '/learn/examprep/mocks?exam=' . $exam['code'], 'levels' => $levels]); endif; ?>
      <?php if ($plan): ?><span class="chip chip--plan-date"><?= icon('calendar') ?> <?= e(t('examprep.planned_for', ['date' => format_date($plan['planned_for'])])) ?> · <?= e(t('examprep.diff.' . $plan['difficulty'])) ?></span><?php endif; ?></div></section>
  <section class="panel" aria-labelledby="ep-history"><h2 class="panel__title" id="ep-history"><?= e(t('examprep.history')) ?></h2>
    <?php if ($history === []): ?><p class="muted"><?= e(t('examprep.history_none')) ?></p><?php else: ?>
    <table class="table"><caption class="visually-hidden"><?= e(t('examprep.history')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('examprep.col_date')) ?></th><th scope="col" class="num"><?= e(t('examprep.col_score')) ?></th><th scope="col"><?= e(t('examprep.col_status')) ?></th><th scope="col"><?= e(t('examprep.col_report')) ?></th></tr></thead>
      <tbody><?php foreach ($history as $h): ?><tr><td><?= e(format_date(substr((string) $h['started_at'], 0, 10))) ?></td>
        <td class="num"><?= $h['pct'] === null ? '—' : e($h['pct'] . '%') ?></td><td><?= e(t('examprep.status_' . $h['status'])) ?></td>
        <td><?php if ($h['status'] !== 'in_progress'): ?><a href="/learn/examprep/report?session=<?= e($h['id']) ?>"><?= e(t('examprep.view_report')) ?></a><?php else: ?><a href="/learn/examprep/cbt?session=<?= e($h['id']) ?>"><?= e(t('examprep.resume')) ?></a><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table><?php endif; ?></section>
<?php });
