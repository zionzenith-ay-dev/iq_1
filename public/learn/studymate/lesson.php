<?php
/** IQSkool — StudyMate lesson (/learn/studymate/lesson?level=&subject=&topic=): opened from the subject diary (term and week shown, previous and next diary lessons); a lesson map, the big idea and numbered colour-coded parts, a try-first worked example, key points and (PL-086) lesson files when the lesson lists any. Roles: learner · Step 1.2 */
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
  <?php $media = lesson_media($l['media'] ?? []);   // PL-086: coloured, numbered parts, a lesson map, try-first worked example, optional lesson files
  $hasExample = !empty($l['example']['question']); ?>
  <article class="panel lesson-body lesson" id="lesson" data-lesson data-got="<?= e(t('learner.lesson_got_it')) ?>" data-got-done="<?= e(t('learner.lesson_got_it_done')) ?>">
    <?php view('partials/band-theme', ['target' => '#lesson']); ?>
    <p class="eyebrow"><a href="<?= e($back) ?>"><?= e($s['title']) ?></a><?php if ($pos): ?> · <a href="<?= e($diaryUrl) ?>"><?= e(t('learner.diary_crumb', ['term' => $pos['term'], 'week' => $pos['week']])) ?></a><?= $pos['stage'] ? ' · ' . e(sm_stage_label($pos['stage'])) : '' ?><?php else: ?> · <?= e(t('learner.topics')) ?> <?= e($r['index'] + 1) ?>/<?= e(count($s['topics'])) ?><?php endif; ?> · <?= e(t('learner.minutes', ['n' => $tp['minutes']])) ?></p>
    <h2 class="panel__title"><?= e($tp['title']) ?></h2>
    <nav class="lesson-map" aria-label="<?= e(t('learner.lesson_map')) ?>"><ol>
      <?php if (!empty($l['intro'])): ?><li><a href="#l-idea"><?= e(t('learner.lesson_big_idea')) ?></a></li><?php endif; ?>
      <?php foreach ($l['sections'] ?? [] as $i => $sec): ?><li><a href="#l-part-<?= e($i + 1) ?>"><?= e($sec['heading']) ?></a></li><?php endforeach; ?>
      <?php if ($hasExample): ?><li><a href="#l-example"><?= e(t('learner.worked_example')) ?></a></li><?php endif; ?>
      <?php if (!empty($l['key_points'])): ?><li><a href="#l-keys"><?= e(t('learner.key_points')) ?></a></li><?php endif; ?>
      <?php if ($media !== []): ?><li><a href="#lesson-files"><?= e(t('learner.lesson_files')) ?></a></li><?php endif; ?>
      <li><a href="#l-finish"><?= e(t('learner.lesson_finish_title')) ?></a></li></ol>
      <p class="lesson-map__progress" data-lesson-progress hidden><span data-lesson-count>0</span>/<span data-lesson-total>0</span> <?= e(t('learner.lesson_parts_done')) ?></p></nav>
    <?php if (!empty($l['intro'])): ?><section class="lesson-box lesson-box--idea" id="l-idea"><p class="lesson-box__label"><?= icon('sparkle') ?> <?= e(t('learner.lesson_big_idea')) ?></p><p class="lead"><?= e($l['intro']) ?></p></section><?php endif; ?>
    <?php foreach ($l['sections'] ?? [] as $i => $sec): ?>
      <section class="lesson-box lesson-box--c<?= e($i % 4) ?>" id="l-part-<?= e($i + 1) ?>" data-lesson-step>
        <h3 class="lesson-box__head"><span class="lesson-box__num" aria-hidden="true"><?= e($i + 1) ?></span><span><span class="visually-hidden"><?= e(t('learner.lesson_part', ['n' => $i + 1])) ?>: </span><?= e($sec['heading']) ?></span></h3>
        <?php foreach ($sec['body'] as $para): ?><p><?= e($para) ?></p><?php endforeach; ?>
      </section>
    <?php endforeach; ?>
    <?php if ($hasExample): // lessons written in the authoring studio may have no worked example ?>
    <section class="lesson-box lesson-box--example" id="l-example" data-lesson-step><h3 class="lesson-box__head"><?= icon('edit') ?> <?= e(t('learner.worked_example')) ?></h3><p><strong><?= e($l['example']['question']) ?></strong></p>
      <details class="lesson-reveal"><summary><?= e(t('learner.lesson_try_first')) ?></summary>
        <ol class="lesson-steps"><?php foreach ($l['example']['steps'] ?? [] as $st): ?><li><?= e($st) ?></li><?php endforeach; ?></ol>
        <?php if (isset($l['example']['answer'])): ?><p class="lesson-answer"><strong><?= e(t('learner.answer')) ?>:</strong> <?= e($l['example']['answer']) ?></p><?php endif; ?></details></section>
    <?php endif; ?>
    <?php if (!empty($l['key_points'])): ?>
    <section class="lesson-box lesson-box--keys" id="l-keys" data-lesson-step><h3 class="lesson-box__head"><?= icon('star') ?> <?= e(t('learner.key_points')) ?></h3>
      <ul class="feature-list"><?php foreach ($l['key_points'] as $kp): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($kp) ?></span></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <?php view('partials/lesson-media', ['media' => $media]); ?>
    <section class="lesson-box lesson-box--finish" id="l-finish"><h3 class="lesson-box__head"><?= icon('flag') ?> <?= e(t('learner.lesson_finish_title')) ?></h3><p><?= e(t('learner.lesson_finish_lead')) ?></p>
    <form class="form-actions" method="post" action="/handlers/studymate-lesson-complete"><?= csrf_field() ?>
      <input type="hidden" name="level" value="<?= e($level) ?>"><input type="hidden" name="subject" value="<?= e($subject) ?>"><input type="hidden" name="topic" value="<?= e($tp['code']) ?>">
      <button class="btn btn--primary" type="submit"><?= e(t('learner.lesson_done')) ?></button>
      <a class="btn btn--ghost" href="<?= e($diaryUrl) ?>"><?= e(t('learner.diary_back')) ?></a></form></section>
    <?php if ($pos && ($pos['prev'] || $pos['next'])): ?><nav class="diary-nav" aria-label="<?= e(t('learner.diary_title')) ?>">
      <?php foreach (['prev', 'next'] as $dir): $w = $pos[$dir]; if (!$w) { echo '<span></span>'; continue; } $ok = sm_topic_has_content($w['topic']) && sm_can_open($profile, $w['index'], $s) && sm_order_ok($s, $w['index'], $progress); ?>
        <?php if ($ok): ?><a class="diary-nav__<?= e($dir) ?>" href="<?= e(sm_url('lesson', $level, $subject, $w['topic']['code'])) ?>"><small><?= e(t('learner.diary_term', ['n' => $w['term']])) ?> · <?= e(t('learner.diary_week', ['n' => $w['week']])) ?></small><span><?= e(t('learner.diary_' . $dir, ['topic' => $w['topic']['title']])) ?></span></a>
        <?php else: ?><span class="diary-nav__<?= e($dir) ?> is-locked"><small><?= icon('lock') ?> <?= e(t('learner.diary_term', ['n' => $w['term']])) ?> · <?= e(t('learner.diary_week', ['n' => $w['week']])) ?></small><span><?= e(t('learner.diary_' . $dir, ['topic' => $w['topic']['title']])) ?></span></span><?php endif; ?>
      <?php endforeach; ?></nav><?php endif; ?>
  </article>
<?php });
