<?php
/**
 * IQSkool — study helper (/learn/studymate/helper?level=&subject=&topic=&q=): Socratic hints for practice questions
 * (8+), and questions about a topic for 12–17 when a guardian has switched it on; never answers. Roles: learner · Step 2.3
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/studymate/helper', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $m = ai_helper_mode($profile);
    $level = sm_level_for_band((string) $profile['band']); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('sparkle') ?> <?= e(t('ai.title')) ?></h2>
    <p class="muted"><?= e(t('ai.lead')) ?></p>
    <?php if ($m['mode'] !== 'off'): ?><p class="field__hint"><?= e(t(ai_gateway_on() ? 'ai.mode_gateway' : 'ai.mode_guided')) ?></p><?php endif; ?>
  </section>
  <?php if ($m['mode'] === 'off'): ?><section class="panel"><p><?= e(t('ai.off_little')) ?></p></section><?php return; endif;
    [$pickSubject, $pickTopic] = array_pad(explode('|', (string) ($_GET['pick'] ?? ''), 2), 2, '');
    $subject = (string) ($_GET['subject'] ?? $pickSubject);
    $topicCode = (string) ($_GET['topic'] ?? $pickTopic);
    $topic = $subject !== '' ? ai_topic($level, $subject, $topicCode) : null;
    if ($topic === null):
        $options = [];
        foreach (sm_subjects($level) as $s) {
            $full = sm_subject($level, $s['code']);
            foreach ((array) ($full['topics'] ?? []) as $t) {
                if (sm_topic_has_content($t)) {
                    $options[$s['code'] . '|' . $t['code']] = $s['name'] . ' — ' . $t['title'];
                }
            }
        } ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('ai.choose_topic')) ?></h2>
    <?php if ($options === []): ?><p class="muted"><?= e(t('ai.no_topics')) ?></p><?php else: ?>
    <form class="inline-form" method="get" action="/learn/studymate/helper">
      <div class="field"><label for="ai-topic"><?= e(t('ai.topic')) ?></label>
        <select id="ai-topic" name="pick"><?php foreach ($options as $v => $l): ?><option value="<?= e($v) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn--primary" type="submit"><?= e(t('ai.open')) ?></button></form><?php endif; ?>
  </section>
    <?php return; endif;
    $conv = ai_conversation($profile, $level, $subject, $topicCode);
    $q = isset($_GET['q']) ? (int) $_GET['q'] : null;
    $step = max(1, min(3, (int) ($_GET['step'] ?? 1))); ?>
  <section class="panel">
    <p class="eyebrow"><a href="/learn/studymate/helper"><?= e(t('ai.back')) ?></a></p>
    <h2 class="panel__title"><?= e($topic['subject_title'] . ' — ' . $topic['title']) ?></h2>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('ai.hints_title')) ?></h2>
    <form class="inline-form" method="get" action="/learn/studymate/helper"><input type="hidden" name="subject" value="<?= e($subject) ?>"><input type="hidden" name="topic" value="<?= e($topicCode) ?>">
      <div class="field"><label for="ai-q"><?= e(t('ai.pick_question')) ?></label>
        <select id="ai-q" name="q"><?php foreach ($topic['practice'] as $i => $pq): ?><option value="<?= $i ?>"<?= $q === $i ? ' selected' : '' ?>><?= e(mb_strimwidth((string) $pq['q'], 0, 90, '…')) ?></option><?php endforeach; ?></select></div>
      <button class="btn btn--secondary" type="submit"><?= e(t('ai.get_hint')) ?></button></form>
    <?php if ($q !== null && isset($topic['practice'][$q])): ?>
      <div class="ticket-msg"><p class="eyebrow"><?= e(t('ai.hint_n', ['n' => $step])) ?></p><p><strong><?= e((string) $topic['practice'][$q]['q']) ?></strong></p><p><?= e((string) ai_hint($topic, $q, $step)) ?></p></div>
      <?php if ($step < 3): ?><p class="form-actions"><a class="btn btn--secondary btn--sm" href="/learn/studymate/helper?<?= e(http_build_query(['subject' => $subject, 'topic' => $topicCode, 'q' => $q, 'step' => $step + 1])) ?>"><?= e(t('ai.next_hint')) ?></a></p><?php endif; ?>
    <?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('ai.ask_title')) ?></h2>
    <?php if ($m['mode'] !== 'chat'): ?><p class="muted"><?= e(t('ai.needs_guardian')) ?></p><?php else: ?>
      <div class="stack"><?php foreach (ai_messages((string) $conv['id']) as $msg): ?>
        <div class="ticket-msg<?= $msg['role'] === 'learner' ? '' : ' ticket-msg--internal' ?>"><p class="eyebrow"><?= e(t($msg['role'] === 'learner' ? 'ai.you' : 'ai.helper')) ?></p><p><?= e($msg['body']) ?></p></div>
      <?php endforeach; ?></div>
      <form class="form" method="post" action="/handlers/ai-helper"><?= csrf_field() ?><input type="hidden" name="subject" value="<?= e($subject) ?>"><input type="hidden" name="topic" value="<?= e($topicCode) ?>">
        <div class="field"><label for="ai-text"><?= e(t('ai.your_question')) ?></label><textarea id="ai-text" name="text" maxlength="<?= AI_MAX_INPUT ?>" rows="3" aria-describedby="ai-privacy"></textarea>
          <p class="field__hint" id="ai-privacy"><?= e(t('ai.privacy')) ?></p></div>
        <button class="btn btn--primary" type="submit"><?= e(t('ai.ask')) ?></button></form>
    <?php endif; ?>
  </section>
<?php });
