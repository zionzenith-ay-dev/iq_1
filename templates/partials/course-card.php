<?php /** TechKids course card with its photo (falls back to an illustration) and its own fee. Vars: $course (fee_minor from techkids_courses()) */ declare(strict_types=1); ?>
<a class="card card--course" href="/techkids/course?slug=<?= e(rawurlencode($course['slug'])) ?>">
  <span class="card__media"><?php view('partials/photo', techkids_course_image($course['slug']) + ['alt' => '']); ?></span>
  <span class="badge badge--<?= e($course['tier']) ?>"><?= e(t('common.tiers.' . $course['tier'])) ?></span>
  <h3 class="card__title"><?= e($course['title']) ?></h3>
  <p><?= e($course['summary']) ?></p>
  <p class="card__meta muted"><?= e(t('common.ages', ['min' => $course['min_age'], 'max' => $course['max_age']])) ?><?php if ($course['duration_weeks']): ?> · <?= e(t('marketing.course.weeks', ['n' => $course['duration_weeks']])) ?><?php endif; ?></p>
  <?php if (($fee = techkids_fee_label($course['fee_minor'] ?? null)) !== ''): ?><p class="card__fee"><strong><?= money_html((int) $course['fee_minor']) ?></strong> <span class="muted"><?= e(t('marketing.techkids.fee_note')) ?></span></p><?php endif; ?>
</a>
