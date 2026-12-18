<?php
/**
 * IQSkool — StudyMate practice (/learn/studymate/practice?level=&subject=&topic=&round=): a topic's questions with hints,
 * answered in rounds of 5 and marked with explanations; ≥ 80% in a round masters the topic. Without a topic: topics to
 * practise next, and the Final Round picker (PL-080: the end-of-term test, 2 attempts). Roles: learner · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/practice', function (array $user): void {
    $profile = current_learner_profile();
    $level = (string) ($_GET['level'] ?? '');
    $subject = (string) ($_GET['subject'] ?? '');
    $topic = (string) ($_GET['topic'] ?? '');
    if ($topic === '') {
        $rows = $profile ? sm_practice_queue($profile['id']) : [];
        if ($profile !== null) {
            view('partials/sm-final-grid', ['profile' => $profile, 'level' => sm_learner_level($profile)]);
        } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.practice_pick')) ?></h2><p class="muted"><?= e(t('learner.practice_pick_lead')) ?></p>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('learner.practice_none')) ?></p><a class="btn btn--primary" href="/learn/studymate"><?= e(t('learner.all_subjects')) ?></a><?php else: ?>
    <ul class="list-plain"><?php foreach ($rows as $row): $s = sm_subject($row['level_code'], $row['subject_code']); [, $tp] = $s ? sm_topic($s, $row['topic_code']) : [null, null]; if (!$tp) { continue; } ?>
      <li class="row-card"><span><strong><?= e($tp['title']) ?></strong><br><small class="muted"><?= e($s['title']) ?> · <?= e($row['mastered_at'] ? t('learner.topic_mastered') : ($row['best_pct'] !== null ? t('learner.topic_best', ['pct' => $row['best_pct']]) : t('learner.topic_read'))) ?></small></span>
        <a class="btn btn--<?= $row['mastered_at'] ? 'secondary' : 'primary' ?> btn--sm" href="<?= e(sm_url('practice', $row['level_code'], $row['subject_code'], $row['topic_code'])) ?>"><?= e(t('learner.open_practice')) ?></a></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php
        return;
    }
    $r = sm_resolve($profile, $level, $subject, $topic);
    $back = sm_url('subject', $level, $subject);
    if (!$r['ok']) {
        echo '<section class="panel"><p class="alert alert--warning">' . e($r['error']) . '</p><a class="btn btn--secondary" href="' . e(sm_subject($level, $subject) ? $back : '/learn/studymate') . '">' . e(t('learner.all_subjects')) . '</a></section>';
        return;
    }
    $s = $r['subject'];
    $tp = $r['topic'];
    $key = "$level/$subject/$topic";
    $result = $_SESSION['sm_result'][$key] ?? null;
    unset($_SESSION['sm_result'][$key]);
    $nextTopic = $s['topics'][$r['index'] + 1] ?? null;
    $rounds = sm_practice_rounds($tp);
    $round = max(1, min($rounds, (int) ($result['round'] ?? ($_GET['round'] ?? 1))));
    $items = sm_round_items($tp, $round);
    $roundUrl = fn (int $n): string => sm_url('practice', $level, $subject, $topic) . '&round=' . $n . '#practice'; ?>
  <section class="panel" id="practice">
    <?php view('partials/band-theme', ['target' => '#practice form']); ?>
    <p class="eyebrow"><a href="<?= e($back) ?>"><?= e($s['title']) ?></a> · <a href="<?= e(sm_url('lesson', $level, $subject, $topic)) ?>"><?= e(t('learner.open_lesson')) ?></a></p>
    <h2 class="panel__title"><?= e(t('learner.practice_title', ['topic' => $tp['title']])) ?></h2>
    <?php if ($result): ?>
      <div class="alert alert--<?= $result['mastered'] ? 'success' : 'warning' ?>" role="status"><strong><?= e(t('learner.result', ['correct' => $result['correct'], 'total' => $result['total'], 'pct' => $result['pct']])) ?></strong>
        <?= e($result['mastered'] ? t('learner.result_mastered') : t('learner.result_keep')) ?></div>
    <?php else: ?><p class="muted"><?= e(t($rounds > 1 ? 'learner.round_lead' : 'learner.practice_lead', ['n' => count($items)])) ?></p><?php endif; ?>
    <?php if ($rounds > 1): ?><nav class="chips" aria-label="<?= e(t('learner.rounds_label')) ?>"><?php for ($n = 1; $n <= $rounds; $n++): ?>
      <a class="chip<?= $n === $round ? ' chip--win' : '' ?>" href="<?= e($roundUrl($n)) ?>"<?= $n === $round ? ' aria-current="page"' : '' ?>><?= e(t('learner.round_n', ['n' => $n, 'total' => $rounds])) ?></a><?php endfor; ?></nav><?php endif; ?>
    <form class="form" method="post" action="/handlers/studymate-practice-submit"><?= csrf_field() ?>
      <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>"><input type="hidden" name="topic" value="<?= e($topic) ?>"><input type="hidden" name="round" value="<?= e($round) ?>">
      <?php foreach ($items as $qi => $q): $res = $result['results'][$qi] ?? null; ?>
        <fieldset class="quiz-q<?= $res ? ($res['correct'] ? ' is-correct' : ' is-wrong') : '' ?>">
          <legend><?= e(($qi + 1) . '. ' . $q['q']) ?></legend>
          <?php foreach ($q['options'] as $oi => $opt): ?>
            <label class="check"><input type="radio" name="a[<?= e($qi) ?>]" value="<?= e($oi) ?>" required<?= $res && $res['given'] === $oi ? ' checked' : '' ?>><span><?= e($opt) ?></span></label>
          <?php endforeach; ?>
          <?php if ($res): ?><p class="quiz-q__why"><strong><?= e(t($res['correct'] ? 'learner.correct' : 'learner.not_quite')) ?>.</strong> <?= e(t('learner.explanation')) ?>: <?= e($q['explain']) ?></p>
          <?php else: ?><details><summary><?= e(t('learner.hint')) ?></summary><p class="quiz-q__why"><?= e($q['hint']) ?></p></details><?php endif; ?>
        </fieldset>
      <?php endforeach; ?>
      <?php if ($result && sm_topic_has_quiz($tp)): ?><p class="callout"><?= e(t('learner.quiz_after_practice')) ?> <a href="<?= e(sm_url('quiz', $level, $subject, $topic)) ?>"><?= e(t('learner.open_quiz')) ?></a></p><?php endif; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t($result ? 'learner.try_again' : 'learner.check')) ?></button>
        <?php if ($result && $round < $rounds): ?><a class="btn btn--secondary" href="<?= e($roundUrl($round + 1)) ?>"><?= e(t('learner.round_next')) ?></a><?php endif; ?>
        <?php if ($result && $result['mastered'] && $nextTopic && sm_topic_has_content($nextTopic) && sm_can_open($profile, $r['index'] + 1, $s) && sm_order_ok($s, $r['index'] + 1, sm_progress((string) $profile['id'], $level, $subject))): ?>
          <a class="btn btn--secondary" href="<?= e(sm_url('lesson', $level, $subject, $nextTopic['code'])) ?>"><?= e(t('learner.next_topic')) ?>: <?= e($nextTopic['title']) ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="<?= e($back) ?>"><?= e(t('learner.back_subject', ['subject' => $s['title']])) ?></a></div>
    </form>
  </section>
<?php });
