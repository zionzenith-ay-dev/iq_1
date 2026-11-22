<?php
/** IQSkool — StudyMate lesson (/learn/studymate/lesson?level=&subject=&topic=): explanation, worked example, key points. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/lesson', function (array $user): void {
    $profile = current_learner_profile();
    $level = (string) ($_GET['level'] ?? '');
    $subject = (string) ($_GET['subject'] ?? '');
    $r = sm_resolve($profile, $level, $subject, (string) ($_GET['topic'] ?? ''));
    $back = sm_url('subject', $level, $subject);
    if (!$r['ok']) {
        echo '<section class="panel"><p class="alert alert--warning">' . e($r['error']) . '</p><a class="btn btn--secondary" href="' . e(sm_subject($level, $subject) ? $back : '/learn/studymate') . '">' . e(t('learner.all_subjects')) . '</a></section>';
        return;
    }
    $s = $r['subject'];
    $tp = $r['topic'];
    $l = $tp['lesson']; ?>
  <article class="panel lesson-body" id="lesson">
    <?php view('partials/band-theme', ['target' => '#lesson']); ?>
    <p class="eyebrow"><a href="<?= e($back) ?>"><?= e($s['title']) ?></a> · <?= e(t('learner.topics')) ?> <?= e($r['index'] + 1) ?>/<?= e(count($s['topics'])) ?> · <?= e(t('learner.minutes', ['n' => $tp['minutes']])) ?></p>
    <h2 class="panel__title"><?= e($tp['title']) ?></h2>
    <p class="lead"><?= e($l['intro'] ?? '') ?></p>
    <?php foreach ($l['sections'] ?? [] as $sec): ?><h3><?= e($sec['heading']) ?></h3><?php foreach ($sec['body'] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?><?php endforeach; ?>
    <?php if (!empty($l['example']['question'])): // lessons written in the authoring studio may have no worked example ?>
    <div class="callout"><h3><?= icon('edit') ?> <?= e(t('learner.worked_example')) ?></h3><p><strong><?= e($l['example']['question']) ?></strong></p>
      <ol class="lesson-steps"><?php foreach ($l['example']['steps'] ?? [] as $st): ?><li><?= e($st) ?></li><?php endforeach; ?></ol>
      <?php if (isset($l['example']['answer'])): ?><p><strong><?= e(t('learner.answer')) ?>:</strong> <?= e($l['example']['answer']) ?></p><?php endif; ?></div>
    <?php endif; ?>
    <?php if (!empty($l['key_points'])): ?>
    <div class="callout callout--soft"><h3><?= icon('star') ?> <?= e(t('learner.key_points')) ?></h3>
      <ul class="feature-list"><?php foreach ($l['key_points'] as $kp): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($kp) ?></span></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form class="form-actions" method="post" action="/handlers/studymate-lesson-complete"><?= csrf_field() ?>
      <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>"><input type="hidden" name="topic" value="<?= e($tp['code']) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t('learner.lesson_done')) ?></button>
      <a class="btn btn--ghost" href="<?= e($back) ?>"><?= e(t('learner.back_subject', ['subject' => $s['title']])) ?></a></form>
  </article>
<?php });
