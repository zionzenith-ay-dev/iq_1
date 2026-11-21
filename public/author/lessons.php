<?php
/** IQSkool — lessons (/author/lessons, ?new=1, ?id=…): write a StudyMate topic lesson, review, publish into the topic. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/lessons', function (array $user): void {
    $l = isset($_GET['id']) ? cnt_lesson((string) $_GET['id']) : null;
    if ($l !== null || isset($_GET['new'])):
        [$errors, $old] = form_state('cnt-lesson');
        $val = $old + ($l ? ['title' => $l['title'], 'text' => cnt_lesson_text($l['body']), 'low_data' => $l['body']['low_data'] ?? ''] : []);
        $subjects = cnt_subject_options();
        $pick = (string) ($old['subject'] ?? $_GET['subject'] ?? array_key_first($subjects));
        $split = cnt_split_subject($pick); ?>
  <section class="panel">
    <p><a href="/author/lessons">← <?= e(t('author.back')) ?></a></p>
    <h2 class="panel__title"><?= e($l ? $l['title'] : t('author.new_lesson')) ?></h2>
    <?php if ($l): ?><p class="muted"><?= e($l['level_code'] . ' · ' . $l['subject_code'] . ' · ' . $l['topic_code']) ?> · <?= e(t('author.version', ['n' => $l['current_version']])) ?> ·
      <?= e($l['published_version'] ? t('author.live_version', ['n' => $l['published_version']]) : t('author.not_live')) ?></p><?php endif; ?>
    <?php if (!$l): ?><form class="inline-form" method="get" action="/author/lessons"><input type="hidden" name="new" value="1">
      <?php view('partials/field', ['name' => 'subject', 'label' => t('author.subject'), 'type' => 'select', 'errors' => [], 'old' => ['subject' => $pick], 'options' => $subjects]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('author.show')) ?></button></form><?php endif; ?>
    <form class="form" method="post" action="/handlers/content-save-draft"><?= csrf_field() ?><input type="hidden" name="kind" value="lesson">
      <?php if ($l): ?><input type="hidden" name="id" value="<?= e($l['id']) ?>"><?php else: ?><input type="hidden" name="subject" value="<?= e($pick) ?>">
        <?php view('partials/field', ['name' => 'topic', 'label' => t('author.topic'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'options' => $split ? cnt_topics($split[0], $split[1]) : []]); ?><?php endif; ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('author.title'), 'required' => true, 'errors' => $errors, 'old' => $val]); ?>
      <?php view('partials/field', ['name' => 'text', 'label' => t('author.lesson_text'), 'type' => 'textarea', 'errors' => $errors, 'old' => $val, 'hint' => t('author.lesson_text_hint')]); ?>
      <?php view('partials/field', ['name' => 'low_data', 'label' => t('author.low_data'), 'type' => 'textarea', 'errors' => $errors, 'old' => $val]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('author.save')) ?></button>
    </form>
  </section>
  <?php if ($l): ?>
  <section class="panel lesson">
    <h2 class="panel__title"><?= e(t('author.preview')) ?></h2>
    <p class="lead"><?= e((string) ($l['body']['intro'] ?? '')) ?></p>
    <?php foreach ((array) ($l['body']['sections'] ?? []) as $sec): ?><h3><?= e($sec['heading']) ?></h3><?php foreach ((array) $sec['body'] as $p): ?><p><?= e($p) ?></p><?php endforeach; endforeach; ?>
  </section>
  <?php view('partials/content-review', ['kind' => 'lesson', 'row' => $l, 'user' => $user]); endif; ?>
    <?php return; endif;
    $status = (string) ($_GET['status'] ?? '');
    $rows = cnt_lessons(['status' => $status]); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('book') ?> <?= e(t('author.lessons_title')) ?></h2>
    <p class="muted"><?= e(t('author.lessons_lead')) ?></p>
    <form class="inline-form" method="get" action="/author/lessons">
      <?php view('partials/field', ['name' => 'status', 'label' => t('author.status'), 'type' => 'select', 'errors' => [], 'old' => ['status' => $status], 'options' => ['' => t('author.any')] + (array) trans_raw('author.statuses')]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('author.filter')) ?></button></form>
    <p class="form-actions"><a class="btn btn--primary btn--sm" href="/author/lessons?new=1"><?= e(t('author.new_lesson')) ?></a></p>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('author.no_lessons')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $r): ?>
      <li class="row-card"><span><span class="chip"><?= e(t('author.statuses.' . $r['status'])) ?></span> <strong><?= e($r['title']) ?></strong>
        <br><small class="muted"><?= e($r['level_code'] . ' · ' . $r['subject_code'] . ' · ' . $r['topic_code']) ?> · <?= e((string) $r['author_name']) ?> · <?= e(format_date($r['updated_at'])) ?></small></span>
        <a href="/author/lessons?id=<?= e($r['id']) ?>"><?= e(t('author.open')) ?><span class="visually-hidden"> — <?= e($r['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
<?php });
