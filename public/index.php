<?php
/**
 * IQSkool — Home page (/), from the client's design (docs/design/home-page-client-approved-v2.html and the later full-page
 * mock-up): hero with typing headline and photo, partner strip, numbers band, regions, StudyMate and TechKids spotlights
 * with photos, course library sample with level filter and a link to every course on the TechKids page, 12 TechKids skill
 * tracks with photos (the roadmap moved to /roadmap), pricing for every plan with course finder and 3/6/12-month toggle, promises and FAQ, why-these-two banner, three audiences, call to action.
 * Photos: config/home_photos.php and config/techkids_tracks.php, self-hosted by scripts/fetch-course-images.php
 * (partials/photo falls back to the illustrations in assets/img/home/).
 * Roles: public · Copy: lang/en/marketing.php (home) · Styles: assets/css/home.css · Script: assets/js/home.js
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

/** Featured TechKids courses (nine, each with its own photo), in the order of the client's design. */
const HOME_FEATURED = ['scratch', 'digital-marketing', 'python', 'computer-literacy', 'mobile-app-development', 'game-development', 'web-design', 'iot-and-robotics', 'data-science'];
/** The plan tier sets the level filter. */
const HOME_LEVELS = ['free' => 'beginner', 'pro' => 'beginner', 'elite' => 'intermediate', 'genius' => 'advanced'];
/** How many skill tracks (in the client's order) the home page shows; /techkids shows all 24. */
const HOME_TRACKS = 12;

$courses = site_safe(fn () => techkids_courses(), []);
$bySlug = array_column($courses, null, 'slug');
$featured = array_values(array_filter(array_map(fn ($s) => $bySlug[$s] ?? null, HOME_FEATURED)));
$allPlans = catalog_plans_safe((string) config('app.region'));
$plans = array_column(array_filter($allPlans, fn ($p) => $p['kind'] === 'plan'), null, 'tier');
$groupPlans = array_values(array_filter($allPlans, fn ($p) => $p['kind'] !== 'plan'));

$signupOpen = feature_on('auth.registration');
$ctaUrl = $signupOpen ? '/register' : '/contact?topic=waitlist';

/** A home photo (config/home_photos.php): the self-hosted copy once fetched, else Unsplash; the illustration if it fails. */
function home_photo(string $key, string $alt, bool $lazy = true): array
{
    $local = "/assets/img/home/$key.jpg";
    $src = is_file(IQS_ROOT . '/public' . $local) ? $local : (string) config("home_photos.$key", '');
    $fallback = "/assets/img/home/$key.svg";
    return ['src' => $src !== '' ? $src : $fallback, 'fallback' => $fallback, 'alt' => $alt, 'width' => 900, 'height' => 650, 'lazy' => $lazy];
}

public_page(['key' => 'home', 'title' => t('marketing.home.meta.title'), 'description' => t('marketing.home.meta.description'), 'css' => ['home'], 'js' => ['home']],
    function () use ($featured, $courses, $plans, $groupPlans, $signupOpen, $ctaUrl): void {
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
        <a class="btn btn--glass btn--lg" href="<?= e($ctaUrl) ?>"><?= e(t($signupOpen ? "$h.hero.start" : "$h.hero.waitlist")) ?> <?= icon('play') ?></a>
        <a class="btn btn--sky btn--lg" href="/roadmap"><?= e(t("$h.hero.next")) ?> <span aria-hidden="true">→</span></a>
      </div>
    </div>
    <div class="home-hero__visual">
      <?php view('partials/photo', home_photo('hero', t("$h.hero.image_alt"), false) + ['class' => 'home-hero__img']); ?>
      <?php foreach (t_list("$h.hero.chips") as $i => $chip): ?><span class="float-chip float-chip--<?= $i + 1 ?>" aria-hidden="true"><?= icon($i ? 'code' : 'book') ?><?= e($chip) ?></span><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="partner-strip" aria-label="<?= e(t("$h.partner.cta")) ?>">
  <div class="container partner-strip__inner">
    <p><?= e(t("$h.partner.lead")) ?> <?php foreach (t_list("$h.partner.groups") as $i => $g): ?><?= $i ? '<span aria-hidden="true"> | </span>' : '' ?><strong><?= e($g) ?></strong><?php endforeach; ?></p>
    <a class="btn btn--gradient" href="/contact?topic=partner"><?= icon('users') ?><?= e(t("$h.partner.cta")) ?></a>
  </div>
</section>

<section class="home-numbers" aria-labelledby="h-numbers">
  <div class="container">
    <h2 id="h-numbers" class="visually-hidden"><?= e(t("$h.stats_title")) ?></h2>
    <ul class="home-numbers__list">
      <?php foreach (t_list("$h.stats") as $s): ?><li><span class="home-numbers__icon" aria-hidden="true"><?= icon($s['icon']) ?></span><strong data-count="<?= e(preg_replace('/\D/', '', $s['n'])) ?>"><?= e($s['n']) ?></strong><span><?= e($s['label']) ?></span></li><?php endforeach; ?>
    </ul>
  </div>
</section>

<div class="home-regions">
  <div class="container">
    <p class="home-regions__lead"><?= e(t("$h.regions.lead")) ?></p>
    <ul><?php foreach (t_list("$h.regions.items") as $r): ?><li><?= icon('pin') ?><?= e($r) ?></li><?php endforeach; ?></ul>
  </div>
</div>

<?php foreach (['studymate' => ['/studymate', '/studymate#levels', 'play', 'info'], 'techkids' => ['/techkids', '/techkids#courses', 'play', 'info']] as $code => [$primary, $secondary, $iconA, $iconB]):
    $k = "$h.$code"; ?>
<section class="section spotlight spotlight--<?= e($code) ?><?= $code === 'techkids' ? ' section--alt' : '' ?>" id="<?= e($code) ?>" aria-labelledby="h-<?= e($code) ?>">
  <div class="container spotlight__grid">
    <div class="spotlight__copy">
      <p class="spotlight__eyebrow"><span class="spotlight__live" aria-hidden="true"></span><?= e(t("$k.eyebrow", ['when' => t("marketing.$code.when")])) ?></p>
      <h2 id="h-<?= e($code) ?>"><?= e(t("$k.title")) ?></h2>
      <p class="lead"><?= e(t("$k.lead")) ?></p>
      <ul class="pill-list"><?php foreach (t_list("$k.audiences") as $a): ?><li><?= icon('check') ?><?= e($a) ?></li><?php endforeach; ?></ul>
      <ul class="spotlight__features">
        <?php foreach (t_list("$k.features") as $f): ?><li><span class="spotlight__icon" aria-hidden="true"><?= icon($f['icon']) ?></span><span><strong><?= e($f['title']) ?></strong><small><?= e($f['text']) ?></small></span></li><?php endforeach; ?>
      </ul>
    </div>
    <div class="spotlight__media">
      <figure class="spotlight__visual">
        <?php view('partials/photo', home_photo($code, t("$k.image_alt"))); ?>
        <figcaption class="spotlight__card"><span class="spotlight__card-icon" aria-hidden="true"><?= icon($code === 'studymate' ? 'trend' : 'check') ?></span><span><small><?= e(t("$k.card_label")) ?></small><strong><?= e(t("$k.card_value")) ?></strong></span></figcaption>
      </figure>
      <div class="spotlight__actions">
        <a class="btn btn--gradient" href="<?= e($primary) ?>"><?= icon($iconA) ?><?= e(t("$k.primary")) ?></a>
        <a class="btn btn--outline-sky" href="<?= e($secondary) ?>"><?= icon($iconB) ?><?= e(t("$k.secondary")) ?></a>
      </div>
    </div>
  </div>
</section>
<?php endforeach; ?>

<section class="section home-library" id="courses" aria-labelledby="h-courses">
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
      <p class="center"><a class="btn btn--outline-sky btn--sm" href="/techkids#courses"><?= icon('grid') ?><?= e(t("$h.courses.all")) ?></a></p>
      <ul class="course-grid">
        <?php foreach ($featured as $c): $level = HOME_LEVELS[$c['tier']] ?? 'beginner'; $ribbon = t_list("$h.courses.ribbons")[$c['slug']] ?? ''; ?>
          <li data-level="<?= e($level) ?>">
            <a class="course-tile" href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>">
              <span class="course-tile__media">
                <?php view('partials/photo', techkids_course_image($c['slug']) + ['alt' => '']); ?>
                <span class="course-tile__level"><?= icon('star') ?><?= e(t("$h.courses.levels.$level")) ?></span>
                <?php if ($ribbon !== ''): ?><span class="course-tile__ribbon"><?= e($ribbon) ?></span><?php endif; ?>
              </span>
              <span class="course-tile__body">
                <span class="course-tile__chips">
                  <span><?= e(t('marketing.course.categories.' . $c['category'])) ?></span>
                  <span><?= e(t('common.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?></span>
                </span>
                <strong class="course-tile__title"><?= e($c['title']) ?></strong>
                <span class="course-tile__text"><?= e($c['summary']) ?></span>
                <span class="course-tile__meta">
                  <span><?= icon('clock') ?><?= e($c['duration_weeks'] ? t('marketing.course.weeks', ['n' => $c['duration_weeks']]) : t('marketing.course.duration')) ?></span>
                  <span><?= icon('tag') ?><?= e(t("$h.courses.plan", ['tier' => t('common.tiers.' . $c['tier'])])) ?></span>
                </span>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="course-grid__also"><?= icon('info') ?><strong><?= e(t("$h.courses.also_label")) ?></strong> <?= e(t("$h.courses.also")) ?></p>
      <p class="center"><a class="btn btn--sky btn--lg" href="/techkids#courses"><?= icon('award') ?><?= e(t("$h.courses.all")) ?></a></p>
    <?php endif; ?>
  </div>
</section>

<section class="section section--alt" id="tracks" aria-labelledby="h-tracks">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="home-pill home-pill--dark"><?= icon('code') ?><?= e(t("$h.tracks.eyebrow")) ?></p>
      <h2 id="h-tracks"><?= e(t("$h.tracks.title")) ?></h2>
      <p class="lead"><?= e(t("$h.tracks.lead")) ?></p>
    </div>
    <ul class="track-grid">
      <?php $bySlug = array_column($courses, null, 'slug');
      foreach (array_slice(techkids_tracks(), 0, HOME_TRACKS, true) as $key => $track) { view('partials/track-card', ['key' => $key, 'track' => $track, 'bySlug' => $bySlug]); } ?>
    </ul>
    <p class="center home-tracks__all"><a class="btn btn--gradient btn--lg" href="/techkids#tracks"><?= e(t("$h.tracks.all")) ?> <span aria-hidden="true">→</span></a></p>
  </div>
</section>

<section class="section" id="pricing" aria-labelledby="h-pricing">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="home-pill home-pill--sky"><?= icon('tag') ?><?= e(t("$h.pricing.eyebrow")) ?></p>
      <h2 id="h-pricing"><?= e(t("$h.pricing.title")) ?></h2>
      <p class="lead"><?= e(t("$h.pricing.lead")) ?></p>
    </div>

    <form class="finder" method="get" action="/techkids/courses" aria-labelledby="h-finder">
      <div class="finder__intro">
        <h3 id="h-finder"><?= icon('zap') ?><?= e(t("$h.pricing.finder_title")) ?></h3>
        <p><?= e(t("$h.pricing.finder_lead")) ?></p>
      </div>
      <div class="finder__fields">
        <div class="field"><label for="finder-age"><?= e(t("$h.pricing.finder_age")) ?></label>
          <select id="finder-age" name="age"><option value=""><?= e(t("$h.pricing.finder_any")) ?></option>
            <?php for ($a = 5; $a <= 18; $a++): ?><option value="<?= $a ?>"><?= $a ?></option><?php endfor; ?>
          </select></div>
        <div class="field"><label for="finder-tier"><?= e(t("$h.pricing.finder_plan")) ?></label>
          <select id="finder-tier" name="tier"><option value=""><?= e(t("$h.pricing.finder_any")) ?></option>
            <?php foreach (TECHKIDS_TIERS as $tr): ?><option value="<?= e($tr) ?>"><?= e(t('common.tiers.' . $tr)) ?></option><?php endforeach; ?>
          </select></div>
        <?php if ($courses !== []): ?>
        <div class="field"><label for="finder-course"><?= e(t("$h.pricing.finder_course")) ?></label>
          <select id="finder-course" name="slug"><option value="">—</option>
            <?php foreach ($courses as $c): ?><option value="<?= e($c['slug']) ?>"><?= e($c['title']) ?></option><?php endforeach; ?>
          </select></div>
        <?php endif; ?>
        <button class="btn btn--gradient" type="submit"><span aria-hidden="true">→</span> <?= e(t("$h.pricing.finder_submit")) ?></button>
      </div>
      <p class="finder__list"><a href="/techkids/courses"><?= icon('list') ?><?= e(t("$h.pricing.finder_list")) ?></a></p>
    </form>

    <div class="tenure-toggle tenure-toggle--center" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="3" aria-pressed="true"><?= e(t('marketing.pricing.tenure.three')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
    <h3 class="price-group__title"><?= e(t("$h.pricing.learners_title")) ?></h3>
    <div class="price-grid price-grid--home price-grid--learners">
      <?php $free = t_list('marketing.pricing.plans')['plan.free'] ?? []; ?>
      <article class="price-card">
        <h3 class="price-card__name"><?= e(t('common.tiers.free')) ?></h3>
        <p class="price-card__tagline muted"><?= e($free['tagline'] ?? '') ?></p>
        <p class="price-card__price"><?= e(t("$h.pricing.free_price")) ?> <span><?= e(t("$h.pricing.free_period")) ?></span></p>
        <?php view('partials/checklist', ['items' => $free['features'] ?? []]); ?>
        <a class="btn btn--secondary btn--block" href="<?= e($ctaUrl) ?>"><?= e(t($signupOpen ? "$h.pricing.free_cta" : "$h.hero.waitlist")) ?></a>
      </article>
      <?php foreach (['pro' => "$h.pricing.badge_pro", 'elite' => null, 'genius' => "$h.pricing.badge_genius"] as $tier => $badge):
          if (isset($plans[$tier])) { view('partials/price-card', ['plan' => $plans[$tier], 'featured' => $tier === 'pro', 'badge' => $badge !== null ? t($badge) : null]); }
      endforeach; ?>
    </div>
    <?php if ($groupPlans !== []): ?>
    <h3 class="price-group__title"><?= e(t("$h.pricing.groups_title")) ?></h3>
    <div class="price-grid price-grid--home price-grid--groups">
      <?php foreach ($groupPlans as $plan) { view('partials/price-card', ['plan' => $plan, 'featured' => false, 'badge' => $plan['code'] === 'bulk.family' ? t("$h.pricing.badge_family") : null]); } ?>
    </div>
    <?php endif; ?>
    <p class="center"><a class="card__link" href="/pricing"><?= e(t("$h.pricing.all")) ?> <span aria-hidden="true">→</span></a></p>
  </div>
</section>

<section class="section home-trust" aria-labelledby="h-faq">
  <div class="container home-trust__grid">
    <div class="promises">
      <h2><?= e(t("$h.promises.title")) ?></h2>
      <p class="promises__lead"><?= e(t("$h.promises.lead")) ?></p>
      <ul>
        <?php foreach (t_list("$h.promises.items") as $p): ?><li><span class="promises__icon" aria-hidden="true"><?= icon($p['icon']) ?></span><span><strong><?= e($p['title']) ?></strong><?= e($p['text']) ?></span></li><?php endforeach; ?>
      </ul>
    </div>
    <div class="home-faq">
      <h2 id="h-faq"><?= e(t("$h.faq_title")) ?></h2>
      <?php view('partials/faq', ['items' => t_list("$h.faq"), 'openFirst' => true]); ?>
    </div>
  </div>
</section>

<section class="ecosystem" aria-labelledby="h-why">
  <div class="container">
    <div class="ecosystem__inner">
      <h2 id="h-why"><?= e(t("$h.why.title")) ?></h2>
      <p><?= e(t("$h.why.text")) ?></p>
      <ul class="ecosystem__chips">
        <?php foreach (['studymate' => ['/studymate', 'book'], 'techkids' => ['/techkids', 'code'], 'roadmap' => ['/products', 'map']] as $key => [$url, $ic]): ?><li><a href="<?= e($url) ?>"><?= icon($ic) ?><?= e(t("$h.why.links.$key")) ?></a></li><?php endforeach; ?>
      </ul>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="h-audiences">
  <div class="container">
    <h2 id="h-audiences" class="center"><?= e(t("$h.audiences.title")) ?></h2>
    <ul class="audience-grid">
      <?php foreach (t_list("$h.audiences.items") as $i => $a): ?>
        <li class="audience-card audience-card--<?= $i + 1 ?>"><span class="audience-card__icon" aria-hidden="true"><?= icon($a['icon']) ?></span><h3><?= e($a['title']) ?></h3><p><?= e($a['text']) ?></p><a class="card__link" href="<?= e($a['url']) ?>"><?= e($a['cta']) ?> <span aria-hidden="true">→</span></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="home-cta" aria-labelledby="h-cta">
  <div class="container">
    <h2 id="h-cta"><?= e(t("$h.cta_title")) ?></h2>
    <p><?= e(t("$h.cta_text")) ?></p>
    <a class="btn btn--light btn--lg" href="<?= e($ctaUrl) ?>"><?= e(t($signupOpen ? "$h.hero.start" : "$h.hero.waitlist")) ?> <span aria-hidden="true">→</span></a>
  </div>
</section>
<?php
});
