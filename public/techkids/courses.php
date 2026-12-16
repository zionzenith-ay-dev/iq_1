<?php
/**
 * IQSkool — TechKids course library (/techkids/courses) with filters (plan tier, child's age, category). GET form, no JS.
 * Roles: public · Step 0.6 · Data: tk_courses
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';
csrf_token();   // start the session before any output: the cards' Add to cart buttons post a CSRF token (PL-074)

// The home page's course finder can name one course: go straight to it when it exists.
$slug = is_string($_GET['slug'] ?? null) ? $_GET['slug'] : '';
if ($slug !== '' && preg_match('/^[a-z0-9-]{1,64}$/', $slug) && in_array($slug, array_column(site_safe(fn () => techkids_courses(), []), 'slug'), true)) {
    redirect('/techkids/course?slug=' . rawurlencode($slug));
}

$tier = in_array($_GET['tier'] ?? '', TECHKIDS_TIERS, true) ? $_GET['tier'] : null;
$age = filter_var($_GET['age'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 5, 'max_range' => 18]]) ?: null;
$categories = t_list('marketing.course.categories');
$category = array_key_exists($_GET['category'] ?? '', $categories) ? $_GET['category'] : null;
$courses = site_safe(fn () => techkids_courses($tier, $age, $category), []);

public_page(['key' => 'techkids-courses', 'title' => t('marketing.techkids.courses_title') . ' — TechKids | IQSkool', 'description' => t('marketing.techkids.meta.description')],
    function () use ($courses, $tier, $age, $category, $categories): void { ?>
<section class="section"><div class="container">
  <p class="eyebrow"><a href="/techkids">TechKids</a></p>
  <h1><?= e(t('marketing.techkids.courses_title')) ?></h1>
  <p class="lead"><?= e(t('marketing.techkids.courses_intro')) ?></p>
  <form class="filter-bar" method="get" action="/techkids/courses">
    <div class="field"><label for="tier"><?= e(t('marketing.course.plan')) ?></label>
      <select id="tier" name="tier"><option value=""><?= e(t('marketing.course.filter_all')) ?></option>
        <?php foreach (['pro', 'elite', 'genius'] as $tr): ?><option value="<?= e($tr) ?>"<?= $tier === $tr ? ' selected' : '' ?>><?= e(t('common.tiers.' . $tr)) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="age"><?= e(t('marketing.course.filter_age')) ?></label>
      <select id="age" name="age"><option value="">—</option>
        <?php for ($a = 5; $a <= 18; $a++): ?><option value="<?= $a ?>"<?= $age === $a ? ' selected' : '' ?>><?= $a ?></option><?php endfor; ?>
      </select></div>
    <div class="field"><label for="category"><?= e(t('marketing.course.category')) ?></label>
      <select id="category" name="category"><option value="">—</option>
        <?php foreach ($categories as $k => $label): ?><option value="<?= e($k) ?>"<?= $category === $k ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn btn--primary" type="submit"><?= e(t('marketing.course.filter')) ?></button>
  </form>
  <?php if ($courses === []): view('partials/empty-state', ['text' => db_available() ? t('marketing.search.none', ['q' => '']) : t('common.db_down')]); else: ?>
    <div class="grid grid--3"><?php foreach ($courses as $course) { view('partials/course-card', ['course' => $course]); } ?></div>
  <?php endif; ?>
</div></section>
<?php });
