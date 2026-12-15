<?php
/**
 * Testimonials from parents and students (PL-069, first on /ednet). Copy: $k.items (group parents|students, quote,
 * who, where). Honesty policy: until real, consented feedback from pilot families exists, every card carries a
 * "Sample" label and the section says so. Vars: $k (lang prefix, e.g. marketing.ednet.hub.testimonials).
 */
declare(strict_types=1);
$items = t_list("$k.items");
$groups = ['parents' => 'users', 'students' => 'award'];
?>
<section class="section testimonials" aria-labelledby="h-testimonials"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-testimonials"><?= e(t("$k.title")) ?></h2>
    <p class="lead"><?= e(t("$k.lead")) ?></p>
  </div>
  <?php foreach ($groups as $g => $ico): $list = array_values(array_filter($items, fn ($i) => $i['group'] === $g)); if ($list === []) { continue; } ?>
  <h3 class="testimonials__group"><?= icon($ico) ?> <?= e(t("$k.$g")) ?></h3>
  <ul class="testimonials__grid">
    <?php foreach ($list as $i): ?>
    <li class="testimonial testimonial--<?= e($g) ?>">
      <span class="testimonial__sample"><?= e(t("$k.sample")) ?></span>
      <span class="testimonial__mark" aria-hidden="true">“</span>
      <blockquote class="testimonial__quote"><p><?= e($i['quote']) ?></p></blockquote>
      <p class="testimonial__who"><span class="testimonial__avatar" aria-hidden="true"><?= icon($g === 'parents' ? 'user' : 'star') ?></span>
        <span><strong><?= e($i['who']) ?></strong><small><?= e($i['where']) ?></small></span></p>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
  <p class="testimonials__note"><?= icon('info') ?> <?= e(t("$k.note")) ?></p>
  <p class="testimonials__cta"><a class="btn btn--secondary" href="<?= e(t("$k.share_href")) ?>"><?= e(t("$k.share")) ?></a></p>
</div></section>
