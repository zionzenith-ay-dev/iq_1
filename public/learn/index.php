<?php
/**
 * IQSkool — learner home (/learn): plan, streak and this week's minutes, continue where you left off, StudyMate
 * subjects with mastery, TechKids courses and upcoming live tutoring sessions. Roles: learner · Step 1.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $plan = learner_plan($profile['id']);
    $level = sm_level_for_band($profile['band']);
    $levelRow = curriculum_level($level);
    $week = report_study($profile, 7)['totals'];
    $mastered = sm_mastered_count($profile['id']);
    $continue = sm_continue($profile);
    $summary = sm_progress_summary($profile['id']);
    $subjects = array_values(array_filter(sm_subjects($level), fn ($s) => $s['status'] === 'full' || isset($summary["$level/{$s['code']}"])));
    $enrolled = techkids_enrollments_for($profile['id']);
    $age = learner_age($profile);
    $courses = array_slice(array_filter(techkids_courses(null, $age), fn ($c) => !isset($enrolled[$c['slug']])), 0, 3);
    $sessions = tutoring_for_learner($profile['id']);
    // Live lessons in one list: tutoring sessions and eTutor class lessons (no second "upcoming" panel).
    $etLessons = array_filter(etutor_lessons_for_learner($profile['id'], etutor_period()), fn ($l) => in_array($l['status'], ['scheduled', 'live'], true));
    class_default_sync($profile['id']);
    $myClass = class_default_for($profile['id']);
    $showLinks = $age >= 13;
    if ($continue === null) {
        foreach ($subjects as $s) {
            $content = sm_subject($level, $s['code']);
            $next = $content ? sm_next_step($content, sm_progress($profile['id'], $level, $s['code']), $profile) : null;
            if ($next !== null) {
                $continue = ['subject' => $content, 'next' => $next, 'fresh' => true];
                break;
            }
        }
    } ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><?= e(t('learner.level', ['level' => $levelRow['name'] ?? $level])) ?> · <?= e(t('bands.names.' . $profile['band'])) ?></p>
      <h2 class="panel__title"><?= e(t('learner.hello', ['name' => strtok((string) $profile['display_name'], ' ')])) ?></h2>
      <p class="muted"><?= e(t('learner.home_lead')) ?></p>
      <?php if ($myClass): ?><p><small><?= icon('users') ?> <?= e(t('learner.academy_class', ['class' => $myClass['name']])) ?><?= $myClass['tutor_name'] ? ' · ' . e(t('learner.academy_tutor', ['name' => $myClass['tutor_name']])) : '' ?></small></p><?php endif; ?></div>
    <span class="chip chip--plan chip--<?= e($plan['tier']) ?>"><?= e(t('learner.plan', ['plan' => $plan['name']])) ?><?= $plan['expires_at'] ? ' · ' . e(t('learner.plan_until', ['date' => format_date($plan['expires_at'])])) : '' ?></span>
  </section>
  <section class="stats">
    <div class="stat"><p class="stat__label"><?= e(t('learner.stat_streak')) ?></p><p class="stat__value"><?= e(t('learner.days', ['n' => $week['streak']])) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('learner.stat_minutes')) ?></p><p class="stat__value"><?= e($week['minutes']) ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('learner.stat_accuracy')) ?></p><p class="stat__value"><?= e($week['accuracy'] === null ? t('learner.stat_none') : $week['accuracy'] . '%') ?></p></div>
    <div class="stat"><p class="stat__label"><?= e(t('learner.stat_mastered')) ?></p><p class="stat__value"><?= e($mastered) ?></p></div>
    <?php if ($profile): gm_sync_xp($profile); $lvl = gm_level(gm_total_xp($profile['id'])); ?><div class="stat"><p class="stat__label"><a href="/learn/rewards"><?= e(t('learner.stat_level')) ?></a></p><p class="stat__value"><?= e($lvl['level']) ?> <small class="muted"><?= e(t('learner.rewards_xp', ['xp' => number_format($lvl['xp'])])) ?></small></p></div><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t($continue && empty($continue['fresh']) ? 'learner.continue_title' : 'learner.start_title')) ?></h2>
    <?php if ($continue): $n = $continue['next']; $s = $continue['subject']; ?>
      <a class="nav-tile" href="<?= e(sm_url($n['action'], $s['level'], $s['subject'], $n['topic']['code'])) ?>">
        <span class="nav-tile__icon"><?= icon($n['action'] === 'lesson' ? 'book' : 'target') ?></span>
        <span><strong><?= e($s['title']) ?></strong><small class="muted"><?= e(t($n['action'] === 'lesson' ? 'learner.continue_lesson' : 'learner.continue_practice', ['topic' => $n['topic']['title']])) ?></small></span></a>
    <?php else: ?><p class="muted"><?= e(t('learner.all_done')) ?></p><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('learner.my_subjects')) ?></h2>
    <div class="grid grid--3">
      <?php foreach ($subjects as $s): $content = sm_subject($level, $s['code']); $pct = $content ? sm_subject_pct($content, sm_progress($profile['id'], $level, $s['code'])) : 0; ?>
        <a class="subject-card" href="<?= e(sm_url('subject', $level, $s['code'])) ?>"><h3><?= e($s['name']) ?></h3>
          <?= svg_progress($pct, t('learner.progress_label', ['pct' => $pct])) ?><small class="muted"><?= e(t('learner.progress_label', ['pct' => $pct])) ?> · <?= e(t('learner.topics_n', ['n' => $s['topics']])) ?></small></a>
      <?php endforeach; ?>
    </div>
    <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/learn/studymate"><?= e(t('learner.all_subjects')) ?></a></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e($enrolled ? t('learner.my_courses') : t('learner.for_you')) ?></h2>
    <div class="grid grid--3">
      <?php foreach ($enrolled as $slug => $en): $c = techkids_course($slug); if (!$c) { continue; } ?>
        <a class="subject-card" href="/learn/techkids/course?slug=<?= e($slug) ?>"><h3><?= e($c['title']) ?></h3>
          <?= svg_progress((float) $en['progress_pct'], t('learner.progress', ['pct' => (int) $en['progress_pct']])) ?><small class="muted"><?= e(t('learner.progress', ['pct' => (int) $en['progress_pct']])) ?></small></a>
      <?php endforeach; ?>
      <?php if (!$enrolled): foreach ($courses as $c): ?>
        <a class="subject-card" href="/learn/techkids/course?slug=<?= e($c['slug']) ?>"><h3><?= e($c['title']) ?></h3><p class="muted"><?= e($c['summary']) ?></p>
          <span class="chips"><span class="chip chip--<?= e($c['tier']) ?>"><?= e(ucfirst($c['tier'])) ?></span><?php if (techkids_content($c['slug'])): ?><span class="chip chip--win"><?= e(t('learner.tk_full')) ?></span><?php endif; ?></span></a>
      <?php endforeach; endif; ?>
    </div>
    <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/learn/techkids"><?= e(t('learner.all_courses')) ?></a></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('learner.upcoming')) ?></h2>
    <?php if ($sessions === [] && $etLessons === []): ?><p class="muted"><?= e(t('learner.no_upcoming')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($sessions as $s): ?>
      <li class="row-card"><span><strong><?= e(tutoring_local($s['starts_at'])) ?></strong> · <?= e($s['topic']) ?><br><small class="muted"><?= e(t('learner.with_tutor', ['name' => $s['tutor_name']])) ?> · <?= e(t('tutoring.minutes_n', ['n' => $s['minutes']])) ?></small></span>
        <?php if ($s['meeting_link'] && $showLinks): ?><a class="btn btn--primary btn--sm" href="<?= e($s['meeting_link']) ?>" rel="noopener" target="_blank"><?= e(t('learner.join')) ?></a>
        <?php elseif ($s['meeting_link']): ?><small class="muted"><?= e(t('learner.join_parent')) ?></small><?php endif; ?></li>
    <?php endforeach; foreach ($etLessons as $l): ?>
      <li class="row-card"><span><strong><?= e(tutoring_local($l['starts_at'])) ?></strong> · <?= e($l['class_title']) ?> — <?= e($l['topic']) ?><br><small class="muted"><?= e(t('learner.with_tutor', ['name' => $l['educator_name']])) ?> · <?= e(t('tutoring.minutes_n', ['n' => $l['minutes']])) ?></small></span>
        <?php if (etutor_can_join($profile['id'], $l) && $showLinks): ?><form class="form form--inline" method="post" action="/handlers/etutor-lesson-join"><?= csrf_field() ?><input type="hidden" name="lesson" value="<?= e($l['id']) ?>"><input type="hidden" name="learner" value="<?= e($profile['id']) ?>"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('learner.join')) ?><span class="visually-hidden"> — <?= e($l['topic']) ?></span></button></form>
        <?php elseif ($l['status'] === 'live'): ?><small class="muted"><?= e(t('learner.join_parent')) ?></small><?php endif; ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
  </section>
  <?php view('partials/report-concern', ['return' => '/learn', 'child' => !empty($user['is_child'])]); ?>
<?php });
