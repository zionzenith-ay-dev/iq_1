<?php
/** IQSkool — skill graph (/author/skills?subject=level/subject): skills and prerequisites per subject, no cycles. Roles: author · Step 1.1 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/author/skills', function (array $user): void {
    $subjects = cnt_subject_options();
    $pick = (string) ($_GET['subject'] ?? array_key_first($subjects));
    $split = cnt_split_subject($pick);
    $skills = $split ? cnt_skills($split[0], $split[1]) : [];
    $topics = $split ? cnt_topics($split[0], $split[1]) : [];
    [$errors, $old] = form_state('cnt-skill'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('graph') ?> <?= e(t('author.skills_title')) ?></h2>
    <p class="muted"><?= e(t('author.skills_lead')) ?></p>
    <form class="inline-form" method="get" action="/author/skills">
      <?php view('partials/field', ['name' => 'subject', 'label' => t('author.choose_subject'), 'type' => 'select', 'errors' => [], 'old' => ['subject' => $pick], 'options' => $subjects]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('author.show')) ?></button></form>
  </section>
  <section class="panel">
    <?php if ($skills === []): ?><p class="muted"><?= e(t('author.no_skills')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($skills as $s): ?>
      <li class="row-card"><span><code><?= e($s['code']) ?></code> <strong><?= e($s['title']) ?></strong><?= $s['topic_code'] ? ' <small class="muted">· ' . e($topics[$s['topic_code']] ?? $s['topic_code']) . '</small>' : '' ?>
        <br><small class="muted"><?= e(t('author.needs')) ?>: <?= e($s['prerequisites'] === [] ? '—' : implode(', ', $s['prerequisites'])) ?></small></span>
        <span class="row-card__actions"><?php foreach ($s['prerequisites'] as $p): ?>
          <form method="post" action="/handlers/content-save-draft"><?= csrf_field() ?><input type="hidden" name="kind" value="skill_unlink"><input type="hidden" name="subject" value="<?= e($pick) ?>">
            <input type="hidden" name="skill" value="<?= e($s['id']) ?>"><input type="hidden" name="code" value="<?= e($p) ?>">
            <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('author.unlink')) ?> <?= e($p) ?><span class="visually-hidden"> — <?= e($s['code']) ?></span></button></form><?php endforeach; ?></span></li>
    <?php endforeach; ?></ul>
  </section>
  <?php if (count($skills) >= 2): $opts = array_column($skills, 'code', 'id'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.add_prereq')) ?></h2>
    <form class="inline-form" method="post" action="/handlers/content-save-draft"><?= csrf_field() ?><input type="hidden" name="kind" value="skill_link"><input type="hidden" name="subject" value="<?= e($pick) ?>">
      <?php view('partials/field', ['name' => 'skill', 'label' => t('author.skill'), 'type' => 'select', 'errors' => [], 'old' => [], 'options' => $opts]); ?>
      <?php view('partials/field', ['name' => 'prerequisite', 'label' => t('author.needs'), 'type' => 'select', 'errors' => [], 'old' => [], 'options' => $opts]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('author.link')) ?></button></form>
  </section>
  <?php endif; ?>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('author.add_skill')) ?></h2>
    <form class="form" method="post" action="/handlers/content-save-draft"><?= csrf_field() ?><input type="hidden" name="kind" value="skill"><input type="hidden" name="subject" value="<?= e($pick) ?>">
      <?php view('partials/field', ['name' => 'code', 'label' => t('author.code'), 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'title', 'label' => t('author.title'), 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
      <?php view('partials/field', ['name' => 'topic', 'label' => t('author.topic'), 'type' => 'select', 'errors' => $errors, 'old' => $old, 'options' => ['' => '—'] + $topics]); ?>
      <?php view('partials/field', ['name' => 'description', 'label' => t('author.description'), 'errors' => $errors, 'old' => $old]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('author.add_skill')) ?></button></form>
  </section>
<?php });
