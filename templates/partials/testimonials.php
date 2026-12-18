<?php
/**
 * Testimonials from parents and students (PL-069, first on /ednet). The testimonials come from the database
 * (mkt_testimonials, managed at /admin/testimonials, PL-070); headings and notes from $k. Honesty policy: a sample
 * carries a "Sample" label, and the note under the cards shows while any sample is on the page. No testimonials (or
 * no database): the section is left out. Vars: $k (lang prefix, e.g. marketing.ednet.hub.testimonials), $page (e.g. ednet).
 */
declare(strict_types=1);
$items = testimonials_for($page);
if ($items === []) {
    return;
}
$hasSample = array_filter($items, fn ($i) => $i['is_sample'] === 1) !== [];
$groups = ['parents' => 'users', 'students' => 'award'];
?>
<section class="section testimonials" aria-labelledby="h-testimonials"><div class="container">
  <div class="section-head section-head--center">
    <h2 id="h-testimonials"><?= e(t("$k.title")) ?></h2>
    <p class="lead"><?= e(t("$k.lead")) ?></p>
  </div>
  <?php foreach ($groups as $g => $ico): $list = array_values(array_filter($items, fn ($i) => $i['audience'] === $g)); if ($list === []) { continue; } ?>
  <h3 class="testimonials__group"><?= icon($ico) ?> <?= e(t("$k.$g")) ?></h3>
  <ul class="testimonials__grid">
    <?php foreach ($list as $i): ?>
    <li class="testimonial testimonial--<?= e($g) ?>">
      <?php if ($i['is_sample'] === 1): ?><span class="testimonial__sample"><?= e(t("$k.sample")) ?></span><?php endif; ?>
      <span class="testimonial__mark" aria-hidden="true">“</span>
      <blockquote class="testimonial__quote"><p><?= e($i['quote']) ?></p></blockquote>
      <p class="testimonial__who"><span class="testimonial__avatar" aria-hidden="true"><?= icon($g === 'parents' ? 'user' : 'star') ?></span>
        <span><strong><?= e($i['who']) ?></strong><?php if ($i['place'] !== ''): ?><small><?= e($i['place']) ?></small><?php endif; ?></span></p>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php endforeach; ?>
  <?php if ($hasSample): ?><p class="testimonials__note"><?= icon('info') ?> <?= e(t("$k.note")) ?></p><?php endif; ?>
  <p class="testimonials__cta"><a class="btn btn--secondary" href="<?= e(t("$k.share_href")) ?>"><?= e(t("$k.share")) ?></a></p>
</div></section>
