<?php
/**
 * IQSkool — TechKids course detail (/techkids/course?slug=): ages, plan, duration, outcomes, modules, projects.
 * Roles: public · Step 0.6 · Data: tk_courses + content/techkids/<slug>/README.md outline
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$course = preg_match('/^[a-z0-9-]{2,80}$/', $slug) ? site_safe(fn () => techkids_course($slug), null) : null;
if ($course === null) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
$outline = techkids_outline($course['slug']);
public_page(['key' => 'techkids-course', 'title' => $course['title'] . ' — TechKids | IQSkool', 'description' => $course['summary']], function () use ($course, $outline): void { ?>
<section class="hero hero--module hero--techkids"><div class="container">
  <p class="eyebrow"><a href="/techkids/courses">TechKids</a></p>
  <span class="badge badge--<?= e($course['tier']) ?>"><?= e(t('common.tiers.' . $course['tier'])) ?></span>
  <h1><?= e($course['title']) ?></h1>
  <p class="lead"><?= e($course['summary']) ?></p>
  <table class="table"><tbody>
    <tr><th scope="row"><?= e(t('marketing.course.ages')) ?></th><td><?= e($course['min_age']) ?>–<?= e($course['max_age']) ?></td></tr>
    <tr><th scope="row"><?= e(t('marketing.course.plan')) ?></th><td><?= e(t('common.tiers.' . $course['tier'])) ?></td></tr>
    <?php if ($course['duration_weeks']): ?><tr><th scope="row"><?= e(t('marketing.course.duration')) ?></th><td><?= e(t('marketing.course.weeks', ['n' => $course['duration_weeks']])) ?></td></tr><?php endif; ?>
    <tr><th scope="row"><?= e(t('marketing.course.runtime')) ?></th><td><?= e($course['runtime']) ?></td></tr>
  </tbody></table>
</div></section>
<section class="section"><div class="container grid grid--3">
  <?php foreach (['Learning outcomes', 'Modules', 'Projects (Kanban milestones)'] as $section): if (empty($outline[$section])) { continue; } ?>
    <div class="card card--feature"><h2 class="card__title"><?= e($section) ?></h2><?php view('partials/checklist', ['items' => $outline[$section]]); ?></div>
  <?php endforeach; ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
