<?php
/**
 * MindGames "What you get" (PL-069): one premium card per game (Chess, Qcrabble, IQ Ninja, League), each with what you
 * get, the skills it builds and its own play link, then the IQSkool Olympiad as a wide flagship card: text in one half,
 * a photo in the other (PL-074; stacked on phones). Play links go to
 * /play/…; signed-out visitors sign in first and come back to the game. Copy: marketing.mindgames.games ($k).
 */
declare(strict_types=1);
$g = trans_raw("$k.games");
$f = $g['flagship']; ?>
<section class="section game-picks" id="what-you-get"><div class="container">
  <?php view('partials/section-head', ['title' => t('marketing.module.features_title'), 'intro' => $g['lead']]); ?>
  <ul class="game-picks__grid">
    <?php foreach ($g['items'] as $it): ?>
      <li class="game-pick game-pick--<?= e($it['key']) ?>">
        <div class="game-pick__head">
          <span class="game-pick__icon" aria-hidden="true"><?= icon($it['icon']) ?></span>
          <p class="game-pick__game"><?= e($it['game']) ?></p>
        </div>
        <h3 class="game-pick__title"><?= e($it['title']) ?></h3>
        <p class="game-pick__text"><?= e($it['text']) ?></p>
        <ul class="game-pick__points"><?php foreach ($it['points'] as $pt): ?><li><?= icon('check') ?><span><?= e($pt) ?></span></li><?php endforeach; ?></ul>
        <p class="game-pick__skills"><span><?= e($g['builds']) ?>:</span> <?php foreach ($it['skills'] as $sk): ?><span class="game-pick__skill"><?= e($sk) ?></span> <?php endforeach; ?></p>
        <a class="btn btn--primary game-pick__cta" href="<?= e($it['href']) ?>"><?= icon('play') ?><?= e($it['cta']) ?></a>
      </li>
    <?php endforeach; ?>
    <li class="card feature-special game-pick--flagship">
      <span class="feature-special__glow" aria-hidden="true"></span>
      <div class="game-flagship__body">
        <p class="feature-special__badge"><?= icon('star') ?><?= e($f['badge']) ?></p>
        <div class="feature-special__head">
          <span class="feature-special__icon" aria-hidden="true"><?= icon($f['icon']) ?></span>
          <h3 class="card__title"><?= e($f['title']) ?></h3>
        </div>
        <p><?= e($f['text']) ?></p>
        <ul class="feature-special__points"><?php foreach ($f['points'] as $pt): ?><li><?= icon('check') ?><?= e($pt) ?></li><?php endforeach; ?></ul>
        <a class="btn btn--gold" href="<?= e($f['href']) ?>"><?= e($f['cta']) ?> <span aria-hidden="true">→</span></a>
      </div>
      <div class="game-flagship__media"><?php view('partials/photo', page_photo('olympiad', $f['photo'], true, 'game-flagship__img')); ?></div>
    </li>
  </ul>
</div></section>
