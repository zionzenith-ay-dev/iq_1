<?php
/**
 * IQSkool — ExamPrep hub (/learn/examprep): exams for the learner's level first, whether a mock is ready for each, and the
 * last score. PL-081: "Set date" next to "About this exam" (the date of the next attempt; one attempt per exam a month)
 * and one End-of-term mock card for learners not in a terminal class (their class and the term pick the topics; PL-086: they
 * choose 1st, 2nd or 3rd term), the ExamPrep header band and an Overview link on each exam.
 * Roles: learner · Step 2.1 · Spec: docs/ARCHITECTURE.md §8.3 · includes/examprep_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep', function (array $user): void {
    $profile = current_learner_profile();
    $mine = sm_learner_level($profile);
    $exams = examprep_exams();
    usort($exams, fn ($a, $b) => (int) ($b['level_code'] === $mine) <=> (int) ($a['level_code'] === $mine));
    $last = [];
    foreach ($profile ? ep_history($profile) : [] as $h) {
        if ($h['pct'] !== null && !isset($last[$h['exam_code']])) {
            $last[$h['exam_code']] = (int) $h['pct'];
        }
    }
    view('partials/ep-head', ['profile' => $profile, 'active' => 'exams']); ?>
  <?php $open = $profile ? ep_scheduled_open_for($profile) : []; if ($open !== []): ?>
  <section class="panel" aria-labelledby="ep-sched"><h2 class="panel__title" id="ep-sched"><?= e(t('examprep.sm_open_title')) ?></h2>
    <ul class="list-plain"><?php foreach ($open as $m): ?>
      <li class="row-card"><span><strong><?= e($m['title']) ?></strong> · <?= e($m['exam_name']) ?><br><small class="muted"><?= e(t('examprep.sm_closes_at', ['date' => format_date($m['closes_at'], 'j M, H:i')])) ?></small></span>
        <?php if ($m['my_session']): ?><a class="btn btn--secondary btn--sm" href="/learn/examprep/report?session=<?= e($m['my_session']) ?>"><?= e(t('examprep.sm_your_result')) ?></a>
        <?php else: ?><form method="post" action="/handlers/examprep-cbt-start"><?= csrf_field() ?><input type="hidden" name="exam" value="<?= e($m['exam_code']) ?>"><input type="hidden" name="scheduled" value="<?= e($m['id']) ?>">
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('examprep.sm_start')) ?><span class="visually-hidden"> — <?= e($m['title']) ?></span></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>
  <?php // PL-086: one card for the 1st, 2nd or 3rd term exam (non-terminal classes); this term is picked first
  $terms = [];
  foreach ([1, 2, 3] as $n) {
      $terms[$n] = ep_term_mock($profile, $n);
  }
  $now = ep_school_term();
  $pick = (int) ($_GET['term'] ?? 0);
  $pick = isset($terms[$pick]) && $terms[$pick] !== null ? $pick : ($terms[$now] !== null ? $now : (int) (array_key_first(array_filter($terms)) ?? $now));
  $tm = $terms[$pick] ?? null; if ($tm !== null): $tcode = $tm['exam']['code']; $tlv = ep_term_difficulties($tm); $tplan = ep_plan($profile, $tcode); $tnext = ep_next_allowed($profile, $tcode);
      $tclass = t('examprep.class_' . ['elementary' => 'primary', 'middle-school' => 'jss', 'high-school' => 'ss', 'a-level' => 'al'][$tm['exam']['level_code']], ['n' => $tm['year']]); ?>
  <section class="panel ep-term" aria-labelledby="ep-term"><div class="ep-term__body">
    <p class="eyebrow"><?= icon('calendar') ?> <?= e($tclass) ?></p>
    <h2 class="panel__title" id="ep-term"><?= e(t('examprep.term_title')) ?></h2>
    <nav class="ep-terms" aria-label="<?= e(t('examprep.term_pick')) ?>">
      <?php foreach ($terms as $n => $tx): $label = t('examprep.term_n.' . $n); ?>
        <?php if ($tx === null): ?><span class="ep-terms__tab is-off"><?= e($label) ?><small><?= e(t('examprep.term_none')) ?></small></span>
        <?php else: ?><a class="ep-terms__tab" href="/learn/examprep?term=<?= e($n) ?>#ep-term"<?= $n === $pick ? ' aria-current="page"' : '' ?>><?= e($label) ?><small><?= e($n === $now ? t('examprep.term_now') : t('examprep.term_subjects', ['n' => count($tx['sections'])])) ?></small></a><?php endif; ?>
      <?php endforeach; ?></nav>
    <p class="muted"><?= e(t('examprep.term_lead', ['class' => $tclass, 'term' => t('examprep.term_n.' . $pick)])) ?></p>
    <ul class="ep-term__facts"><li><?= e(t('examprep.term_subjects', ['n' => count($tm['sections'])])) ?></li><li><?= e(t('examprep.mock_ready', ['n' => $tm['items'], 'minutes' => $tm['minutes']])) ?></li>
      <?php if ($tplan): ?><li class="ep-term__plan"><?= e(t('examprep.planned_for', ['date' => format_date($tplan['planned_for'])])) ?> · <?= e(t('examprep.diff.' . $tplan['difficulty'])) ?></li><?php endif; ?>
      <?php if ($tnext > gmdate('Y-m-d')): ?><li><?= e(t('examprep.next_from', ['date' => format_date($tnext)])) ?></li><?php endif; ?></ul>
    <div class="ep-term__actions"><form method="post" action="/handlers/examprep-cbt-start" class="ep-term__start"><?= csrf_field() ?><input type="hidden" name="exam" value="<?= e($tcode) ?>"><input type="hidden" name="term" value="<?= e($pick) ?>">
      <label for="ep-term-diff"><?= e(t('examprep.difficulty')) ?></label>
      <select id="ep-term-diff" name="difficulty"><?php foreach ($tlv as $d => $lv): ?><option value="<?= e($d) ?>"<?= $lv['ready'] ? '' : ' disabled' ?><?= ($tplan['difficulty'] ?? 'std') === $d ? ' selected' : '' ?>><?= e(t("examprep.diff.$d") . ($lv['ready'] ? '' : ' — ' . t('examprep.diff_soon'))) ?></option><?php endforeach; ?></select>
      <button class="btn btn--primary btn--sm" type="submit"<?= $tnext > gmdate('Y-m-d') ? ' disabled' : '' ?>><?= e(t('examprep.term_start_n', ['term' => t('examprep.term_n.' . $pick)])) ?></button>
    </form>
    <?php view('partials/ep-set-date', ['exam' => $tcode, 'plan' => $tplan, 'next' => $tnext, 'return' => '/learn/examprep', 'levels' => $tlv]); ?></div>
  </div></section>
  <?php endif; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('examprep.hub_title')) ?></h2><p class="muted"><?= e(t('examprep.hub_lead')) ?> <?= e(t('examprep.month_rule')) ?></p>
    <div class="grid grid--3">
      <?php foreach ($exams as $ex): $bp = ep_blueprint($ex); $plan = $profile ? ep_plan($profile, $ex['code']) : null; $next = $profile ? ep_next_allowed($profile, $ex['code']) : gmdate('Y-m-d'); ?>
        <div class="card ep-card"><p class="eyebrow"><?= e($ex['level_name']) ?><?= $ex['level_code'] === $mine ? ' · ' . e(t('examprep.your_level')) : '' ?></p>
          <h3 class="card__title"><?= e($ex['name']) ?></h3>
          <p class="muted"><small><?= e($bp ? t('examprep.mock_ready', ['n' => $bp['items'], 'minutes' => $bp['minutes']]) : t('examprep.mock_soon')) ?></small></p>
          <p class="ep-card__chips"><?php if (isset($last[$ex['code']])): ?><span class="chip"><?= e(t('examprep.last_score', ['pct' => $last[$ex['code']]])) ?></span><?php endif; ?>
            <?php if ($plan): ?><span class="chip chip--plan-date"><?= icon('calendar') ?> <?= e(t('examprep.planned_for', ['date' => format_date($plan['planned_for'])])) ?></span><?php endif; ?>
            <?php if ($bp && $next > gmdate('Y-m-d')): ?><span class="chip"><?= e(t('examprep.next_from', ['date' => format_date($next)])) ?></span><?php endif; ?></p>
          <div class="ep-card__actions"><div class="ep-card__row"><?php if ($bp): ?><a class="btn btn--primary btn--sm ep-card__go" href="/learn/examprep/mocks?exam=<?= e(rawurlencode($ex['code'])) ?>"><?= e(t('examprep.open_mocks')) ?></a><?php endif; ?>
            <?php if (ep_mock_subjects($ex) !== []): ?><a class="btn btn--secondary btn--sm" href="/learn/examprep/overview?exam=<?= e(rawurlencode($ex['code'])) ?>"><?= icon('book') ?> <?= e(t('examprep.head_tab_overview')) ?></a><?php endif; ?></div>
            <div class="ep-card__row"><a class="btn btn--ghost btn--sm" href="/examprep/exam?slug=<?= e(rawurlencode($ex['code'])) ?>"><?= e(t('examprep.exam_page')) ?></a>
            <?php if ($bp && $profile): view('partials/ep-set-date', ['exam' => $ex['code'], 'plan' => $plan, 'next' => $next, 'return' => '/learn/examprep', 'levels' => ep_difficulties($ex, $bp)]); endif; ?></div></div></div>
      <?php endforeach; ?></div></section>
<?php });
