<?php
/**
 * IQSkool — StudyMate end-of-topic quiz (/learn/studymate/quiz?level=&subject=&topic=): 8–10 new questions on the whole
 * topic, no hints, marked with explanations; ≥ 80% passes. Best and last scores: sm_quiz_results. Roles: learner · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/quiz', function (array $user): void {
    $profile = current_learner_profile();
    $level = (string) ($_GET['level'] ?? '');
    $subject = (string) ($_GET['subject'] ?? '');
    $topic = (string) ($_GET['topic'] ?? '');
    $r = sm_resolve($profile, $level, $subject, $topic);
    $back = sm_url('subject', $level, $subject);
    if (!$r['ok'] || !sm_topic_has_quiz($r['topic'])) {
        echo '<section class="panel"><p class="alert alert--warning">' . e($r['ok'] ? t('learner.quiz_none') : $r['error']) . '</p><a class="btn btn--secondary" href="'
            . e(sm_subject($level, $subject) ? $back : '/learn/studymate') . '">' . e(t('learner.all_subjects')) . '</a></section>';
        return;
    }
    $s = $r['subject'];
    $tp = $r['topic'];
    $key = "$level/$subject/$topic";
    $result = $_SESSION['sm_quiz_result'][$key] ?? null;
    unset($_SESSION['sm_quiz_result'][$key]);
    $best = sm_quiz_results((string) $profile['id'], $level, $subject)[$topic] ?? null;
    $nextTopic = $s['topics'][$r['index'] + 1] ?? null; ?>
  <section class="panel" id="quiz">
    <?php view('partials/band-theme', ['target' => '#quiz form']); ?>
    <p class="eyebrow"><a href="<?= e($back) ?>"><?= e($s['title']) ?></a> · <a href="<?= e(sm_url('lesson', $level, $subject, $topic)) ?>"><?= e(t('learner.open_lesson')) ?></a>
      · <a href="<?= e(sm_url('practice', $level, $subject, $topic)) ?>"><?= e(t('learner.open_practice')) ?></a></p>
    <h2 class="panel__title"><?= e(t('learner.quiz_title', ['topic' => $tp['title']])) ?></h2>
    <?php if ($result): ?>
      <div class="alert alert--<?= $result['passed'] ? 'success' : 'warning' ?>" role="status"><strong><?= e(t('learner.result', ['correct' => $result['correct'], 'total' => $result['total'], 'pct' => $result['pct']])) ?></strong>
        <?= e($result['passed'] ? t('learner.sm_quiz_passed') : t('learner.quiz_keep')) ?></div>
    <?php else: ?><p class="muted"><?= e(t('learner.sm_quiz_lead', ['n' => count($tp['quiz'])])) ?></p>
      <?php if ($best): ?><p><span class="chip<?= $best['passed_at'] ? ' chip--win' : '' ?>"><?= e($best['passed_at'] ? t('learner.quiz_done') : t('learner.quiz_best', ['pct' => $best['best_pct']])) ?></span></p><?php endif; ?>
    <?php endif; ?>
    <form class="form" method="post" action="/handlers/studymate-quiz-submit"><?= csrf_field() ?>
      <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>"><input type="hidden" name="topic" value="<?= e($topic) ?>">
      <?php foreach ($tp['quiz'] as $qi => $q): $res = $result['results'][$qi] ?? null; ?>
        <fieldset class="quiz-q<?= $res ? ($res['correct'] ? ' is-correct' : ' is-wrong') : '' ?>">
          <legend><?= e(($qi + 1) . '. ' . $q['q']) ?></legend>
          <?php foreach ($q['options'] as $oi => $opt): ?>
            <label class="check"><input type="radio" name="a[<?= e($qi) ?>]" value="<?= e($oi) ?>" required<?= $res && $res['given'] === $oi ? ' checked' : '' ?>><span><?= e($opt) ?></span></label>
          <?php endforeach; ?>
          <?php if ($res): ?><p class="quiz-q__why"><strong><?= e(t($res['correct'] ? 'learner.correct' : 'learner.not_quite')) ?>.</strong> <?= e(t('learner.explanation')) ?>: <?= e($q['explain']) ?></p><?php endif; ?>
        </fieldset>
      <?php endforeach; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t($result ? 'learner.try_again' : 'learner.quiz_check')) ?></button>
        <?php if ($result && $result['passed'] && $nextTopic && sm_topic_has_content($nextTopic) && sm_can_open($profile, $r['index'] + 1, $s) && sm_order_ok($s, $r['index'] + 1, sm_progress((string) $profile['id'], $level, $subject))): ?>
          <a class="btn btn--secondary" href="<?= e(sm_url('lesson', $level, $subject, $nextTopic['code'])) ?>"><?= e(t('learner.next_topic')) ?>: <?= e($nextTopic['title']) ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="<?= e($back) ?>"><?= e(t('learner.back_subject', ['subject' => $s['title']])) ?></a></div>
    </form>
  </section>
<?php });
