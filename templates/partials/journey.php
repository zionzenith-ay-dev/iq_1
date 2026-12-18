<?php
/** "From first visit to every day" timeline: what happens on day 1, week 1, month 1 and term 1. Vars: $c (copy prefix, e.g. marketing.studymate.engage) */
declare(strict_types=1);
$id = 'h-journey-' . substr(md5($c), 0, 6);
?>
<section class="section journey" aria-labelledby="<?= e($id) ?>"><div class="container">
  <div class="section-head section-head--center"><h2 id="<?= e($id) ?>"><?= e(t("$c.journey_title")) ?></h2></div>
  <ol class="journey__list">
    <?php foreach (t_list("$c.journey") as $step): ?>
      <li class="journey__step"><span class="journey__when"><?= e($step['when']) ?></span><h3><?= e($step['title']) ?></h3><p><?= e($step['text']) ?></p></li>
    <?php endforeach; ?>
  </ol>
</div></section>
