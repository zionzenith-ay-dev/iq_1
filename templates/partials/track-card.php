<?php
/**
 * A TechKids skill-track card in the same format as the course library cards (partials/course-card.php, PL-069):
 * photo, level badge, title, summary, ages and length, fee, then a link to each course in the track. A track with
 * one course shows that course's summary and fee; with several, the lowest fee as "from"; with none, "Coming soon"
 * and a waitlist link. Every course with a fee has an Add to cart button (PL-074; one button for a one-course track,
 * a small one beside each course otherwise), hidden from children's sessions. Used on /techkids (all 24). Vars: $key, $track (from techkids_tracks()), $bySlug (published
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
$shop = cart_can_shop();
$inCart = array_flip(cart()['courses'] ?? []);
$addForm = static function (array $c, bool $small) use ($inCart): void {
    if (isset($inCart[$c['slug']])) { ?>
      <a class="btn btn--selected btn--sm card__cta" href="/cart"><?= icon('check') ?> <?= $small ? '<span class="visually-hidden">' : '' ?><?= e(t('marketing.cart.buy.in_cart')) ?><?= $small ? ' — ' . e($c['title']) . '</span>' : '' ?></a>
    <?php return; } ?>
    <form class="card__cta" method="post" action="/handlers/cart"><?= csrf_field() ?>
      <input type="hidden" name="action" value="add"><input type="hidden" name="course" value="<?= e($c['slug']) ?>"><input type="hidden" name="return" value="/techkids#track-<?= e(preg_replace('/[^a-z0-9-]/', '', strtolower((string) $c['track_key']))) ?>">
      <button class="btn btn--primary btn--sm<?= $small ? ' btn--icon' : '' ?>" type="submit"<?= $small ? ' title="' . e(t('marketing.cart.buy.add')) . '"' : '' ?>><?= icon('cart') ?> <?= $small ? '<span class="visually-hidden">' . e(t('marketing.cart.buy.add')) . ' — ' . e($c['title']) . '</span>' : e(t('marketing.cart.buy.add')) . '<span class="visually-hidden"> — ' . e($c['title']) . '</span>' ?></button>
    </form>
<?php };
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
    <?php if ($fees !== []): ?><div class="card__buy"><p class="card__fee"><?php if (count($fees) > 1): ?><span class="muted"><?= e(t("$k.from")) ?></span> <?php endif; ?><strong><?= money_html(min($fees)) ?></strong> <span class="muted"><?= e(t('marketing.techkids.fee_note')) ?></span></p>
      <?php if ($shop && $one !== null && (int) ($one['fee_minor'] ?? 0) > 0) { $addForm($one + ['track_key' => $key], false); } ?></div><?php endif; ?>
    <?php if ($one === null): ?>
      <span class="visually-hidden"><?= e(t("$k.courses_label")) ?>:</span>
      <ul class="card__links">
        <?php foreach ($list as $c): ?><li><a href="/techkids/course?slug=<?= e(rawurlencode($c['slug'])) ?>"><?= e($c['title']) ?> <span aria-hidden="true">→</span></a><?php if ($shop && (int) ($c['fee_minor'] ?? 0) > 0) { $addForm($c + ['track_key' => $key], true); } ?></li><?php endforeach; ?>
      </ul>
    <?php endif; ?>
  <?php elseif ($coming): ?>
    <a class="card__link" href="/contact?topic=waitlist"><?= e(t("$k.coming_cta")) ?><span class="visually-hidden">: <?= e($title) ?></span> <span aria-hidden="true">→</span></a>
  <?php endif; ?>
</li>
