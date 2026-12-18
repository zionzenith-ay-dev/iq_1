<?php
/**
 * IQSkool — Q-fit Academy media (/q-fit-academy/media): the full photo library with filters (All, Chess, Taekwondo,
 * Awards, Club life — radio buttons, CSS filters the grid; each photo opens in the viewer from qfit-media.js), the
 * Facebook page and albums, and the YouTube channel and videos. Photos are labelled as samples until real club photos
 * replace them. Opened by the "More" button on the media card on /q-fit-academy.
 * Roles: public · Settings: config/qfit.php · Copy: lang/en/marketing.php (qfit.media)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$m = 'marketing.qfit.media';
public_page(['key' => 'qfit-media', 'title' => t("$m.page.meta.title"), 'description' => t("$m.page.meta.description"), 'js' => ['qfit-media']], function () use ($m): void {
    $media = qfit_media();
    $newTab = ' target="_blank" rel="noopener noreferrer"';
    $filters = t_list("$m.filters"); ?>
<section class="qfit-subhero"><div class="container">
  <p class="eyebrow"><a href="/q-fit-academy"><?= icon('belt') ?> Q-fit Academy</a> › <?= e(t("$m.tabs.photos")) ?></p>
  <h1><?= e(t("$m.page.title")) ?></h1>
  <p class="lead"><?= e(t("$m.page.lead")) ?></p>
  <p class="qfit-subhero__actions"><a class="btn btn--facebook" href="<?= e($media['facebook_url']) ?>"<?= $newTab ?>><?= icon('facebook') ?> <?= e(t("$m.facebook_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a>
    <a class="btn btn--youtube" href="<?= e($media['youtube_url']) ?>"<?= $newTab ?>><?= icon('play') ?> <?= e(t("$m.youtube_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a></p>
</div></section>

<section class="section" aria-labelledby="h-photos"><div class="container">
  <h2 id="h-photos"><?= e(t("$m.page.photos_title")) ?></h2>
  <p class="qfit-sample"><?= icon('info') ?><?= e(t("$m.sample")) ?></p>
  <fieldset class="qfit-filter">
    <legend class="visually-hidden"><?= e(t("$m.page.photos_title")) ?></legend>
    <?php foreach ($filters as $key => $label): ?>
      <input class="qfit-filter__input" type="radio" name="qfit-filter" id="qf-<?= e($key) ?>" value="<?= e($key) ?>"<?= $key === 'all' ? ' checked' : '' ?>>
    <?php endforeach; ?>
    <div class="qfit-filter__list">
      <?php foreach ($filters as $key => $label): ?><label class="qfit-filter__chip qfit-filter__chip--<?= e($key) ?>" for="qf-<?= e($key) ?>"><?= e($label) ?></label><?php endforeach; ?>
    </div>
    <ul class="qfit-gallery qfit-gallery--page" data-lightbox>
      <?php foreach ($media['photos'] as $p): ?>
        <li class="qfit-photo" data-tag="<?= e($p['tag']) ?>"><a class="qfit-photo__link" href="<?= e($p['src']) ?>" data-caption="<?= e($p['alt']) ?>"><img src="<?= e($p['src']) ?>" width="900" height="675" alt="<?= e($p['alt']) ?>" loading="lazy" decoding="async"><span class="qfit-photo__tag"><?= e($filters[$p['tag']] ?? $p['tag']) ?></span></a></li>
      <?php endforeach; ?>
    </ul>
  </fieldset>
</div></section>

<section class="section section--alt"><div class="container qfit-hub__grid">
  <article class="qfit-panel" aria-labelledby="h-fb">
    <header class="qfit-panel__head"><p class="qfit-panel__eyebrow"><?= icon('facebook') ?>Facebook</p><h2 id="h-fb"><?= e(t("$m.page.facebook_title")) ?></h2><p><?= e(t("$m.facebook_text")) ?></p></header>
    <?php if ($media['facebook_albums'] === []): ?>
      <p class="qfit-events__empty"><?= icon('folder') ?><?= e(t("$m.page.albums_empty")) ?></p>
    <?php else: ?>
      <ul class="qfit-albums"><?php foreach ($media['facebook_albums'] as $a): ?><li><a href="<?= e($a['url']) ?>"<?= $newTab ?>><?= icon('folder') ?><?= e($a['title']) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a></li><?php endforeach; ?></ul>
    <?php endif; ?>
    <div class="qfit-panel__actions"><a class="btn btn--facebook" href="<?= e($media['facebook_url']) ?>"<?= $newTab ?>><?= e(t("$m.facebook_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a></div>
  </article>
  <article class="qfit-panel" aria-labelledby="h-yt">
    <header class="qfit-panel__head"><p class="qfit-panel__eyebrow"><?= icon('play') ?>YouTube</p><h2 id="h-yt"><?= e(t("$m.page.youtube_title")) ?></h2><p><?= e(t("$m.youtube_text")) ?></p></header>
    <?php if ($media['videos'] === []): ?>
      <p class="qfit-events__empty"><?= icon('video') ?><?= e(t("$m.youtube_empty")) ?></p>
    <?php else: ?>
      <ul class="qfit-videos">
        <?php foreach ($media['videos'] as $i => $v): ?>
          <li><a class="qfit-video" href="<?= e($v['url']) ?>"<?= $newTab ?>><img src="<?= e($v['thumb']) ?>" width="480" height="360" alt="" loading="lazy" referrerpolicy="no-referrer"><span class="qfit-video__play" aria-hidden="true"><?= icon('play') ?></span><span class="visually-hidden"><?= e(t("$m.video", ['n' => (string) ($i + 1)])) ?> — <?= e(t("$m.watch")) ?> <?= e(t("$m.opens_new")) ?></span></a></li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
    <div class="qfit-panel__actions"><a class="btn btn--youtube" href="<?= e($media['youtube_url']) ?>"<?= $newTab ?>><?= e(t("$m.youtube_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a></div>
  </article>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.qfit.hero_title'), 'text' => t('marketing.qfit.hero_text'), 'url' => '/q-fit-academy/register', 'label' => t('marketing.qfit.register_cta')]);
});
