<?php
/**
 * IQSkool — StudyMate placement test (/learn/studymate/diagnostic?level=&subject=): one question from each lesson topic;
 * topics answered right are marked as known and the learner's roadmap for the subject is built from the result.
 * Elementary (&stage=p1-2|p3-4|p5-6): a gap check for a class group — the group and the groups before it, so gaps from
 * earlier classes come first on the roadmap. Without a subject: choose one. Roles: learner · Step 1.2 · Spec: docs/ARCHITECTURE.md §8.1
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/diagnostic', function (array $user): void {
    $profile = current_learner_profile();
    $live = sm_live_subjects();
    $level = (string) ($_GET['level'] ?? '');
    $subject = (string) ($_GET['subject'] ?? '');
    $s = isset($live[$level][$subject]) && sm_level_open($profile, $level) ? sm_subject($level, $subject) : null;   // PL-075: own class category only
    if ($s === null) {
        $mine = sm_learner_level($profile);
        $names = array_column(curriculum_levels(), 'name', 'code'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.diag_pick')) ?></h2><p class="muted"><?= e(t('learner.diag_pick_lead')) ?></p>
    <?php foreach (array_filter(array_merge(isset($live[$mine]) ? [$mine => $live[$mine]] : [], array_diff_key($live, [$mine => 1])), fn ($lv) => sm_level_open($profile, (string) $lv), ARRAY_FILTER_USE_KEY) as $lv => $subjects): ?>
      <h3><?= e($names[$lv] ?? $lv) ?><?= $lv === $mine ? ' · ' . e(t('learner.your_level')) : '' ?></h3>
      <ul class="list-plain"><?php foreach ($subjects as $code => $title): ?>
        <li class="row-card"><span><strong><?= e($title) ?></strong></span>
          <a class="btn btn--primary btn--sm" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($lv)) ?>&amp;subject=<?= e(rawurlencode($code)) ?>"><?= e(t('learner.diag_take')) ?></a></li>
      <?php endforeach; ?></ul>
    <?php endforeach; ?></section>
<?php
        return;
    }
    if (!learner_has_tier($profile['id'] ?? null, 'pro')) {   // PL-079: Free = curriculum and outlines only ?>
  <section class="panel"><p class="alert alert--info"><?= e(t('learner.topic_locked')) ?></p>
    <a class="btn btn--primary" href="<?= e(learner_upgrade_url($user, $profile, 'pro')) ?>"><?= e(t('learner.upgrade')) ?></a> <a class="btn btn--secondary" href="<?= e(sm_url('subject', $level, $subject)) ?>"><?= e($s['title']) ?></a></section>
<?php
        return;
    }
    $stage = sm_stage_param($level, isset($_GET['stage']) ? (string) $_GET['stage'] : null);
    $mineStage = sm_stage_for($profile, $level);
    $items = sm_diagnostic_items($s, $stage);
    $key = "$level/$subject/" . ($stage ?? '');
    $result = $_SESSION['sm_diag'][$key] ?? null;
    unset($_SESSION['sm_diag'][$key]); ?>
  <section class="panel" id="diagnostic">
    <?php view('partials/band-theme', ['target' => '#diagnostic form']); ?>
    <p class="eyebrow"><a href="/learn/studymate/diagnostic"><?= e(t('learner.diag_title')) ?></a> · <a href="<?= e(sm_url('subject', $level, $subject)) ?>"><?= e($s['title']) ?></a></p>
    <h2 class="panel__title"><?= e($stage !== null ? t('learner.gap_title', ['subject' => $s['title'], 'stage' => sm_stage_label($stage)]) : t('learner.diag_subject_title', ['subject' => $s['title']])) ?></h2>
    <?php if (sm_stages($level) !== [] && !$result): ?>
      <nav class="stage-pick" aria-label="<?= e(t('learner.stage_pick')) ?>"><p class="muted"><?= e(t('learner.stage_pick_lead')) ?></p>
        <ul class="chips"><?php foreach (sm_stages($level) as $st): ?>
          <li><a class="chip<?= $st === $stage ? ' chip--pro' : '' ?>"<?= $st === $stage ? ' aria-current="page"' : '' ?> href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($subject)) ?>&amp;stage=<?= e($st) ?>"><?= e(sm_stage_label($st)) ?><?= $st === $mineStage ? ' · ' . e(t('learner.stage_yours')) : '' ?></a></li>
        <?php endforeach; ?>
          <li><a class="chip<?= $stage === null ? ' chip--pro' : '' ?>"<?= $stage === null ? ' aria-current="page"' : '' ?> href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($subject)) ?>"><?= e(t('learner.stage_whole')) ?></a></li></ul></nav>
    <?php endif; ?>
    <?php if ($result): ?>
      <div class="alert alert--success" role="status"><strong><?= e(t('learner.diag_result', ['correct' => $result['correct'], 'total' => $result['total']])) ?></strong></div>
      <div class="grid grid--2">
        <div class="card"><h3 class="card__title"><?= e(t('learner.diag_known')) ?></h3>
          <?php if ($result['known'] === []): ?><p class="muted"><?= e(t('learner.diag_none_known')) ?></p><?php else: ?>
          <ul><?php foreach ($result['known'] as $c): [, $tp] = sm_topic($s, $c); ?><li><?= e($tp['title'] ?? $c) ?></li><?php endforeach; ?></ul><?php endif; ?></div>
        <div class="card"><h3 class="card__title"><?= e(t('learner.diag_gaps')) ?></h3>
          <?php if ($result['gaps'] === []): ?><p class="muted"><?= e(t('learner.diag_all_known')) ?></p><?php else: ?>
          <ol><?php foreach ($result['gaps'] as $c): [, $tp] = sm_topic($s, $c); $from = $tp['stage'] ?? null; ?><li><?= e($tp['title'] ?? $c) ?><?php if ($stage !== null && $from !== null && $from !== $stage): ?> <span class="chip chip--draw"><?= e(t('learner.gap_from', ['stage' => sm_stage_label($from)])) ?></span><?php endif; ?></li><?php endforeach; ?></ol><?php endif; ?></div>
      </div>
      <p class="form-actions"><a class="btn btn--primary" href="/learn/studymate/roadmap"><?= e(t('learner.roadmap_title')) ?></a>
        <?php if ($result['gaps'] !== []): [, $first] = sm_topic($s, $result['gaps'][0]); ?><a class="btn btn--secondary" href="<?= e(sm_url('lesson', $level, $subject, $result['gaps'][0])) ?>"><?= e(t('learner.open_lesson')) ?>: <?= e($first['title'] ?? '') ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="/learn/studymate/diagnostic?level=<?= e(rawurlencode($level)) ?>&amp;subject=<?= e(rawurlencode($subject)) ?><?= $stage !== null ? '&amp;stage=' . e($stage) : '' ?>"><?= e(t('learner.diag_again')) ?></a></p>
    <?php else: ?>
      <p class="muted"><?= e($stage !== null ? t('learner.gap_lead', ['n' => count($items), 'stage' => sm_stage_label($stage)]) : t('learner.diag_lead', ['n' => count($items)])) ?></p>
      <form class="form" method="post" action="/handlers/studymate-diagnostic-submit"><?= csrf_field() ?>
        <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>">
        <?php if ($stage !== null): ?><input type="hidden" name="stage" value="<?= e($stage) ?>"><?php endif; ?>
        <?php foreach ($items as $k => $it): ?>
          <fieldset class="quiz-q"><legend><?= e(($k + 1) . '. ' . $it['q']['q']) ?> <small class="muted">(<?= e($it['topic']['title']) ?><?= $stage !== null && isset($it['topic']['stage']) ? ' · ' . e(sm_stage_label($it['topic']['stage'])) : '' ?>)</small></legend>
            <?php foreach ($it['q']['options'] as $oi => $opt): ?>
              <label class="check"><input type="radio" name="a[<?= e($k) ?>]" value="<?= e($oi) ?>" required><span><?= e($opt) ?></span></label>
            <?php endforeach; ?></fieldset>
        <?php endforeach; ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('learner.diag_submit')) ?></button></div>
      </form>
    <?php endif; ?>
  </section>
<?php });
