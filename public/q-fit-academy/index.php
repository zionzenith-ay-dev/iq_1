<?php
/**
 * IQSkool — Q-fit Academy (/q-fit-academy): the chess and taekwondo club for kids, from zero to hero (coming soon).
 * Hero with photo and badges, why the two together, the two tracks (chess levels Pawn → King, taekwondo belts White →
 * Black) with photos, the media card (photos, Facebook, YouTube; "More" opens /q-fit-academy/media) beside the Event Hub
 * (upcoming events, links to all events and the archive), the two club locations (Akobo and UI) with registration
 * buttons (/q-fit-academy/register), how it will work, who it is for, the "every hero started at zero" band, a link to
 * its questions on /faq and the call to action. Linked from the header belt icon and the footer (Products).
 * Roles: public · Copy: lang/en/marketing.php (qfit) · Photos: config/page_photos.php (qfit-*)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

public_page(['key' => 'qfit', 'title' => t('marketing.qfit.meta.title'), 'description' => t('marketing.qfit.meta.description'), 'js' => ['qfit-media']], function (): void {
    $k = 'marketing.qfit'; ?>
<section class="hero hero--qfit">
  <div class="container hero-split">
    <div class="hero-split__text">
      <p class="eyebrow eyebrow--pill"><?= icon('belt') ?> <?= e(t("$k.eyebrow")) ?></p>
      <h1><?= e(t("$k.title")) ?></h1>
      <p class="lead"><?= e(t("$k.lead")) ?></p>
      <div class="hero__actions">
        <a class="btn btn--primary btn--lg" href="/q-fit-academy/register"><?= e(t("$k.register_cta")) ?></a>
        <a class="btn btn--secondary btn--lg" href="/mindgames"><?= e(t("$k.secondary")) ?></a>
      </div>
      <ul class="hero-badges"><?php foreach (t_list("$k.badges") as $b): ?><li><?= icon('check') ?><?= e($b) ?></li><?php endforeach; ?></ul>
    </div>
    <div class="hero-split__media">
      <?php view('partials/photo', page_photo('qfit-hero', t("$k.photo_hero"), false, 'hero-split__photo')); ?>
      <div class="qfit-hero__belts" aria-hidden="true"><?php foreach (t_list("$k.taekwondo.belts") as $b): ?><span class="belt belt--<?= e($b['colour']) ?>"></span><?php endforeach; ?></div>
    </div>
  </div>
</section>

<section class="section" aria-labelledby="h-qfit-why"><div class="container qfit-why">
  <div>
    <h2 id="h-qfit-why"><?= e(t("$k.why_title")) ?></h2>
    <p class="lead"><?= e(t("$k.why_text")) ?></p>
    <?php view('partials/checklist', ['items' => t_list("$k.why_points")]); ?>
  </div>
  <div class="qfit-why__photo"><?php view('partials/photo', page_photo('qfit-active', t("$k.photo_active"), true, 'rounded-photo')); ?></div>
</div></section>

<section class="section section--alt" id="tracks" aria-labelledby="h-qfit-tracks"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-qfit-tracks"><?= e(t("$k.tracks_title")) ?></h2></div>
  <div class="qfit-tracks">
    <article class="qfit-track qfit-track--chess" aria-labelledby="h-track-chess">
      <?php view('partials/photo', page_photo('qfit-chess', t("$k.chess.photo"), true, 'qfit-track__photo')); ?>
      <div class="qfit-track__body">
        <h3 id="h-track-chess"><?= icon('chess') ?> <?= e(t("$k.chess.title")) ?></h3>
        <p><?= e(t("$k.chess.text")) ?></p>
        <ol class="level-ladder">
          <?php foreach (t_list("$k.chess.levels") as $i => $l): ?><li><span class="level-ladder__n"><?= $i + 1 ?></span><span><strong><?= e($l['name']) ?></strong> <?= e($l['text']) ?></span></li><?php endforeach; ?>
        </ol>
      </div>
    </article>
    <article class="qfit-track qfit-track--tkd" aria-labelledby="h-track-tkd">
      <?php view('partials/photo', page_photo('qfit-taekwondo', t("$k.taekwondo.photo"), true, 'qfit-track__photo')); ?>
      <div class="qfit-track__body">
        <h3 id="h-track-tkd"><?= icon('belt') ?> <?= e(t("$k.taekwondo.title")) ?></h3>
        <p><?= e(t("$k.taekwondo.text")) ?></p>
        <ol class="level-ladder level-ladder--belts">
          <?php foreach (t_list("$k.taekwondo.belts") as $b): ?><li><span class="belt belt--<?= e($b['colour']) ?>" aria-hidden="true"></span><span><strong><?= e($b['name']) ?></strong> <?= e($b['text']) ?></span></li><?php endforeach; ?>
        </ol>
      </div>
    </article>
  </div>
</div></section>

<section class="section qfit-media-centre" id="media"><div class="container">
  <?php view('partials/qfit-media', ['media' => qfit_media(), 'wide' => true]); ?>
</div></section>

<section class="section section--tight qfit-events-sec" id="events"><div class="container">
  <article class="qfit-panel qfit-panel--events qfit-panel--wide" aria-labelledby="h-qfit-events">
    <header class="qfit-panel__head">
      <p class="qfit-panel__eyebrow"><?= icon('calendar') ?><?= e(t("$k.events.eyebrow")) ?></p>
      <h2 id="h-qfit-events"><?= e(t("$k.events.title")) ?></h2>
      <p><?= e(t("$k.events.text")) ?></p>
    </header>
    <?php view('partials/qfit-events', ['events' => qf_events_safe('upcoming', 3), 'empty' => t("$k.events.empty")]); ?>
    <div class="qfit-panel__actions">
      <a class="btn btn--primary" href="/q-fit-academy/events"><?= e(t("$k.events.all")) ?> <span aria-hidden="true">→</span></a>
      <a class="btn btn--secondary" href="/q-fit-academy/events?view=archive"><?= icon('folder') ?> <?= e(t("$k.events.archive")) ?></a>
    </div>
  </article>
</div></section>

<section class="section section--alt qfit-locations" aria-labelledby="h-qfit-locations"><div class="container">
  <div class="section-head section-head--center"><h2 id="h-qfit-locations"><?= e(t("$k.locations.title")) ?></h2></div>
  <ul class="qfit-locations__grid">
    <?php foreach (qfit_locations() as $code => $loc): ?>
      <li class="card qfit-location"><span class="qfit-location__icon" aria-hidden="true"><?= icon('pin') ?></span><h3><?= e($loc['name']) ?></h3><p class="qfit-location__area"><?= e($loc['area']) ?></p><p><?= e(t("$k.locations.$code")) ?></p>
        <a class="btn btn--primary" href="/q-fit-academy/register?location=<?= e($code) ?>"><?= e(t("$k.register_cta")) ?> · <?= e($loc['name']) ?></a></li>
    <?php endforeach; ?>
  </ul>
</div></section>

<section class="section"><div class="container grid grid--2">
  <div><?php view('partials/section-head', ['title' => t("$k.how_title")]); view('partials/steps', ['items' => t_list("$k.how")]); ?></div>
  <div><?php view('partials/section-head', ['title' => t("$k.for_title")]); view('partials/checklist', ['items' => t_list("$k.for")]); ?></div>
</div></section>

<section class="section" aria-labelledby="h-qfit-hero"><div class="container qfit-zero">
  <?php view('partials/photo', page_photo('qfit-trophy', t("$k.photo_trophy"), true, 'qfit-zero__photo')); ?>
  <div class="qfit-zero__text">
    <h2 id="h-qfit-hero"><?= e(t("$k.hero_title")) ?></h2>
    <p class="lead"><?= e(t("$k.hero_text")) ?></p>
    <a class="btn btn--light btn--lg" href="/q-fit-academy/register"><?= e(t("$k.register_cta")) ?></a>
  </div>
</div></section>

<section class="section section--tight"><div class="container"><?php view('partials/faq-link', ['topic' => 'qfit']); ?></div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
