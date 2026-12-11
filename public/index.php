<?php
/**
 * IQSkool — Home page (/), from the client-approved design: hero with typing headline, partner strip, StudyMate and
 * TechKids spotlights, Mind Games, featured courses with a level filter, four platforms, ecosystem banner, call to action.
 * Roles: public · Copy: lang/en/marketing.php (home) · Styles: assets/css/home.css · Script: assets/js/home.js
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

/** Featured TechKids courses (the design's nine), in this order; the plan tier sets the level filter. */
const HOME_FEATURED = ['scratch', 'digital-marketing', 'computer-literacy', 'mobile-app-development', 'game-development', 'python', 'web-design', 'iot-and-robotics', 'data-science'];
const HOME_LEVELS = ['free' => 'beginner', 'pro' => 'beginner', 'elite' => 'intermediate', 'genius' => 'advanced'];

$bySlug = array_column(site_safe(fn () => techkids_courses(), []), null, 'slug');
$featured = array_values(array_filter(array_map(fn ($s) => $bySlug[$s] ?? null, HOME_FEATURED)));

public_page(['key' => 'home', 'title' => t('marketing.home.meta.title'), 'description' => t('marketing.home.meta.description'), 'css' => ['home'], 'js' => ['home']], function () use ($featured): void {
    $h = 'marketing.home';
    $words = t_list("$h.hero.words"); ?>
<section class="home-hero" aria-labelledby="home-title">
  <div class="home-hero__shapes" aria-hidden="true"><span></span><span></span><span></span></div>
  <div class="container home-hero__grid">
    <div class="home-hero__copy">
      <p class="home-badge"><?= icon('star') ?><?= e(t("$h.hero.badge")) ?></p>
      <h1 id="home-title">
        <span class="visually-hidden"><?= e(t("$h.hero.title")) ?></span>
        <span aria-hidden="true"><?= e(t("$h.hero.title_lead")) ?><br><span class="home-hero__typed" data-typing="<?= e(implode('|', $words)) ?>"><?= e($words[0] ?? '') ?></span></span>
      </h1>
      <p class="home-hero__lead"><?= e(t("$h.hero.subtitle")) ?></p>
      <div class="home-hero__actions">
        <a class="btn btn--light btn--lg" href="/pricing"><?= e(t("$h.hero.subscribe")) ?> <?= icon('play') ?></a>
        <a class="btn btn--glass btn--lg" href="/techkids"><?= e(t("$h.hero.techkids")) ?> <span aria-hidden="true">→</span></a>
        <a class="btn btn--glass btn--lg" href="/resource-hub"><?= e(t("$h.hero.ebooks")) ?> <span aria-hidden="true">→</span></a>
        <a class="btn btn--glass btn--lg" href="/etutor"><?= e(t("$h.hero.etutoring")) ?> <span aria-hidden="true">→</span></a>
      </div>
    </div>
    <div class="home-hero__visual" role="img" aria-label="<?= e(t("$h.hero.visual_label")) ?>">
      <div class="device">
        <div class="device__bar"><span></span><span></span><span></span><b><?= e(t("$h.hero.visual_title")) ?></b></div>
        <pre class="device__code" aria-hidden="true"><span class="k">def</span> <span class="f">jump</span>(player):
    player.y -= <span class="n">12</span>
    <span class="k">if</span> player.on_star():
        score += <span class="n">10</span></pre>
        <p class="device__label"><?= e(t("$h.hero.visual_progress")) ?></p>
        <div class="device__meter"><span></span></div>
        <p class="device__badge"><?= icon('award') ?><?= e(t("$h.hero.visual_badge")) ?></p>
      </div>
      <?php foreach (t_list("$h.hero.chips") as $i => $chip): ?><span class="float-chip float-chip--<?= $i + 1 ?>"><?= e($chip) ?></span><?php endforeach; ?>
    </div>
  </div>
  <div class="container">
    <ul class="home-stats">
      <?php foreach (t_list("$h.stats") as $s): ?><li><strong data-count="<?= e(preg_replace('/\D/', '', $s['n'])) ?>"><?= e($s['n']) ?></strong><span><?= e($s['label']) ?></span></li><?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="partner-strip" aria-label="<?= e(t("$h.partner.cta")) ?>">
  <div class="container partner-strip__inner">
    <p><?= e(t("$h.partner.lead")) ?> <?php foreach (t_list("$h.partner.groups") as $i => $g): ?><?= $i ? '<span aria-hidden="true"> | </span>' : '' ?><strong><?= e($g) ?></strong><?php endforeach; ?></p>
    <a class="btn btn--light" href="/contact?topic=partner"><?= icon('users') ?><?= e(t("$h.partner.cta")) ?></a>
  </div>
</section>

<?php foreach (['studymate' => ['/studymate', '/studymate#levels'], 'techkids' => [null, '/techkids/courses']] as $code => [$primary, $secondary]):
    $k = "$h.$code"; $m = site_module($code); ?>
<section class="section spotlight spotlight--<?= e($code) ?><?= $code === 'techkids' ? ' section--alt' : '' ?>" id="<?= e($code) ?>" aria-labelledby="h-<?= e($code) ?>">
  <div class="container spotlight__grid">
    <div>
      <p class="eyebrow"><?= e(t("$k.eyebrow", ['when' => t("marketing.$code.when")])) ?></p>
      <h2 id="h-<?= e($code) ?>"><?= e(t("$k.title")) ?></h2>
      <p class="lead"><?= e(t("$k.lead")) ?></p>
      <ul class="pill-list"><?php foreach (t_list("$k.audiences") as $a): ?><li><?= icon('check') ?><?= e($a) ?></li><?php endforeach; ?></ul>
      <ul class="spotlight__features">
        <?php foreach (t_list("$k.features") as $f): ?><li><span class="spotlight__icon"><?= icon($f['icon']) ?></span><?= e($f['title']) ?></li><?php endforeach; ?>
      </ul>
      <div class="hero__actions">
        <a class="btn btn--primary" href="<?= e($primary ?? $m['url']) ?>"><?= e(t("$k.primary")) ?></a>
        <a class="btn btn--secondary" href="<?= e($secondary) ?>"><?= e(t("$k.secondary")) ?></a>
      </div>
    </div>
    <div class="spotlight__visual" aria-hidden="true">
      <div class="spotlight__card">
        <span class="module-dot module-dot--<?= e($m['color']) ?>"><?= e($m['icon']) ?></span>
        <p class="muted"><?= e(t("$k.visual_label")) ?></p>
        <div class="spotlight__bars"><span></span><span></span><span></span><span></span><span></span></div>
        <p class="spotlight__stat"><small><?= e(t("$k.visual_stat")) ?></small><strong><?= e(t("$k.visual_value")) ?></strong></p>
      </div>
    </div>
  </div>
</section>
<?php endforeach; ?>

<section class="section games" id="mindgames" aria-labelledby="h-games">
  <div class="container games__grid">
    <div>
      <p class="eyebrow"><?= e(t('common.modules.mindgames.name')) ?> · <?= e(t('marketing.products.launch', ['when' => t('marketing.mindgames.when')])) ?></p>
      <h2 id="h-games"><?= e(t("$h.games.title")) ?></h2>
      <p class="lead"><?= e(t("$h.games.lead")) ?></p>
      <div class="games__badge"><?= icon('trophy') ?><span><strong><?= e(t("$h.games.badge")) ?></strong> <?= e(t("$h.games.badge_text")) ?></span></div>
      <div class="hero__actions">
        <a class="btn btn--primary" href="/mindgames"><?= e(t("$h.games.primary")) ?></a>
        <a class="btn btn--secondary" href="/olympiad"><?= e(t("$h.games.secondary")) ?></a>
      </div>
    </div>
    <ul class="games__list">
      <?php foreach (t_list("$h.games.items") as $g): ?><li><span class="games__icon"><?= icon($g['icon']) ?></span><strong><?= e($g['title']) ?></strong><small><?= e($g['text']) ?></small></li><?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="section section--alt" id="courses" aria-labelledby="h-courses">
  <div class="container">
    <div class="section-head section-head--center">
      <h2 id="h-courses"><?= e(t("$h.courses.title")) ?></h2>
      <p class="lead"><?= e(t("$h.courses.lead")) ?></p>
    </div>
    <?php if ($featured === []): ?>
      <?php view('partials/empty-state', ['text' => t("$h.courses.empty")]); ?>
    <?php else: ?>
      <div class="course-filter" role="group" aria-label="<?= e(t("$h.courses.filter_label")) ?>" data-course-filter hidden>
        <?php foreach (t_list("$h.courses.levels") as $level => $label): ?><button type="button" data-level="<?= e($level) ?>" aria-pressed="<?= $level === 'all' ? 'true' : 'false' ?>"><?= e($label) ?></button><?php endforeach; ?>
      </div>
      <ul class="course-grid">
        <?php foreach ($featured as $c): $level = HOME_LEVELS[$c['tier']] ?? 'beginner'; ?>
          <li data-level="<?= e($level) ?>">
            <a class="course-tile" href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>">
              <span class="course-tile__top"><span class="badge badge--<?= e($c['tier']) ?>"><?= e(t('common.tiers.' . $c['tier'])) ?></span><span class="course-tile__level"><?= e(t("$h.courses.levels.$level")) ?></span></span>
              <strong class="course-tile__title"><?= e($c['title']) ?></strong>
              <span class="course-tile__text"><?= e($c['summary']) ?></span>
              <span class="course-tile__meta"><?= icon('user') ?><?= e(t('common.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?><?php if ($c['duration_weeks']): ?> · <?= icon('clock') ?><?= e(t('marketing.course.weeks', ['n' => $c['duration_weeks']])) ?><?php endif; ?></span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="course-grid__also"><?= e(t("$h.courses.also")) ?></p>
      <p class="center"><a class="btn btn--primary" href="/techkids/courses"><?= e(t("$h.courses.all")) ?></a></p>
    <?php endif; ?>
  </div>
</section>

<section class="section" id="platforms" aria-labelledby="h-platforms">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="eyebrow"><?= e(t("$h.platforms.eyebrow")) ?></p>
      <h2 id="h-platforms"><?= e(t("$h.platforms.title")) ?></h2>
      <p class="lead"><?= e(t("$h.platforms.lead")) ?></p>
    </div>
    <ul class="platforms">
      <?php foreach (t_list("$h.platforms.items") as $p): $m = site_module($p['code']); $name = t('common.modules.' . $p['code'] . '.name'); ?>
        <li class="platform platform--<?= e($m['color']) ?>">
          <span class="module-dot module-dot--<?= e($m['color']) ?>" aria-hidden="true"><?= e($m['icon']) ?></span>
          <h3><?= e($name) ?></h3>
          <p><?= e($p['text']) ?></p>
          <ul class="checklist checklist--compact"><?php foreach ($p['points'] as $pt): ?><li><?= e($pt) ?></li><?php endforeach; ?></ul>
          <a class="card__link" href="/products#<?= e($p['code']) ?>"><?= e(t("$h.platforms.explore", ['name' => $name])) ?> →</a>
        </li>
      <?php endforeach; ?>
    </ul>
    <p class="center"><a class="btn btn--secondary" href="/products"><?= e(t("$h.platforms.all")) ?></a></p>
  </div>
</section>

<section class="ecosystem" aria-labelledby="h-ecosystem">
  <div class="container ecosystem__inner">
    <div>
      <h2 id="h-ecosystem"><?= e(t("$h.ecosystem.title")) ?></h2>
      <p><?= e(t("$h.ecosystem.text")) ?></p>
      <p class="ecosystem__safety"><?= icon('shield') ?><span><?= e(t("$h.ecosystem.safety")) ?></span></p>
    </div>
    <ul class="ecosystem__chips">
      <?php foreach (['studymate', 'techkids', 'mindgames', 'olympiad'] as $code): ?><li><a href="/products#<?= e($code) ?>"><span aria-hidden="true"><?= e(site_module($code)['icon']) ?></span> <?= e(t("common.modules.$code.name")) ?></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>

<?php view('partials/cta', ['title' => t("$h.cta_title"), 'text' => t("$h.cta_text")]);
});
