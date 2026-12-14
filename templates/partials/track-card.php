<?php
/**
 * A TechKids skill-track card: photo, title and the courses that teach it (or "coming soon" with a waitlist link).
 * Used on /techkids (all 24) and the home page (the first 12). Vars: $key, $track (from techkids_tracks()), $bySlug
 * (published courses by slug).
 */
declare(strict_types=1);
$k = 'marketing.techkids.tracks';
$title = t("$k.items.$key") ?: $track['title'];
$list = array_values(array_filter(array_map(fn ($s) => $bySlug[$s] ?? null, $track['courses'])));
?>
<li class="track-card" id="track-<?= e($key) ?>">
  <div class="track-card__media">
    <?php view('partials/photo', ['src' => techkids_track_image($key), 'fallback' => '/assets/img/home/techkids.svg', 'alt' => '']); ?>
    <?php if ($track['courses'] === []): ?><span class="track-card__ribbon"><?= e(t("$k.coming")) ?></span><?php endif; ?>
  </div>
  <div class="track-card__body">
    <h3><?= e($title) ?></h3>
    <?php if ($list !== []): ?>
      <span class="visually-hidden"><?= e(t("$k.courses_label")) ?>:</span>
      <ul class="track-card__courses">
        <?php foreach ($list as $c): ?><li><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?></a> <span class="badge badge--<?= e($c['tier']) ?>"><?= e(t('common.tiers.' . $c['tier'])) ?></span></li><?php endforeach; ?>
      </ul>
    <?php elseif ($track['courses'] === []): ?>
      <a class="card__link" href="/contact?topic=waitlist"><?= e(t("$k.coming_cta")) ?><span class="visually-hidden">: <?= e($title) ?></span> <span aria-hidden="true">→</span></a>
    <?php endif; ?>
  </div>
</li>
