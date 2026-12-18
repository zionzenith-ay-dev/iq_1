<?php
/** IQSkool — tutor reviews (/tutor/reviews): average rating, distribution and comments from families. Roles: tutor · Step 4.x */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/tutor/reviews', function (array $user): void {
    $r = tutoring_reviews($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('tutoring.reviews_title')) ?></h2><p class="muted"><?= e(t('tutoring.reviews_lead')) ?></p>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('tutoring.average')) ?></p><p class="stat__value"><?= e($r['average'] === null ? '—' : $r['average'] . ' / 5') ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('tutoring.reviews_n')) ?></p><p class="stat__value"><?= e($r['count']) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('tutoring.completed_n')) ?></p><p class="stat__value"><?= e($r['completed']) ?></p></div>
    </div>
    <?php if ($r['count'] > 0): ?><div class="report__block"><?= svg_hbar_chart(array_map(fn ($n) => [t('tutoring.stars', ['n' => $n]), 100 * $r['distribution'][$n] / $r['count']], [5, 4, 3, 2, 1]), t('tutoring.reviews_title')) ?></div><?php endif; ?>
  </section>
  <section class="panel"><?php if ($r['reviews'] === []): ?><p class="muted"><?= e(t('tutoring.no_reviews')) ?></p><?php else: ?><ul class="list-plain">
    <?php foreach ($r['reviews'] as $s): ?><li class="row-card row-card--block"><p><span class="stars" aria-label="<?= e(t('tutoring.stars', ['n' => $s['rating']])) ?>"><?= e(str_repeat('★', (int) $s['rating']) . str_repeat('☆', 5 - (int) $s['rating'])) ?></span>
      · <?= e(tutoring_local($s['starts_at'], 'j M Y')) ?> · <?= e(strtok((string) $s['learner_name'], ' ')) ?> · <?= e($s['topic']) ?></p><?php if ($s['review']): ?><p><?= e($s['review']) ?></p><?php endif; ?></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php });
