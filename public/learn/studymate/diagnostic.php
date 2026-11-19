<?php
/**
 * IQSkool — StudyMate placement test (/learn/studymate/diagnostic?level=&subject=): one question from each lesson topic;
 * topics answered right are marked as known and the learner's roadmap for the subject is built from the result.
 * Without a subject: choose one. Roles: learner · Step 1.2 · Spec: docs/ARCHITECTURE.md §8.1
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/diagnostic', function (array $user): void {
    $profile = current_learner_profile();
    $live = sm_live_subjects();
    $level = (string) ($_GET['level'] ?? '');
    $subject = (string) ($_GET['subject'] ?? '');
    $s = isset($live[$level][$subject]) ? sm_subject($level, $subject) : null;
    if ($s === null) {
        $mine = sm_level_for_band($profile['band'] ?? null);
        $names = array_column(curriculum_levels(), 'name', 'code'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.diag_pick')) ?></h2><p class="muted"><?= e(t('learner.diag_pick_lead')) ?></p>
    <?php foreach (array_merge(isset($live[$mine]) ? [$mine => $live[$mine]] : [], array_diff_key($live, [$mine => 1])) as $lv => $subjects): ?>
      <h3><?= e($names[$lv] ?? $lv) ?><?= $lv === $mine ? ' · ' . e(t('learner.your_level')) : '' ?></h3>
      <ul class="list-plain"><?php foreach ($subjects as $code => $title): ?>
        <li class="row-card"><span><strong><?= e($title) ?></strong></span>
          <a class="btn btn--primary btn--sm" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($lv)) ?>&amp;subject=<?= e(rawurlencode($code)) ?>"><?= e(t('learner.diag_take')) ?></a></li>
      <?php endforeach; ?></ul>
    <?php endforeach; ?></section>
<?php
        return;
    }
    $items = sm_diagnostic_items($s);
    $key = "$level/$subject";
    $result = $_SESSION['sm_diag'][$key] ?? null;
    unset($_SESSION['sm_diag'][$key]); ?>
  <section class="panel" id="diagnostic">
    <?php view('partials/band-theme', ['target' => '#diagnostic form']); ?>
    <p class="eyebrow"><a href="/learn/studymate/diagnostic"><?= e(t('learner.diag_title')) ?></a> · <a href="<?= e(sm_url('subject', $level, $subject)) ?>"><?= e($s['title']) ?></a></p>
    <h2 class="panel__title"><?= e(t('learner.diag_subject_title', ['subject' => $s['title']])) ?></h2>
    <?php if ($result): ?>
      <div class="alert alert--success" role="status"><strong><?= e(t('learner.diag_result', ['correct' => $result['correct'], 'total' => $result['total']])) ?></strong></div>
      <div class="grid grid--2">
        <div class="card"><h3 class="card__title"><?= e(t('learner.diag_known')) ?></h3>
          <?php if ($result['known'] === []): ?><p class="muted"><?= e(t('learner.diag_none_known')) ?></p><?php else: ?>
          <ul><?php foreach ($result['known'] as $c): [, $tp] = sm_topic($s, $c); ?><li><?= e($tp['title'] ?? $c) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
        <div class="card"><h3 class="card__title"><?= e(t('learner.diag_gaps')) ?></h3>
          <?php if ($result['gaps'] === []): ?><p class="muted"><?= e(t('learner.diag_all_known')) ?></p><?php else: ?>
          <ol><?php foreach ($result['gaps'] as $c): [, $tp] = sm_topic($s, $c); ?><li><?= e($tp['title'] ?? $c) ?></li><?php endforeach; ?></ol><?php endif; ?></div>
      </div>
      <p class="form-actions"><a class="btn btn--primary" href="/learn/studymate/roadmap"><?= e(t('learner.roadmap_title')) ?></a>
        <?php if ($result['gaps'] !== []): [, $first] = sm_topic($s, $result['gaps'][0]); ?><a class="btn btn--secondary" href="<?= e(sm_url('lesson', $level, $subject, $result['gaps'][0])) ?>"><?= e(t('learner.open_lesson')) ?>: <?= e($first['title'] ?? '') ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($subject)) ?>"><?= e(t('learner.diag_again')) ?></a></p>
    <?php else: ?>
      <p class="muted"><?= e(t('learner.diag_lead', ['n' => count($items)])) ?></p>
      <form class="form" method="post" action="/handlers/studymate-diagnostic-submit"><?= csrf_field() ?>
        <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>">
        <?php foreach ($items as $k => $it): ?>
          <fieldset class="quiz-q"><legend><?= e(($k + 1) . '. ' . $it['q']['q']) ?> <small class="muted">(<?= e($it['topic']['title']) ?>)</small></legend>
            <?php foreach ($it['q']['options'] as $oi => $opt): ?>
              <label class="check"><input type="radio" name="a[<?= e($k) ?>]" value="<?= e($oi) ?>" required><span><?= e($opt) ?></span></label>
            <?php endforeach; ?></fieldset>
        <?php endforeach; ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('learner.diag_submit')) ?></button></div>
      </form>
    <?php endif; ?>
  </section>
<?php });
