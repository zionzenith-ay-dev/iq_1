<?php
/**
 * Q-fit media card (/q-fit-academy, left column): tabs for Photos (the local sample library; each photo opens larger in
 * a viewer — qfit-media.js — or as the image file without JavaScript), Facebook (the page and its albums) and YouTube
 * (video thumbnails that open on YouTube; no embedded player). The tabs are radio buttons, so they work without
 * JavaScript. Ends with the "More" button to /q-fit-academy/media.
 * Vars: $media (qfit_media()), $photoLimit? (default 6)
 */
declare(strict_types=1);
$m = 'marketing.qfit.media';
$photos = array_slice($media['photos'], 0, $photoLimit ?? 6);
$newTab = ' target="_blank" rel="noopener noreferrer"';
?>
<article class="qfit-panel qfit-panel--media" aria-labelledby="h-qfit-media">
  <header class="qfit-panel__head">
    <p class="qfit-panel__eyebrow"><?= icon('video') ?><?= e(t("$m.eyebrow")) ?></p>
    <h2 id="h-qfit-media"><?= e(t("$m.title")) ?></h2>
    <p><?= e(t("$m.text")) ?></p>
  </header>
  <fieldset class="qfit-tabs">
    <legend class="visually-hidden"><?= e(t("$m.label")) ?></legend>
    <?php foreach (t_list("$m.tabs") as $key => $label): ?>
      <input class="qfit-tabs__input" type="radio" name="qfit-media" id="qfit-media-<?= e($key) ?>" value="<?= e($key) ?>"<?= $key === 'photos' ? ' checked' : '' ?>>
    <?php endforeach; ?>
    <div class="qfit-tabs__list">
      <?php foreach (t_list("$m.tabs") as $key => $label): ?>
        <label class="qfit-tabs__tab qfit-tabs__tab--<?= e($key) ?>" for="qfit-media-<?= e($key) ?>"><?= icon(['photos' => 'grid', 'facebook' => 'facebook', 'youtube' => 'play'][$key]) ?><?= e($label) ?></label>
      <?php endforeach; ?>
    </div>
    <hr class="tabs-rule">
    <div class="qfit-tabs__panel qfit-tabs__panel--photos">
      <ul class="qfit-gallery qfit-gallery--card" data-lightbox>
        <?php foreach ($photos as $p): ?>
          <li class="qfit-photo" data-tag="<?= e($p['tag']) ?>"><a class="qfit-photo__link" href="<?= e($p['src']) ?>" data-caption="<?= e($p['alt']) ?>"><img src="<?= e($p['src']) ?>" width="900" height="675" alt="<?= e($p['alt']) ?>" loading="lazy" decoding="async"></a></li>
        <?php endforeach; ?>
      </ul>
      <p class="qfit-sample"><?= icon('info') ?><?= e(t("$m.sample")) ?></p>
    </div>
    <div class="qfit-tabs__panel qfit-tabs__panel--facebook">
      <div class="qfit-social qfit-social--facebook">
        <span class="qfit-social__icon" aria-hidden="true"><?= icon('facebook') ?></span>
        <p><?= e(t("$m.facebook_text")) ?></p>
        <?php if ($media['facebook_albums'] !== []): ?>
          <ul class="qfit-albums"><?php foreach ($media['facebook_albums'] as $a): ?><li><a href="<?= e($a['url']) ?>"<?= $newTab ?>><?= icon('folder') ?><?= e($a['title']) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <a class="btn btn--facebook" href="<?= e($media['facebook_url']) ?>"<?= $newTab ?>><?= e(t("$m.facebook_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a>
      </div>
    </div>
    <div class="qfit-tabs__panel qfit-tabs__panel--youtube">
      <?php if ($media['videos'] !== []): ?>
        <ul class="qfit-videos">
          <?php foreach (array_slice($media['videos'], 0, 4) as $i => $v): ?>
            <li><a class="qfit-video" href="<?= e($v['url']) ?>"<?= $newTab ?>><img src="<?= e($v['thumb']) ?>" width="480" height="360" alt="" loading="lazy" referrerpolicy="no-referrer"><span class="qfit-video__play" aria-hidden="true"><?= icon('play') ?></span><span class="visually-hidden"><?= e(t("$m.video", ['n' => (string) ($i + 1)])) ?> — <?= e(t("$m.watch")) ?> <?= e(t("$m.opens_new")) ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div class="qfit-social qfit-social--youtube">
        <span class="qfit-social__icon" aria-hidden="true"><?= icon('play') ?></span>
        <p><?= e(t("$m.youtube_text")) ?><?= $media['videos'] === [] ? ' ' . e(t("$m.youtube_empty")) : '' ?></p>
        <a class="btn btn--youtube" href="<?= e($media['youtube_url']) ?>"<?= $newTab ?>><?= e(t("$m.youtube_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a>
      </div>
    </div>
  </fieldset>
  <a class="btn btn--primary qfit-panel__more" href="/q-fit-academy/media"><?= e(t("$m.more")) ?> <span aria-hidden="true">→</span></a>
</article>
