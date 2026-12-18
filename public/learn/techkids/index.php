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
    usort($courses, fn ($a, $b) => [techkids_content($b['slug']) !== null, -BILLING_TIER_RANK[$b['tier']]] <=> [techkids_content($a['slug']) !== null, -BILLING_TIER_RANK[$a['tier']]]);
    view('partials/tk-head', ['active' => 'courses', 'profile' => $profile, 'lead' => t('learner.tk_hub_lead')]); ?>
  <?php if ($enrolled): ?><section class="tk-sec" aria-labelledby="tk-continue"><h2 class="tk-sec__title" id="tk-continue"><?= icon('play') ?> <?= e(t('learner.tk_continue')) ?></h2>
    <div class="tk-continue">
    <?php foreach ($enrolled as $slug => $en): $c = techkids_course((string) $slug); if (!$c) { continue; } $pct = (int) $en['progress_pct']; ?>
      <a class="tk-go" href="/learn/techkids/course?slug=<?= e($slug) ?>">
        <span class="tk-go__img"><?php view('partials/photo', techkids_course_image((string) $slug) + ['alt' => '', 'width' => 96, 'height' => 96]); ?></span>
        <span class="tk-go__body"><strong><?= e($c['title']) ?></strong>
          <?= svg_progress($pct, t('learner.progress', ['pct' => $pct])) ?>
          <small class="muted"><?= e(t('learner.progress', ['pct' => $pct])) ?></small></span></a>
    <?php endforeach; ?></div></section><?php endif; ?>
  <section class="tk-sec" aria-labelledby="tk-cat"><div class="tk-sec__head"><h2 class="tk-sec__title" id="tk-cat"><?= icon('book') ?> <?= e(t('learner.tk_catalogue')) ?> <small class="muted"><?= e(t('learner.tk_catalogue_count', ['n' => count($courses)])) ?></small></h2>
    <?php if ($age !== null): ?><nav class="tabs-nav tabs-nav--sm" aria-label="<?= e(t('learner.tk_catalogue')) ?>"><a href="/learn/techkids"<?= $all ? '' : ' aria-current="page"' ?>><?= e(t('learner.tk_filter_age', ['age' => $age])) ?></a>
      <a href="/learn/techkids?all=1"<?= $all ? ' aria-current="page"' : '' ?>><?= e(t('learner.tk_filter_all')) ?></a></nav><?php endif; ?></div>
    <div class="tk-grid">
    <?php foreach ($courses as $c): $full = techkids_content($c['slug']) !== null; $inc = techkids_included($profile, $c); $en = $enrolled[$c['slug']] ?? null; ?>
      <a class="tk-card" href="/learn/techkids/course?slug=<?= e($c['slug']) ?>">
        <span class="tk-card__img"><?php view('partials/photo', techkids_course_image($c['slug']) + ['alt' => '', 'width' => 400, 'height' => 225]); ?>
          <span class="chip chip--<?= e($c['tier']) ?> tk-card__tier"><?= e(techkids_level_label($c)) ?></span></span>
        <span class="tk-card__body">
          <strong class="tk-card__title"><?= e($c['title']) ?></strong>
          <span class="tk-card__sum"><?= e($c['summary']) ?></span>
          <span class="tk-card__meta"><span><?= icon('users') ?> <?= e(t('learner.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?></span><span><?= icon('clock') ?> <?= e(t('learner.weeks', ['n' => $c['duration_weeks']])) ?></span></span>
          <span class="tk-card__foot"><span class="chip <?= $full ? 'chip--win' : 'chip--draw' ?>"><?= e(t($full ? 'learner.tk_full' : 'learner.tk_outline')) ?></span>
            <small><?= $en ? e(t('learner.progress', ['pct' => (int) $en['progress_pct']])) : ($inc ? e(t('learner.tk_owned')) : t_money('learner.tk_taster', ['fee' => (int) ($c['fee_minor'] ?? 0)])) ?></small></span>
        </span></a>
    <?php endforeach; ?></div></section>
<?php });
