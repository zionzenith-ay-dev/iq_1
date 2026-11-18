<?php
/**
 * IQSkool — TechKids landing page (/techkids) with a preview of the course library.
 * Roles: public · Step 0.6 · Copy: lang/en/marketing.php (techkids)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$courses = site_safe(fn () => techkids_courses(), []);
public_page(['key' => 'techkids', 'title' => t('marketing.techkids.meta.title'), 'description' => t('marketing.techkids.meta.description')], function () use ($courses): void {
    view('sections/module-landing', ['code' => 'techkids', 'copyKey' => 'techkids', 'extra' => function () use ($courses): void { ?>
<section class="section section--alt"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.techkids.courses_title'), 'intro' => t('marketing.techkids.courses_intro')]); ?>
  <?php if ($courses === []): view('partials/empty-state', ['text' => t('common.db_down')]); else: ?>
    <div class="grid grid--3"><?php foreach (array_slice($courses, 0, 9) as $course) { view('partials/course-card', ['course' => $course]); } ?></div>
    <a class="btn btn--secondary" href="/techkids/courses"><?= e(t('common.actions.view_all')) ?> (<?= count($courses) ?>)</a>
  <?php endif; ?>
</div></section>
<?php }]);
});
