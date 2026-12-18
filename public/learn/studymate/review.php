<?php
/**
 * IQSkool — StudyMate spaced review (/learn/studymate/review): practice questions come back when they are due (Leitner
 * boxes 1–5: 1, 3, 7, 14 and 30 days); right answers move up a box, wrong ones go back to box 1. Roles: learner (Pro) · Step 1.2
 * Spec: docs/ARCHITECTURE.md §8.1 · includes/studymate_functions.php sm_review_due()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/review', function (array $user): void {
    $profile = current_learner_profile();
    $result = $_SESSION['sm_review'] ?? null;
    unset($_SESSION['sm_review']);
    $cards = $profile ? sm_review_due($profile) : [];
    $dueCount = $profile ? sm_review_due_count($profile['id']) : 0; ?>
  <section class="panel" id="review">
    <?php view('partials/band-theme', ['target' => '#review form']); ?>
    <h2 class="panel__title"><?= e(t('learner.review_title')) ?></h2>
    <p class="muted"><?= e(t('learner.review_lead')) ?></p>
    <?php if ($result): ?>
      <div class="alert alert--success" role="status"><strong><?= e(t('learner.review_result', ['correct' => $result['correct'], 'total' => $result['total']])) ?></strong></div>
      <?php foreach ($result['results'] as $r): $q = $r['card']['q']; ?>
        <div class="quiz-q <?= $r['correct'] ? 'is-correct' : 'is-wrong' ?>"><p><strong><?= e($q['q']) ?></strong> <small class="muted">(<?= e($r['card']['topic']['title']) ?>)</small></p>
          <p class="quiz-q__why"><strong><?= e(t($r['correct'] ? 'learner.correct' : 'learner.not_quite')) ?>.</strong> <?= e($q['options'][$q['answer']]) ?> — <?= e($q['explain']) ?></p></div>
      <?php endforeach; ?>
    <?php endif; ?>
    <?php if ($cards === []): ?>
      <p><?= e(t('learner.review_none')) ?></p><a class="btn btn--secondary" href="/learn/studymate/practice"><?= e(t('learner.open_practice')) ?></a>
    <?php else: ?>
      <p><strong><?= e(t('learner.review_due', ['n' => $dueCount])) ?></strong></p>
      <form class="form" method="post" action="/handlers/studymate-review-submit"><?= csrf_field() ?>
        <?php foreach ($cards as $k => $c): ?>
          <fieldset class="quiz-q"><legend><?= e(($k + 1) . '. ' . $c['q']['q']) ?> <small class="muted">(<?= e($c['subject']['title']) ?> · <?= e($c['topic']['title']) ?> · <?= e(t('learner.review_box', ['box' => $c['box']])) ?>)</small></legend>
            <?php foreach ($c['q']['options'] as $oi => $opt): ?>
              <label class="check"><input type="radio" name="a[<?= e($c['ref']) ?>]" value="<?= e($oi) ?>" required><span><?= e($opt) ?></span></label>
            <?php endforeach; ?>
            <details><summary><?= e(t('learner.hint')) ?></summary><p class="quiz-q__why"><?= e($c['q']['hint']) ?></p></details></fieldset>
        <?php endforeach; ?>
        <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('learner.review_submit')) ?></button></div>
      </form>
    <?php endif; ?>
  </section>
<?php });
