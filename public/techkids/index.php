<?php
/**
 * IQSkool — TechKids landing page (/techkids): the module overview, the 24 skill tracks with their photos and the
 * courses in each (tracks without a course yet show "coming soon"), then every course (#courses, the home page's
 * "View all courses" target) with its photo.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (techkids) · Tracks and photos: config/techkids_tracks.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$courses = site_safe(fn () => techkids_courses(), []);
public_page(['key' => 'techkids', 'title' => t('marketing.techkids.meta.title'), 'description' => t('marketing.techkids.meta.description'), 'css' => ['home']], function () use ($courses): void {
    view('sections/module-landing', ['code' => 'techkids', 'copyKey' => 'techkids', 'extra' => function () use ($courses): void {
        $k = 'marketing.techkids';
        $bySlug = array_column($courses, null, 'slug'); ?>
<section class="section section--alt" id="tracks" aria-labelledby="h-tracks"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-tracks"><?= e(t("$k.tracks.title")) ?></h2>
    <p class="lead"><?= e(t("$k.tracks.intro")) ?></p>
  </div>
  <ul class="track-grid">
    <?php foreach ((array) config('techkids_tracks') as $key => $track):
        $title = t("$k.tracks.items.$key");
        $list = $courses === [] ? [] : array_values(array_filter(array_map(fn ($s) => $bySlug[$s] ?? null, $track['courses']))); ?>
      <li class="track-card" id="track-<?= e($key) ?>">
        <div class="track-card__media">
          <?php view('partials/photo', ['src' => techkids_track_image($key), 'fallback' => '/assets/img/home/techkids.svg', 'alt' => '']); ?>
          <?php if ($track['courses'] === []): ?><span class="track-card__ribbon"><?= e(t("$k.tracks.coming")) ?></span><?php endif; ?>
        </div>
        <div class="track-card__body">
          <h3><?= e($title) ?></h3>
          <?php if ($list !== []): ?>
            <span class="visually-hidden"><?= e(t("$k.tracks.courses_label")) ?>:</span>
            <ul class="track-card__courses">
              <?php foreach ($list as $c): ?><li><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a> <span class="badge badge--<?= e($c['tier']) ?>"><?= e(t('common.tiers.' . $c['tier'])) ?></span></li><?php endforeach; ?>
            </ul>
          <?php elseif ($track['courses'] === []): ?>
            <a class="card__link" href="/contact?topic=waitlist"><?= e(t("$k.tracks.coming_cta")) ?><span class="visually-hidden">: <?= e($title) ?></span> <span aria-hidden="true">→</span></a>
          <?php endif; ?>
        </div>
      </li>
    <?php endforeach; ?>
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
