<?php
/**
 * Q-fit media card (/q-fit-academy, left column): tabs for Photos (PL-084: a classic gallery of the top 6 photos — a
 * large stage with tag, caption and "n / 6", and a numbered thumbnail strip; a thumbnail shows that photo on the stage,
 * the stage opens the viewer with previous/next — qfit-media.js; without JavaScript each links to the image file),
 * and the media centre: Facebook (the page, what is posted, its albums) and YouTube (what is posted, video thumbnails
 * that open on YouTube; no embedded player). The tabs are radio buttons, so they work without
 * JavaScript. Ends with the "More" button to /q-fit-academy/media.
 * PL-085: on /q-fit-academy it is the full-width Media centre ($wide): the stage beside a 2-column thumbnail grid, and
 * the "More photos and videos" button to /q-fit-academy/media.
 * Vars: $media (qfit_media()), $photoLimit? (default 6), $wide? (default false)
 */
declare(strict_types=1);
$m = 'marketing.qfit.media';
$photos = array_slice($media['photos'], 0, $photoLimit ?? 6);
$newTab = ' target="_blank" rel="noopener noreferrer"';
?>
<?php $wide = (bool) ($wide ?? false); ?>
<article class="qfit-panel qfit-panel--media<?= $wide ? ' qfit-panel--wide' : '' ?>" aria-labelledby="h-qfit-media">
  <header class="qfit-panel__head">
    <p class="qfit-panel__eyebrow"><?= icon('video') ?><?= e(t($wide ? "$m.centre_eyebrow" : "$m.eyebrow")) ?></p>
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
      <?php $first = $photos[0] ?? null; $tags = (array) t_list("$m.filters"); $n = count($photos); ?>
      <div class="qfit-show" data-qfit-show>
        <?php if ($first !== null): ?>
        <figure class="qfit-show__stage">
          <a class="qfit-show__link" href="<?= e($first['src']) ?>" data-show-open><img class="qfit-show__img" src="<?= e($first['src']) ?>" width="900" height="675" alt="<?= e($first['alt']) ?>" decoding="async"></a>
          <figcaption class="qfit-show__cap"><span class="qfit-photo__tag" data-show-tag><?= e($tags[$first['tag']] ?? $first['tag']) ?></span><span class="qfit-show__text" data-show-text><?= e($first['alt']) ?></span><span class="qfit-show__count" data-show-count>1 / <?= $n ?></span></figcaption>
        </figure>
        <?php endif; ?>
        <ul class="qfit-gallery qfit-gallery--card" data-lightbox aria-label="<?= e(t("$m.top_photos", ['n' => (string) $n])) ?>">
          <?php foreach ($photos as $i => $p): ?>
            <li class="qfit-photo" data-tag="<?= e($p['tag']) ?>"><a class="qfit-photo__link" href="<?= e($p['src']) ?>" data-caption="<?= e($p['alt']) ?>" data-tag-label="<?= e($tags[$p['tag']] ?? $p['tag']) ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?>><img src="<?= e($p['src']) ?>" width="900" height="675" alt="<?= e($p['alt']) ?>" loading="lazy" decoding="async"><span class="qfit-photo__num" aria-hidden="true"><?= $i + 1 ?></span></a></li>
          <?php endforeach; ?>
        </ul>
      </div>
      <p class="qfit-sample"><?= icon('info') ?><?= e(t("$m.sample")) ?></p>
    </div>
    <div class="qfit-tabs__panel qfit-tabs__panel--facebook">
      <div class="qfit-centre qfit-centre--facebook">
        <div class="qfit-centre__banner"><span class="qfit-social__icon" aria-hidden="true"><?= icon('facebook') ?></span><div><h3><?= e(t("$m.facebook_title")) ?></h3><p><?= e(t("$m.facebook_text")) ?></p></div></div>
        <ul class="qfit-centre__chips"><?php foreach ((array) t_list("$m.facebook_chips") as $chip): ?><li><?= e($chip) ?></li><?php endforeach; ?></ul>
        <?php if ($media['facebook_albums'] !== []): ?>
          <ul class="qfit-albums"><?php foreach ($media['facebook_albums'] as $a): ?><li><a href="<?= e($a['url']) ?>"<?= $newTab ?>><?= icon('folder') ?><?= e($a['title']) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a></li><?php endforeach; ?></ul>
        <?php else: ?>
          <p class="qfit-centre__empty"><?= icon('folder') ?><?= e(t("$m.page.albums_empty")) ?></p>
        <?php endif; ?>
        <a class="btn btn--facebook" href="<?= e($media['facebook_url']) ?>"<?= $newTab ?>><?= icon('facebook') ?> <?= e(t("$m.facebook_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a>
      </div>
    </div>
    <div class="qfit-tabs__panel qfit-tabs__panel--youtube">
      <div class="qfit-centre qfit-centre--youtube">
        <div class="qfit-centre__banner"><span class="qfit-social__icon" aria-hidden="true"><?= icon('play') ?></span><div><h3><?= e(t("$m.youtube_title")) ?></h3><p><?= e(t("$m.youtube_text")) ?></p></div></div>
        <ul class="qfit-centre__chips"><?php foreach ((array) t_list("$m.youtube_chips") as $chip): ?><li><?= e($chip) ?></li><?php endforeach; ?></ul>
        <?php if ($media['videos'] !== []): ?>
          <ul class="qfit-videos">
            <?php foreach (array_slice($media['videos'], 0, 4) as $i => $v): ?>
              <li><a class="qfit-video" href="<?= e($v['url']) ?>"<?= $newTab ?>><img src="<?= e($v['thumb']) ?>" width="480" height="360" alt="" loading="lazy" referrerpolicy="no-referrer"><span class="qfit-video__play" aria-hidden="true"><?= icon('play') ?></span><span class="visually-hidden"><?= e(t("$m.video", ['n' => (string) ($i + 1)])) ?> — <?= e(t("$m.watch")) ?> <?= e(t("$m.opens_new")) ?></span></a></li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="qfit-centre__empty"><?= icon('video') ?><?= e(t("$m.youtube_empty")) ?></p>
        <?php endif; ?>
        <a class="btn btn--youtube" href="<?= e($media['youtube_url']) ?>"<?= $newTab ?>><?= icon('play') ?> <?= e(t("$m.youtube_cta")) ?> <span class="visually-hidden"><?= e(t("$m.opens_new")) ?></span></a>
      </div>
    </div>
  </fieldset>
  <a class="btn btn--primary qfit-panel__more" href="/q-fit-academy/media"><?= e(t("$m.more")) ?> <span aria-hidden="true">→</span></a>
</article>
