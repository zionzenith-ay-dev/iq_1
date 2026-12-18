<?php
/**
 * IQSkool — ExamPrep overview (/learn/examprep/overview?exam=&subject=, PL-086): for one exam and one of its subjects,
 * everything to revise — key concepts, formulas and rules, subtopics, practicals, key points and exam tips — then sample
 * questions with answers, and how results look: mine, IQSkool's best and average, and the real exam's last official
 * results (with their source). Roles: learner · Step 2.1 · Spec: includes/examprep_functions.php ep_overview()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/examprep/overview', function (array $user): void {
    $profile = current_learner_profile();
    $mine = sm_learner_level($profile);
    $exams = array_values(array_filter(examprep_exams(), fn ($x) => ($x['kind'] ?? 'external') !== 'term' && ep_mock_subjects($x) !== []));
    usort($exams, fn ($a, $b) => (int) ($b['level_code'] === $mine) <=> (int) ($a['level_code'] === $mine));
    $exam = examprep_exam((string) ($_GET['exam'] ?? '')) ?? ($exams[0] ?? null);
    $subjects = $exam ? ep_mock_subjects($exam) : [];
    if ($exam === null || $subjects === []) {
        view('partials/ep-head', ['profile' => $profile, 'active' => 'overview', 'title' => t('examprep.ov_title')]);
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('examprep.no_mock')) . '</p></section>';
        return;
    }
    $codes = array_column($subjects, 'subject');
    $sub = in_array($_GET['subject'] ?? '', $codes, true) ? (string) $_GET['subject'] : (in_array('mathematics', $codes, true) ? 'mathematics' : $codes[0]);
    $ov = ep_overview($exam, $sub);
    $samples = ep_samples($ov['level'], $sub);
    $my = $profile ? ep_my_stats($profile, $exam['code']) : null;
    $platform = ep_platform_stats($exam['code']);
    $real = ep_real_results($exam['code']);
    $base = '/learn/examprep/overview?exam=' . rawurlencode($exam['code']);
    view('partials/ep-head', ['profile' => $profile, 'active' => 'overview', 'exam' => $exam['code'], 'title' => t('examprep.ov_title_exam', ['exam' => $exam['name']]), 'lead' => t('examprep.ov_lead')]); ?>
  <section class="panel ep-ov-pick" aria-label="<?= e(t('examprep.ov_pick')) ?>">
    <form class="form form--inline" method="get" action="/learn/examprep/overview">
      <div class="field"><label for="ov-exam"><?= e(t('examprep.ov_exam')) ?></label>
        <select id="ov-exam" name="exam"><?php foreach ($exams as $x): ?><option value="<?= e($x['code']) ?>"<?= $x['code'] === $exam['code'] ? ' selected' : '' ?>><?= e($x['name']) ?> · <?= e($x['level_name']) ?></option><?php endforeach; ?></select></div>
      <div class="form-actions"><button class="btn btn--secondary btn--sm" type="submit"><?= e(t('examprep.ov_show')) ?></button></div></form>
    <nav class="ep-ov-subjects" aria-label="<?= e(t('examprep.ov_subjects')) ?>">
      <?php foreach ($subjects as $s): ?><a href="<?= e($base . '&subject=' . rawurlencode($s['subject'])) ?>"<?= $s['subject'] === $sub ? ' aria-current="page"' : '' ?>><?= e($s['title']) ?></a><?php endforeach; ?></nav>
  </section>

  <section class="ep-perf" aria-labelledby="ep-perf-h"><h2 class="visually-hidden" id="ep-perf-h"><?= e(t('examprep.perf_title')) ?></h2>
    <div class="ep-perf__card ep-perf__card--me"><p class="ep-perf__label"><?= icon('user') ?> <?= e(t('examprep.perf_me')) ?></p>
      <?php if ($my): ?><dl class="ep-perf__nums"><div><dt><?= e(t('examprep.perf_best')) ?></dt><dd><?= e($my['best']) ?>%</dd></div><div><dt><?= e(t('examprep.perf_avg')) ?></dt><dd><?= e($my['avg']) ?>%</dd></div><div><dt><?= e(t('examprep.perf_last')) ?></dt><dd><?= e($my['last']) ?>%</dd></div></dl>
        <p class="ep-perf__note"><?= e(t('examprep.perf_sittings', ['n' => $my['sittings']])) ?></p>
      <?php else: ?><p class="ep-perf__empty"><?= e(t('examprep.perf_me_none')) ?></p><?php endif; ?></div>
    <div class="ep-perf__card ep-perf__card--all"><p class="ep-perf__label"><?= icon('users') ?> <?= e(t('examprep.perf_platform')) ?></p>
      <?php if ($platform): ?><dl class="ep-perf__nums"><div><dt><?= e(t('examprep.perf_best')) ?></dt><dd><?= e($platform['best']) ?>%</dd></div><div><dt><?= e(t('examprep.perf_avg')) ?></dt><dd><?= e($platform['avg']) ?>%</dd></div></dl>
        <p class="ep-perf__note"><?= e(t('examprep.perf_platform_n', ['n' => $platform['sittings'], 'learners' => $platform['learners']])) ?></p>
      <?php else: ?><p class="ep-perf__empty"><?= e(t('examprep.perf_platform_none', ['n' => EP_PLATFORM_MIN])) ?></p><?php endif; ?></div>
    <div class="ep-perf__card ep-perf__card--real"><p class="ep-perf__label"><?= icon('award') ?> <?= e(t('examprep.perf_real')) ?></p>
      <?php if ($real !== []): $r = $real[0]; ?><dl class="ep-perf__nums"><div><dt><?= e($r['year']) ?></dt><dd><?= e(rtrim(rtrim(number_format((float) $r['pct'], 2), '0'), '.')) ?>%</dd></div></dl>
        <p class="ep-perf__note"><?= e($r['metric']) ?><?= isset($r['sitting']) ? ' · ' . e($r['sitting']) : '' ?><?= isset($r['candidates']) ? ' · ' . e(t('examprep.perf_candidates', ['n' => number_format((int) $r['candidates'])])) : '' ?></p>
        <p class="ep-perf__src"><?= e(t('examprep.perf_source')) ?>: <a href="<?= e($r['url']) ?>" rel="noopener noreferrer" target="_blank"><?= e($r['source']) ?></a></p>
      <?php else: ?><p class="ep-perf__empty"><?= e(t('examprep.perf_real_none')) ?></p><?php endif; ?></div>
  </section>

  <section class="panel ep-ov" aria-labelledby="ep-ov-h">
    <p class="eyebrow"><?= e($exam['name']) ?> · <?= e(t('examprep.ov_topics_n', ['n' => count($ov['topics'])])) ?></p>
    <h2 class="panel__title" id="ep-ov-h"><?= e($ov['title']) ?></h2>
    <?php if ($ov['summary'] !== ''): ?><p class="muted"><?= e($ov['summary']) ?></p><?php endif; ?>
    <div class="tk-accs ep-ov__accs">
      <details class="tk-acc" open><summary><?= icon('sparkle') ?> <?= e(t('examprep.ov_concepts')) ?></summary><div class="tk-acc__body">
        <ol class="ep-ov__concepts"><?php foreach ($ov['topics'] as $tp): if ($tp['idea'] === '' && $tp['summary'] === '') { continue; } ?><li><strong><?= e($tp['title']) ?></strong><span><?= e($tp['idea'] !== '' ? $tp['idea'] : $tp['summary']) ?></span></li><?php endforeach; ?></ol></div></details>
      <details class="tk-acc"><summary><?= icon('calc') ?> <?= e(t('examprep.ov_formulas')) ?> <span class="chip"><?= e(count($ov['formulas']) + count($ov['rules'])) ?></span></summary><div class="tk-acc__body">
        <?php if ($ov['formulas'] === [] && $ov['rules'] === []): ?><p class="muted"><?= e(t('examprep.ov_formulas_none')) ?></p><?php endif; ?>
        <?php $groups = []; foreach ($ov['formulas'] as $f) { $groups[(string) ($f['group'] ?? '')][] = $f; } foreach ($groups as $g => $fs): ?>
          <?php if ($g !== ''): ?><h3 class="ep-ov__group"><?= e($g) ?></h3><?php endif; ?>
          <dl class="ep-formulas"><?php foreach ($fs as $f): ?><div><dt><?= e($f['name']) ?></dt><dd><code class="ep-formula"><?= e($f['formula']) ?></code><?php if (!empty($f['note'])): ?><small><?= e($f['note']) ?></small><?php endif; ?></dd></div><?php endforeach; ?></dl>
        <?php endforeach; ?>
        <?php if ($ov['rules'] !== []): ?><h3 class="ep-ov__group"><?= e(t('examprep.ov_rules_lessons')) ?></h3>
          <ul class="ep-ov__rules"><?php foreach ($ov['rules'] as $r): ?><li><span><?= e($r['rule']) ?></span><small class="muted"><?= e($r['topic']) ?></small></li><?php endforeach; ?></ul><?php endif; ?></div></details>
      <details class="tk-acc"><summary><?= icon('list') ?> <?= e(t('examprep.ov_subtopics')) ?> <span class="chip"><?= e(count($ov['topics'])) ?></span></summary><div class="tk-acc__body">
        <ol class="ep-ov__topics"><?php foreach ($ov['topics'] as $tp): ?><li><strong><?= e($tp['title']) ?></strong>
          <?php if ($tp['parts'] !== []): ?><span class="ep-ov__parts"><?php foreach ($tp['parts'] as $p): ?><span class="chip"><?= e($p) ?></span><?php endforeach; ?></span><?php elseif ($tp['summary'] !== ''): ?><small class="muted"><?= e($tp['summary']) ?></small><?php endif; ?></li><?php endforeach; ?></ol></div></details>
      <?php if ($ov['practicals'] !== []): ?>
      <details class="tk-acc"><summary><?= icon('flask') ?> <?= e(t('examprep.ov_practicals')) ?> <span class="chip"><?= e(count($ov['practicals'])) ?></span></summary><div class="tk-acc__body ep-practicals">
        <?php foreach ($ov['practicals'] as $i => $p): ?><article class="ep-practical"><h3><?= e(($i + 1) . '. ' . $p['title']) ?></h3>
          <p><strong><?= e(t('examprep.ov_aim')) ?>:</strong> <?= e($p['aim'] ?? '') ?></p><?php if (!empty($p['apparatus'])): ?><p><strong><?= e(t('examprep.ov_apparatus')) ?>:</strong> <?= e($p['apparatus']) ?></p><?php endif; ?>
          <ol class="lesson-steps"><?php foreach ((array) ($p['steps'] ?? []) as $st): ?><li><?= e($st) ?></li><?php endforeach; ?></ol>
          <?php if (!empty($p['record'])): ?><p class="ep-practical__record"><strong><?= e(t('examprep.ov_record')) ?>:</strong> <?= e($p['record']) ?></p><?php endif; ?></article><?php endforeach; ?></div></details>
      <?php endif; ?>
      <details class="tk-acc"><summary><?= icon('star') ?> <?= e(t('examprep.ov_keypoints')) ?></summary><div class="tk-acc__body">
        <?php foreach ($ov['topics'] as $tp): if ($tp['key_points'] === []) { continue; } ?><h3 class="ep-ov__group"><?= e($tp['title']) ?></h3>
          <ul class="feature-list"><?php foreach ($tp['key_points'] as $kp): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($kp) ?></span></li><?php endforeach; ?></ul><?php endforeach; ?></div></details>
      <?php if ($ov['tips'] !== []): ?>
      <details class="tk-acc"><summary><?= icon('target') ?> <?= e(t('examprep.ov_tips')) ?></summary><div class="tk-acc__body"><ul class="feature-list"><?php foreach ($ov['tips'] as $tip): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($tip) ?></span></li><?php endforeach; ?></ul></div></details>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($samples !== []): ?>
  <section class="panel ep-samples" id="samples" aria-labelledby="ep-samples-h"><h2 class="panel__title" id="ep-samples-h"><?= icon('help') ?> <?= e(t('examprep.samples_title')) ?></h2>
    <p class="muted"><?= e(t('examprep.samples_lead')) ?></p>
    <?php view('partials/ep-samples', ['samples' => $samples]); ?>
    <?php if (ep_blueprint($exam)): ?><p><a class="btn btn--primary btn--sm" href="/learn/examprep/mocks?exam=<?= e(rawurlencode($exam['code'])) ?>"><?= e(t('examprep.samples_mock')) ?></a></p><?php endif; ?>
  </section>
  <?php endif; ?>
<?php });
