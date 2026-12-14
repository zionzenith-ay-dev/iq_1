<?php
/**
 * IQSkool — learner TechKids (/learn/techkids?all=1): my courses with progress, then courses for my age (or all) with
 * plan tier, ages, length and whether the full course is published. Module 1 of every course is free. Roles: learner · Step 1.3
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids', function (array $user): void {
    $profile = current_learner_profile();
    $age = $profile ? learner_age($profile) : null;
    $all = !empty($_GET['all']) || $age === null;
    $enrolled = $profile ? techkids_enrollments_for($profile['id']) : [];
    $courses = techkids_courses(null, $all ? null : $age);
    usort($courses, fn ($a, $b) => [techkids_content($b['slug']) !== null, -BILLING_TIER_RANK[$b['tier']]] <=> [techkids_content($a['slug']) !== null, -BILLING_TIER_RANK[$a['tier']]]); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.tk_title')) ?></h2><p class="muted"><?= e(t('learner.tk_lead')) ?></p>
    <?php if ($age !== null): ?><nav class="tabs-nav"><a href="/learn/techkids"<?= $all ? '' : ' aria-current="page"' ?>><?= e(t('learner.tk_filter_age', ['age' => $age])) ?></a>
      <a href="/learn/techkids?all=1"<?= $all ? ' aria-current="page"' : '' ?>><?= e(t('learner.tk_filter_all')) ?></a></nav><?php endif; ?>
  </section>
  <?php if ($enrolled): ?><section class="panel"><h2 class="panel__title"><?= e(t('learner.my_courses')) ?></h2><div class="grid grid--3">
    <?php foreach ($enrolled as $slug => $en): $c = techkids_course($slug); if (!$c) { continue; } ?>
      <a class="subject-card" href="/learn/techkids/course?slug=<?= e($slug) ?>"><h3><?= e($c['title']) ?></h3>
        <?= svg_progress((float) $en['progress_pct'], t('learner.progress', ['pct' => (int) $en['progress_pct']])) ?><small><?= e(t('learner.progress', ['pct' => (int) $en['progress_pct']])) ?></small></a>
    <?php endforeach; ?></div></section><?php endif; ?>
  <section class="panel"><div class="grid grid--3">
    <?php foreach ($courses as $c): $full = techkids_content($c['slug']) !== null; $inc = techkids_included($profile, $c); ?>
      <a class="subject-card" href="/learn/techkids/course?slug=<?= e($c['slug']) ?>">
        <span class="chips"><span class="chip chip--<?= e($c['tier']) ?>"><?= e(ucfirst($c['tier'])) ?></span><span class="chip <?= $full ? 'chip--win' : 'chip--draw' ?>"><?= e(t($full ? 'learner.tk_full' : 'learner.tk_outline')) ?></span></span>
        <h3><?= e($c['title']) ?></h3><p class="muted"><?= e($c['summary']) ?></p>
        <small class="muted"><?= e(t('learner.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?> · <?= e(t('learner.weeks', ['n' => $c['duration_weeks']])) ?></small>
        <small><?= e($inc ? t('learner.tk_owned') : t('learner.tk_taster', ['fee' => techkids_fee_label($c['fee_minor'] ?? null)])) ?></small></a>
    <?php endforeach; ?></div></section>
<?php });
