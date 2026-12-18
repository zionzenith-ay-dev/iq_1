<?php
/**
 * IQSkool — TechKids course detail (/techkids/course?slug=): ages, level, the course's own fee with "Add to cart" (PL-070), duration, outcomes, modules, projects.
 * Roles: public · Step 0.6 · Data: tk_courses, its fee in the price book (cat_products techkids.<slug>) + content/techkids/<slug>/README.md outline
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
csrf_token();   // start the session before any output (the "Add to cart" box posts a CSRF token, PL-070)
$outline = techkids_outline($course['slug']);
public_page(['key' => 'techkids-course', 'title' => $course['title'] . ' — TechKids | IQSkool', 'description' => $course['summary']], function () use ($course, $outline): void {
    $mods = techkids_modules($course['slug']);
    $fee = techkids_fee_label($course['fee_minor'] ?? null); ?>
<section class="hero hero--module hero--techkids hero--tk-compact"><div class="container course-hero"><div>
  <?php view('partials/breadcrumbs', ['items' => [['TechKids', '/techkids'], [t('marketing.techkids.courses_title'), '/techkids/courses'], [$course['title']]]]); ?>
  <?php view('partials/badge', ['label' => techkids_level_label($course), 'variant' => $course['tier'], 'srPrefix' => t('marketing.course.plan')]); ?>
  <h1><?= e($course['title']) ?></h1>
  <p class="lead"><?= e($course['summary']) ?></p>
  <p class="chips tk-hero-chips"><span class="chip"><?= icon('users') ?> <?= e(t('marketing.course.ages')) ?> <?= e($course['min_age']) ?>–<?= e($course['max_age']) ?></span>
    <?php if ($course['duration_weeks']): ?><span class="chip"><?= icon('clock') ?> <?= e(t('marketing.course.weeks', ['n' => $course['duration_weeks']])) ?></span><?php endif; ?>
    <?php if ($mods['modules']): ?><span class="chip"><?= icon('layers') ?> <?= e(count($mods['modules'])) ?> <?= e(t('learner.modules')) ?></span><?php endif; ?></p>
</div>
<div class="course-hero__media"><?php view('partials/photo', techkids_course_image($course['slug']) + ['alt' => '', 'lazy' => false]); ?></div>
</div></section>
<section class="section section--tight"><div class="container tk-pub">
  <div class="tk-accs tk-pub__main">
    <details class="tk-acc" open><summary><?= icon('book') ?> <?= e(t('learner.tk_overview')) ?></summary><div class="tk-acc__body">
      <table class="table"><tbody>
        <tr><th scope="row"><?= e(t('marketing.course.ages')) ?></th><td><?= e($course['min_age']) ?>–<?= e($course['max_age']) ?></td></tr>
        <tr><th scope="row"><?= e(t('marketing.course.plan')) ?></th><td><?= e(techkids_level_label($course)) ?></td></tr>
        <?php if ($fee !== ''): ?><tr><th scope="row"><?= e(t('marketing.techkids.fee_label')) ?></th><td><strong><?= money_html((int) $course['fee_minor']) ?></strong> <span class="muted"><?= e(t('marketing.techkids.fee_note')) ?></span></td></tr><?php endif; ?>
        <?php if ($course['duration_weeks']): ?><tr><th scope="row"><?= e(t('marketing.course.duration')) ?></th><td><?= e(t('marketing.course.weeks', ['n' => $course['duration_weeks']])) ?></td></tr><?php endif; ?>
        <tr><th scope="row"><?= e(t('marketing.course.runtime')) ?></th><td><?= e($course['runtime']) ?></td></tr>
      </tbody></table></div></details>
    <?php if (!empty($outline['Learning outcomes'])): ?><details class="tk-acc"><summary><?= icon('target') ?> <?= e(t('learner.what_you_learn')) ?></summary><div class="tk-acc__body"><?php view('partials/checklist', ['items' => $outline['Learning outcomes']]); ?></div></details><?php endif; ?>
    <?php if (!empty($outline['Projects (Kanban milestones)'])): ?><details class="tk-acc"><summary><?= icon('kanban') ?> <?= e(t('learner.projects')) ?></summary><div class="tk-acc__body"><?php view('partials/checklist', ['items' => $outline['Projects (Kanban milestones)']]); ?></div></details><?php endif; ?>
    <?php if ($mods['modules']): ?><details class="tk-acc"><summary><?= icon('layers') ?> <?= e(t('learner.modules')) ?> <span class="badge badge--<?= $mods['status'] === 'full' ? 'own' : 'muted' ?>"><?= e(t($mods['status'] === 'full' ? 'learner.tk_full' : 'learner.tk_outline')) ?></span></summary><div class="tk-acc__body">
      <ol class="tk-mods"><?php foreach ($mods['modules'] as $m): ?>
        <li><strong><?= e($m['title']) ?></strong><?php if (!empty($m['summary'])): ?><span class="muted"><?= e($m['summary']) ?></span><?php endif; ?></li>
      <?php endforeach; ?></ol>
      <?php if ($mods['coming_later']): ?><p class="muted"><?= e(t('learner.coming_later')) ?>: <?= e(implode(' · ', $mods['coming_later'])) ?></p><?php endif; ?></div></details><?php endif; ?>
  </div>
  <aside class="tk-pub__side">
    <div class="card card--feature card--buy tk-buy"><h2 class="card__title"><?= e(t('learner.price_title')) ?></h2>
      <?php if ($fee !== '' && isset(cart_course_catalogue()[$course['slug']])):   // PL-070: straight into the cart from the course's own page
        view('partials/buy-box', ['kind' => 'techkids', 'ref' => $course['slug'], 'title' => $course['title'], 'amount' => (int) $course['fee_minor'], 'return' => '/techkids/course?slug=' . $course['slug'], 'compact' => true]);
      elseif ($fee !== ''): ?><p class="course-fee"><strong><?= money_html((int) $course['fee_minor']) ?></strong> <span class="muted"><?= e(t('marketing.techkids.fee_note')) ?></span></p><?php endif; ?>
      <p class="muted"><?= e(t('learner.price_free') . ' ' . t('learner.price_free_course')) ?></p>
      <p><a href="/pricing#course-fees"><?= e(t('marketing.techkids.fees.link')) ?></a></p></div>
  </aside>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
