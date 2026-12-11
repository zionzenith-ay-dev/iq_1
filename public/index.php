<?php
/**
 * IQSkool — Home page (/), from the second client-approved design (docs/design/home-page-client-approved-v2.html):
 * hero with typing headline and illustration, partner strip, numbers band, regions, StudyMate and TechKids spotlights,
 * course library sample with level filter and an all-courses dialog, what's next, pricing with course finder and tenure
 * toggle, promises and FAQ, why-these-two banner, three audiences, call to action. Images are self-hosted in
 * assets/img/home/ (drawn by scripts/dev/generators/home_illustrations.py).
 * Roles: public · Copy: lang/en/marketing.php (home) · Styles: assets/css/home.css · Script: assets/js/home.js
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

/** Featured TechKids courses (the design's nine), in this order, with their illustration in assets/img/home/. */
const HOME_FEATURED = [
    'scratch' => 'course-scratch', 'digital-marketing' => 'course-digital-marketing', 'python' => 'course-python',
    'computer-literacy' => 'course-office', 'mobile-app-development' => 'course-mobile-app', 'game-development' => 'course-game-dev',
    'web-design' => 'course-web', 'iot-and-robotics' => 'course-robotics', 'data-science' => 'course-data-science',
];
/** The plan tier sets the level filter. */
const HOME_LEVELS = ['free' => 'beginner', 'pro' => 'beginner', 'elite' => 'intermediate', 'genius' => 'advanced'];
/** Platforms in the "what's next" section, after StudyMate and TechKids. */
const HOME_NEXT = ['examprep', 'mindgames', 'olympiad', 'ednet', 'resources'];

$courses = site_safe(fn () => techkids_courses(), []);
$bySlug = array_column($courses, null, 'slug');
$featured = [];
foreach (HOME_FEATURED as $slug => $img) {
    if (isset($bySlug[$slug])) {
        $featured[] = $bySlug[$slug] + ['image' => $img];
    }
}
$byTier = [];
foreach ($courses as $c) {
    $byTier[$c['tier']][] = $c;
}
$plans = array_column(array_filter(catalog_plans_safe((string) config('app.region')), fn ($p) => $p['kind'] === 'plan'), null, 'tier');

/** Lowest monthly price of a plan (its longest access period), formatted, or null. */
$fromPrice = static function (?array $plan): ?string {
    $best = null;
    foreach ($plan['prices'] ?? [] as $p) {
        if ($p['interval'] === 'month' && $p['interval_count'] > 0) {
            $per = intdiv($p['amount_minor'], $p['interval_count']);
            $best = $best === null || $per < $best[0] ? [$per, $p['currency']] : $best;
        }
    }
    return $best ? format_money($best[0], $best[1]) : null;
};

$signupOpen = feature_on('auth.registration');
$ctaUrl = $signupOpen ? '/register' : '/contact?topic=waitlist';

public_page(['key' => 'home', 'title' => t('marketing.home.meta.title'), 'description' => t('marketing.home.meta.description'), 'css' => ['home'], 'js' => ['home']],
    function () use ($featured, $courses, $byTier, $plans, $fromPrice, $signupOpen, $ctaUrl): void {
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
        <a class="btn btn--light btn--lg" href="<?= e($ctaUrl) ?>"><?= e(t($signupOpen ? "$h.hero.start" : "$h.hero.waitlist")) ?> <?= icon('play') ?></a>
        <a class="btn btn--glass btn--lg" href="#whats-next"><?= e(t("$h.hero.next")) ?> <span aria-hidden="true">↓</span></a>
      </div>
    </div>
    <div class="home-hero__visual">
      <img class="home-hero__img" src="/assets/img/home/hero.svg" width="600" height="420" alt="<?= e(t("$h.hero.image_alt")) ?>" fetchpriority="high">
      <?php foreach (t_list("$h.hero.chips") as $i => $chip): ?><span class="float-chip float-chip--<?= $i + 1 ?>" aria-hidden="true"><?= e($chip) ?></span><?php endforeach; ?>
    </div>
  </div>
</section>

<section class="partner-strip" aria-label="<?= e(t("$h.partner.cta")) ?>">
  <div class="container partner-strip__inner">
    <p><?= e(t("$h.partner.lead")) ?> <?php foreach (t_list("$h.partner.groups") as $i => $g): ?><?= $i ? '<span aria-hidden="true"> | </span>' : '' ?><strong><?= e($g) ?></strong><?php endforeach; ?></p>
    <a class="btn btn--light" href="/contact?topic=partner"><?= icon('users') ?><?= e(t("$h.partner.cta")) ?></a>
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
  <div class="container home-regions__inner">
    <p><?= icon('globe') ?><?= e(t("$h.regions.lead")) ?></p>
    <ul><?php foreach (t_list("$h.regions.items") as $r): ?><li><?= e($r) ?></li><?php endforeach; ?></ul>
  </div>
</div>

<?php foreach (['studymate' => ['/studymate', '/studymate#levels'], 'techkids' => ['/techkids', '/techkids/courses']] as $code => [$primary, $secondary]):
    $k = "$h.$code"; ?>
<section class="section spotlight spotlight--<?= e($code) ?><?= $code === 'techkids' ? ' section--alt' : '' ?>" id="<?= e($code) ?>" aria-labelledby="h-<?= e($code) ?>">
  <div class="container spotlight__grid">
    <div>
      <p class="spotlight__eyebrow"><span class="spotlight__live" aria-hidden="true"></span><?= e(t("$k.eyebrow", ['when' => t("marketing.$code.when")])) ?></p>
      <h2 id="h-<?= e($code) ?>"><?= e(t("$k.title")) ?></h2>
      <p class="lead"><?= e(t("$k.lead")) ?></p>
      <ul class="pill-list"><?php foreach (t_list("$k.audiences") as $a): ?><li><?= icon('check') ?><?= e($a) ?></li><?php endforeach; ?></ul>
      <ul class="spotlight__features">
        <?php foreach (t_list("$k.features") as $f): ?><li><span class="spotlight__icon" aria-hidden="true"><?= icon($f['icon']) ?></span><span><strong><?= e($f['title']) ?></strong><small><?= e($f['text']) ?></small></span></li><?php endforeach; ?>
      </ul>
      <div class="hero__actions">
        <a class="btn btn--primary" href="<?= e($primary) ?>"><?= e(t("$k.primary")) ?></a>
        <a class="btn btn--secondary" href="<?= e($secondary) ?>"><?= e(t("$k.secondary")) ?></a>
      </div>
    </div>
    <figure class="spotlight__visual">
      <img src="/assets/img/home/<?= e(t("$k.image")) ?>" width="600" height="400" alt="<?= e(t("$k.image_alt")) ?>" loading="lazy">
      <figcaption class="spotlight__card"><small><?= e(t("$k.card_label")) ?></small><strong><?= e(t("$k.card_value")) ?></strong></figcaption>
    </figure>
  </div>
</section>
<?php endforeach; ?>

<section class="section" id="courses" aria-labelledby="h-courses">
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
              <span class="course-tile__media">
                <img src="/assets/img/home/<?= e($c['image']) ?>.svg" width="600" height="400" alt="" loading="lazy">
                <span class="badge badge--<?= e($c['tier']) ?>"><?= e(t('common.tiers.' . $c['tier'])) ?></span>
              </span>
              <span class="course-tile__body">
                <span class="course-tile__level"><?= e(t("$h.courses.levels.$level")) ?></span>
                <strong class="course-tile__title"><?= e($c['title']) ?></strong>
                <span class="course-tile__text"><?= e($c['summary']) ?></span>
                <span class="course-tile__meta"><?= icon('user') ?><?= e(t('common.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?><?php if ($c['duration_weeks']): ?> · <?= icon('clock') ?><?= e(t('marketing.course.weeks', ['n' => $c['duration_weeks']])) ?><?php endif; ?></span>
                <span class="course-tile__cta"><?= e(t("$h.courses.view")) ?> <span aria-hidden="true">→</span></span>
              </span>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
      <p class="course-grid__also"><?= e(t("$h.courses.also")) ?></p>
      <p class="center"><a class="btn btn--primary" href="/techkids/courses" data-dialog-open="courses-dialog"><?= e(t("$h.courses.all")) ?></a></p>

      <dialog class="course-dialog" id="courses-dialog" aria-labelledby="h-course-dialog">
        <div class="course-dialog__head">
          <h2 id="h-course-dialog"><?= e(t("$h.courses.dialog_title")) ?></h2>
          <button type="button" class="course-dialog__close" data-dialog-close aria-label="<?= e(t("$h.courses.close")) ?>">×</button>
        </div>
        <p class="muted"><?= e(t("$h.courses.dialog_lead")) ?> <?= e(t("$h.courses.dialog_free")) ?></p>
        <div class="tabs" data-tabs>
          <div class="tabs__list" role="tablist" aria-label="<?= e(t("$h.courses.dialog_tabs")) ?>" hidden>
            <?php foreach (array_keys($byTier) as $i => $tier): ?><button type="button" role="tab" id="tab-<?= e($tier) ?>" aria-controls="panel-<?= e($tier) ?>" aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"<?= $i === 0 ? '' : ' tabindex="-1"' ?>><?= e(t('common.tiers.' . $tier)) ?></button><?php endforeach; ?>
          </div>
          <?php foreach ($byTier as $tier => $list): $from = $fromPrice($plans[$tier] ?? null); ?>
            <section class="tabs__panel" role="tabpanel" id="panel-<?= e($tier) ?>" aria-labelledby="tab-<?= e($tier) ?>">
              <h3><?= e(t('common.tiers.' . $tier)) ?><?php if ($from): ?> <small><?= e(t("$h.courses.dialog_price", ['price' => $from])) ?></small><?php endif; ?></h3>
              <ul class="course-dialog__list">
                <?php foreach ($list as $c): ?><li><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a><small><?= e(t('common.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?></small></li><?php endforeach; ?>
              </ul>
            </section>
          <?php endforeach; ?>
        </div>
        <p><a class="btn btn--secondary" href="/techkids/courses"><?= e(t("$h.courses.dialog_library")) ?></a></p>
      </dialog>
    <?php endif; ?>
  </div>
</section>

<section class="section section--alt" id="whats-next" aria-labelledby="h-next">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="eyebrow"><?= e(t("$h.next.eyebrow")) ?></p>
      <h2 id="h-next"><?= e(t("$h.next.title")) ?></h2>
      <p class="lead"><?= e(t("$h.next.lead")) ?></p>
    </div>
    <ul class="next-grid">
      <?php foreach (t_list("$h.next.items") as $item): $m = site_module($item['code']); $name = t('common.modules.' . $item['code'] . '.name'); ?>
        <li class="next-card next-card--<?= e($m['color']) ?>">
          <span class="next-card__ribbon"><?= e(t("$h.next.ribbon", ['when' => t('marketing.' . $item['code'] . '.when')])) ?></span>
          <span class="module-dot module-dot--<?= e($m['color']) ?>" aria-hidden="true"><?= e($m['icon']) ?></span>
          <h3><?= e($name) ?></h3>
          <p><?= e($item['text']) ?></p>
          <a class="card__link" href="/products#<?= e($item['code']) ?>"><?= e(t("$h.next.learn")) ?><span class="visually-hidden">: <?= e($name) ?></span> <span aria-hidden="true">→</span></a>
        </li>
      <?php endforeach; ?>
      <li class="next-card next-card--waitlist">
        <span class="next-card__icon" aria-hidden="true"><?= icon('bell') ?></span>
        <h3><?= e(t("$h.next.waitlist_title")) ?></h3>
        <p><?= e(t("$h.next.waitlist_text")) ?></p>
        <a class="btn btn--light" href="/contact?topic=waitlist"><?= e(t("$h.next.waitlist_cta")) ?></a>
      </li>
    </ul>
  </div>
</section>

<section class="section" id="pricing" aria-labelledby="h-pricing">
  <div class="container">
    <div class="section-head section-head--center">
      <p class="eyebrow"><?= e(t("$h.pricing.eyebrow")) ?></p>
      <h2 id="h-pricing"><?= e(t("$h.pricing.title")) ?></h2>
      <p class="lead"><?= e(t("$h.pricing.lead")) ?></p>
    </div>

    <form class="finder" method="get" action="/techkids/courses" aria-labelledby="h-finder">
      <div class="finder__intro">
        <h3 id="h-finder"><?= icon('search') ?><?= e(t("$h.pricing.finder_title")) ?></h3>
        <p><?= e(t("$h.pricing.finder_lead")) ?></p>
      </div>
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
      <button class="btn btn--primary" type="submit"><?= e(t("$h.pricing.finder_submit")) ?></button>
    </form>

    <div class="tenure-toggle tenure-toggle--center" data-tenure-toggle role="group" aria-label="<?= e(t('marketing.pricing.tenure.label')) ?>" hidden>
      <button type="button" data-tenure="3" aria-pressed="true"><?= e(t('marketing.pricing.tenure.three')) ?></button>
      <button type="button" data-tenure="6" aria-pressed="false"><?= e(t('marketing.pricing.tenure.six')) ?></button>
      <button type="button" data-tenure="12" aria-pressed="false"><?= e(t('marketing.pricing.tenure.twelve')) ?></button>
    </div>
    <div class="price-grid price-grid--home">
      <?php $free = t_list('marketing.pricing.plans')['plan.free'] ?? []; ?>
      <article class="price-card">
        <h3 class="price-card__name"><?= e(t('common.tiers.free')) ?></h3>
        <p class="price-card__tagline muted"><?= e($free['tagline'] ?? '') ?></p>
        <p class="price-card__price"><?= e(t("$h.pricing.free_price")) ?> <span><?= e(t("$h.pricing.free_period")) ?></span></p>
        <?php view('partials/checklist', ['items' => $free['features'] ?? []]); ?>
        <a class="btn btn--secondary btn--block" href="<?= e($ctaUrl) ?>"><?= e(t($signupOpen ? "$h.pricing.free_cta" : "$h.hero.waitlist")) ?></a>
      </article>
      <?php foreach (['pro', 'elite', 'genius'] as $tier): if (isset($plans[$tier])) { view('partials/price-card', ['plan' => $plans[$tier], 'featured' => $tier === 'pro']); } endforeach; ?>
    </div>
    <p class="center"><a class="card__link" href="/pricing"><?= e(t("$h.pricing.all")) ?> <span aria-hidden="true">→</span></a></p>
  </div>
</section>

<section class="section home-trust" aria-labelledby="h-faq">
  <div class="container home-trust__grid">
    <div class="promises">
      <h2><?= e(t("$h.promises.title")) ?></h2>
      <ul>
        <?php foreach (t_list("$h.promises.items") as $p): ?><li><span class="promises__icon" aria-hidden="true"><?= icon($p['icon']) ?></span><span><strong><?= e($p['title']) ?></strong><?= e($p['text']) ?></span></li><?php endforeach; ?>
      </ul>
    </div>
    <div>
      <h2 id="h-faq"><?= e(t("$h.faq_title")) ?></h2>
      <?php view('partials/faq', ['items' => t_list("$h.faq")]); ?>
    </div>
  </div>
</section>

<section class="ecosystem" aria-labelledby="h-why">
  <div class="container ecosystem__inner">
    <div>
      <h2 id="h-why"><?= e(t("$h.why.title")) ?></h2>
      <p><?= e(t("$h.why.text")) ?></p>
    </div>
    <ul class="ecosystem__chips">
      <?php foreach (['studymate' => '/studymate', 'techkids' => '/techkids', 'roadmap' => '/products'] as $key => $url): ?><li><a href="<?= e($url) ?>"><?= e(t("$h.why.links.$key")) ?> <span aria-hidden="true">→</span></a></li><?php endforeach; ?>
    </ul>
  </div>
</section>

<section class="section" aria-labelledby="h-audiences">
  <div class="container">
    <h2 id="h-audiences" class="center"><?= e(t("$h.audiences.title")) ?></h2>
    <ul class="audience-grid">
      <?php foreach (t_list("$h.audiences.items") as $a): ?>
        <li class="audience-card"><span class="audience-card__icon" aria-hidden="true"><?= icon($a['icon']) ?></span><h3><?= e($a['title']) ?></h3><p><?= e($a['text']) ?></p><a class="card__link" href="<?= e($a['url']) ?>"><?= e($a['cta']) ?> <span aria-hidden="true">→</span></a></li>
      <?php endforeach; ?>
    </ul>
  </div>
</section>

<?php view('partials/cta', ['title' => t("$h.cta_title"), 'text' => t("$h.cta_text")]);
});
