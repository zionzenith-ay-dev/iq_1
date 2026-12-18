<?php
/**
 * TechKids course card with its photo (falls back to an illustration), level, ages, length and its own one-off fee.
 * The whole card links to the course page (a stretched title link), and an "Add to cart" button (PL-074) puts the course
 * in the cart and comes back to $return; once it is in the cart the button turns into "In your cart". Children's sessions
 * never see the button (cart_can_shop()). Vars: $course (fee_minor from techkids_courses()), $return? (default /techkids/courses)
 */
declare(strict_types=1);
$url = '/techkids/course?slug=' . rawurlencode($course['slug']);
$hasFee = techkids_fee_label($course['fee_minor'] ?? null) !== '';
$inCart = $hasFee && in_array($course['slug'], cart()['courses'] ?? [], true);
?>
<article class="card card--course card--linked">
  <span class="card__media"><?php view('partials/photo', techkids_course_image($course['slug']) + ['alt' => '']); ?></span>
  <span class="badge badge--<?= e($course['tier']) ?>"><?= e(techkids_level_label($course)) ?></span>
  <h3 class="card__title"><a class="card__link" href="<?= e($url) ?>"><?= e($course['title']) ?></a></h3>
  <p><?= e($course['summary']) ?></p>
  <p class="card__meta muted"><?= e(t('common.ages', ['min' => $course['min_age'], 'max' => $course['max_age']])) ?><?php if ($course['duration_weeks']): ?> · <?= e(t('marketing.course.weeks', ['n' => $course['duration_weeks']])) ?><?php endif; ?></p>
  <?php if ($hasFee): ?>
  <div class="card__buy">
    <p class="card__fee"><strong><?= money_html((int) $course['fee_minor']) ?></strong> <span class="muted"><?= e(t('marketing.techkids.fee_note')) ?></span></p>
    <?php if (cart_can_shop()): ?>
      <?php if ($inCart): ?>
        <a class="btn btn--selected btn--sm card__cta" href="/cart"><?= icon('check') ?> <?= e(t('marketing.cart.buy.in_cart')) ?></a>
      <?php else: ?>
        <form class="card__cta" method="post" action="/handlers/cart"><?= csrf_field() ?>
          <input type="hidden" name="action" value="add"><input type="hidden" name="course" value="<?= e($course['slug']) ?>"><input type="hidden" name="return" value="<?= e($return ?? '/techkids/courses') ?>">
          <button class="btn btn--primary btn--sm" type="submit"><?= icon('cart') ?> <?= e(t('marketing.cart.buy.add')) ?><span class="visually-hidden"> — <?= e($course['title']) ?></span></button>
        </form>
      <?php endif; ?>
    <?php endif; ?>
  </div>
  <?php endif; ?>
</article>
