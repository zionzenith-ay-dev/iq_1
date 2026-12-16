<?php
/**
 * A TechKids skill-track card in the same format as the course library cards (partials/course-card.php, PL-069):
 * photo, level badge, title, summary, ages and length, fee, then a link to each course in the track. A track with
 * one course shows that course's summary and fee; with several, the lowest fee as "from"; with none, "Coming soon"
 * and a waitlist link. Used on /techkids (all 24). Vars: $key, $track (from techkids_tracks()), $bySlug (published
 * courses by slug, from techkids_courses()).
 */
declare(strict_types=1);
$k = 'marketing.techkids.tracks';
$title = t("$k.items.$key") ?: $track['title'];
$list = array_values(array_filter(array_map(fn ($s) => $bySlug[$s] ?? null, $track['courses'])));
$tierOrder = array_flip(TECHKIDS_TIERS);
usort($list, fn ($a, $b) => ($tierOrder[$a['tier']] ?? 9) <=> ($tierOrder[$b['tier']] ?? 9));
$one = count($list) === 1 ? $list[0] : null;
$fees = array_values(array_filter(array_map(fn ($c) => isset($c['fee_minor']) ? (int) $c['fee_minor'] : null, $list), fn ($f) => $f !== null && $f > 0));
$minAge = $list !== [] ? min(array_column($list, 'min_age')) : null;
$maxAge = $list !== [] ? max(array_column($list, 'max_age')) : null;
$weeks = array_values(array_filter(array_map(fn ($c) => (int) ($c['duration_weeks'] ?? 0), $list)));
$coming = $track['courses'] === [];   // no course planned yet (not just "the database is down")
?>
<li class="card card--course card--track" id="track-<?= e($key) ?>">
  <span class="card__media">
    <?php view('partials/photo', ['src' => techkids_track_image($key), 'fallback' => '/assets/img/home/techkids.svg', 'alt' => '']); ?>
    <?php if ($coming): ?><span class="card__ribbon"><?= e(t("$k.coming")) ?></span><?php endif; ?>
  </span>
  <?php if ($list !== []): ?>
    <span class="card__badges"><?php $seen = []; foreach ($list as $lc): $lbl = techkids_level_label($lc); if (isset($seen[$lbl])) { continue; } $seen[$lbl] = true; ?><span class="badge badge--<?= e($lc['tier']) ?>"><?= e($lbl) ?></span> <?php endforeach; ?></span>
  <?php elseif ($coming): ?>
    <span class="badge badge--soon"><?= e(t("$k.coming")) ?></span>
  <?php endif; ?>
  <h3 class="card__title"><?php if ($one !== null): ?><a class="card__stretch" href="/techkids/course?slug=<?= e(rawurlencode($one['slug'])) ?>"><?= e($title) ?></a><?php else: ?><?= e($title) ?><?php endif; ?></h3>
  <p><?= e($one !== null ? (string) $one['summary'] : ($list !== [] ? implode(' · ', array_column($list, 'title')) : ($coming ? t("$k.coming_text") : ''))) ?></p>
  <?php if ($list !== []): ?>
    <p class="card__meta muted"><?= e(t('common.ages', ['min' => $minAge, 'max' => $maxAge])) ?><?php if (count($list) > 1): ?> · <?= e(t("$k.n_courses", ['n' => count($list)])) ?><?php endif; ?><?php if ($weeks !== []): ?> · <?= e(t('marketing.course.weeks', ['n' => min($weeks) === max($weeks) ? min($weeks) : min($weeks) . '–' . max($weeks)])) ?><?php endif; ?></p>
    <?php if ($fees !== []): ?><p class="card__fee"><?php if (count($fees) > 1): ?><span class="muted"><?= e(t("$k.from")) ?></span> <?php endif; ?><strong><?= money_html(min($fees)) ?></strong> <span class="muted"><?= e(t('marketing.techkids.fee_note')) ?></span></p><?php endif; ?>
    <?php if ($one === null): ?>
      <span class="visually-hidden"><?= e(t("$k.courses_label")) ?>:</span>
      <ul class="card__links">
        <?php foreach ($list as $c): ?><li><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?> <span aria-hidden="true">→</span></a></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php elseif ($coming): ?>
    <a class="card__link" href="/contact?topic=waitlist"><?= e(t("$k.coming_cta")) ?><span class="visually-hidden">: <?= e($title) ?></span> <span aria-hidden="true">→</span></a>
  <?php endif; ?>
</li>
