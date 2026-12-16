<?php
/** IQSkool — StudyMate lesson (/learn/studymate/lesson?level=&subject=&topic=): opened from the subject diary (term and week shown, previous and next diary lessons); explanation, worked example, key points. Roles: learner · Step 1.2 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/lesson', function (array $user): void {
    $profile = current_learner_profile();
    $level = (string) ($_GET['level'] ?? '');
    $subject = (string) ($_GET['subject'] ?? '');
    $r = sm_resolve($profile, $level, $subject, (string) ($_GET['topic'] ?? ''));
    $back = sm_url('subject', $level, $subject);
    if (!$r['ok']) {
        $go = isset($r['blocker']) ? '<a class="btn btn--primary" href="' . e(sm_url('lesson', $level, $subject, $r['blocker']['topic']['code'])) . '">' . e(t('learner.diary_order_go')) . '</a> ' : '';
        echo '<section class="panel"><p class="alert alert--warning">' . e($r['error']) . '</p>' . $go . '<a class="btn btn--secondary" href="' . e(sm_subject($level, $subject) ? $back . '#diary' : '/learn/studymate') . '">' . e(t(isset($r['blocker']) ? 'learner.diary_back' : 'learner.all_subjects')) . '</a></section>';
        return;
    }
    $s = $r['subject'];
    $tp = $r['topic'];
    $l = $tp['lesson'];
    $pos = sm_diary_position($s, $r['index']);
    $progress = sm_progress((string) $profile['id'], $level, $subject);
    $diaryUrl = $back . ($pos && $pos['stage'] ? '&stage=' . $pos['stage'] : '') . '#diary'; ?>
  <article class="panel lesson-body" id="lesson">
    <?php view('partials/band-theme', ['target' => '#lesson']); ?>
    <p class="eyebrow"><a href="<?= e($back) ?>"><?= e($s['title']) ?></a><?php if ($pos): ?> · <a href="<?= e($diaryUrl) ?>"><?= e(t('learner.diary_crumb', ['term' => $pos['term'], 'week' => $pos['week']])) ?></a><?= $pos['stage'] ? ' · ' . e(sm_stage_label($pos['stage'])) : '' ?><?php else: ?> · <?= e(t('learner.topics')) ?> <?= e($r['index'] + 1) ?>/<?= e(count($s['topics'])) ?><?php endif; ?> · <?= e(t('learner.minutes', ['n' => $tp['minutes']])) ?></p>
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
      <a class="btn btn--ghost" href="<?= e($diaryUrl) ?>"><?= e(t('learner.diary_back')) ?></a></form>
    <?php if ($pos && ($pos['prev'] || $pos['next'])): ?><nav class="diary-nav" aria-label="<?= e(t('learner.diary_title')) ?>">
      <?php foreach (['prev', 'next'] as $dir): $w = $pos[$dir]; if (!$w) { echo '<span></span>'; continue; } $ok = sm_topic_has_content($w['topic']) && sm_can_open($profile, $w['index'], $s) && sm_order_ok($s, $w['index'], $progress); ?>
        <?php if ($ok): ?><a class="diary-nav__<?= e($dir) ?>" href="<?= e(sm_url('lesson', $level, $subject, $w['topic']['code'])) ?>"><small><?= e(t('learner.diary_term', ['n' => $w['term']])) ?> · <?= e(t('learner.diary_week', ['n' => $w['week']])) ?></small><span><?= e(t('learner.diary_' . $dir, ['topic' => $w['topic']['title']])) ?></span></a>
        <?php else: ?><span class="diary-nav__<?= e($dir) ?> is-locked"><small><?= icon('lock') ?> <?= e(t('learner.diary_term', ['n' => $w['term']])) ?> · <?= e(t('learner.diary_week', ['n' => $w['week']])) ?></small><span><?= e(t('learner.diary_' . $dir, ['topic' => $w['topic']['title']])) ?></span></span><?php endif; ?>
      <?php endforeach; ?></nav><?php endif; ?>
  </article>
<?php });
