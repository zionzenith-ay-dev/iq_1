<?php
/**
 * IQSkool — TechKids landing page (/techkids): the module overview, the 24 skill tracks with their photos and the
 * courses in each (tracks without a course yet show "coming soon"), then every course (#courses, the home page's
 * "View all courses" target) with its photo, then "What you get" (#what-you-get).
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (techkids) · Tracks and photos: tk_tracks (seeded from config/techkids_tracks.php) · Card: partials/track-card
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$courses = site_safe(fn () => techkids_courses(), []);
public_page(['key' => 'techkids', 'title' => t('marketing.techkids.meta.title'), 'description' => t('marketing.techkids.meta.description'), 'css' => ['home']], function () use ($courses): void {
    view('sections/module-landing', ['code' => 'techkids', 'copyKey' => 'techkids', 'featuresLast' => true, 'extra' => function () use ($courses): void {
        $k = 'marketing.techkids';
        $bySlug = array_column($courses, null, 'slug'); ?>
<section class="section section--alt" id="tracks" aria-labelledby="h-tracks"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-tracks"><?= e(t("$k.tracks.title")) ?></h2>
    <p class="lead"><?= e(t("$k.tracks.intro")) ?></p>
  </div>
  <ul class="track-grid">
    <?php foreach (techkids_tracks() as $key => $track) { view('partials/track-card', ['key' => $key, 'track' => $track, 'bySlug' => $bySlug]); } ?>
  </ul>
</div></section>
<section class="section" id="courses" aria-labelledby="h-all-courses"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-all-courses"><?= e($courses === [] ? t("$k.courses_title") : t("$k.all_courses_title", ['n' => count($courses)])) ?></h2>
    <p class="lead"><?= e(t("$k.all_courses_intro")) ?></p>
  </div>
  <?php if ($courses === []): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
    <div class="grid grid--3"><?php foreach ($courses as $course) { view('partials/course-card', ['course' => $course]); } ?></div>
    <p class="center"><a class="btn btn--secondary" href="/techkids/courses"><?= e(t("$k.library_cta")) ?></a></p>
  <?php endif; ?>
</div></section>
<?php }]);
});
