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
<section class="hero hero--module hero--techkids"><div class="container course-hero"><div>
  <?php view('partials/breadcrumbs', ['items' => [['TechKids', '/techkids'], [t('marketing.techkids.courses_title'), '/techkids/courses'], [$course['title']]]]); ?>
  <?php view('partials/badge', ['label' => t('common.tiers.' . $course['tier']), 'variant' => $course['tier'], 'srPrefix' => t('marketing.course.plan')]); ?>
  <h1><?= e($course['title']) ?></h1>
  <p class="lead"><?= e($course['summary']) ?></p>
  <table class="table"><tbody>
    <tr><th scope="row"><?= e(t('marketing.course.ages')) ?></th><td><?= e($course['min_age']) ?>–<?= e($course['max_age']) ?></td></tr>
    <tr><th scope="row"><?= e(t('marketing.course.plan')) ?></th><td><?= e(t('common.tiers.' . $course['tier'])) ?></td></tr>
    <?php if ($course['duration_weeks']): ?><tr><th scope="row"><?= e(t('marketing.course.duration')) ?></th><td><?= e(t('marketing.course.weeks', ['n' => $course['duration_weeks']])) ?></td></tr><?php endif; ?>
    <tr><th scope="row"><?= e(t('marketing.course.runtime')) ?></th><td><?= e($course['runtime']) ?></td></tr>
  </tbody></table>
</div>
<div class="course-hero__media"><?php view('partials/photo', techkids_course_image($course['slug']) + ['alt' => '', 'lazy' => false]); ?></div>
</div></section>
<section class="section"><div class="container grid grid--3">
  <?php foreach (['Learning outcomes', 'Projects (Kanban milestones)'] as $section): if (empty($outline[$section])) { continue; } ?>
    <div class="card card--feature"><h2 class="card__title"><?= e($section) ?></h2><?php view('partials/checklist', ['items' => $outline[$section]]); ?></div>
  <?php endforeach; ?>
  <?php $price = $course['tier'] === 'free' ? null : site_safe(fn () => plan_price_summary((string) $course['tier']), null); if ($price): ?>
    <div class="card card--feature"><h2 class="card__title"><?= e(t('learner.price_title')) ?></h2>
      <p><strong><?= e($price['name']) ?></strong> — <?= e(t('learner.price_monthly', ['amount' => format_money($price['monthly'])])) ?></p>
      <p class="muted"><?= e(implode(' · ', array_map(fn ($m, $a) => t('learner.price_term', ['n' => $m, 'amount' => format_money($a)]), array_keys($price['terms']), $price['terms']))) ?></p>
      <p><?= e(t('learner.price_free') . ' ' . t('learner.price_free_course')) ?></p></div>
  <?php endif; ?>
</div></section>
<?php $mods = techkids_modules($course['slug']); if ($mods['modules']): ?>
<section class="section"><div class="container"><h2><?= e(t('learner.modules')) ?> <span class="badge badge--<?= $mods['status'] === 'full' ? 'own' : 'muted' ?>"><?= e(t($mods['status'] === 'full' ? 'learner.tk_full' : 'learner.tk_outline')) ?></span></h2>
  <ol class="list-plain"><?php foreach ($mods['modules'] as $i => $m): ?>
    <li class="row-card row-card--block"><strong><?= e(($i + 1) . '. ' . $m['title']) ?></strong><?php if (!empty($m['summary'])): ?><br><span class="muted"><?= e($m['summary']) ?></span><?php endif; ?></li>
  <?php endforeach; ?></ol>
  <?php if ($mods['coming_later']): ?><p class="muted"><?= e(t('learner.coming_later')) ?>: <?= e(implode(' · ', $mods['coming_later'])) ?></p><?php endif; ?>
</div></section>
<?php endif; ?>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
