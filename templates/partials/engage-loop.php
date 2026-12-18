<?php
/** "Why they come back" band: four habit-forming features in a loop. Vars: $c (copy prefix, e.g. marketing.studymate.engage) */
declare(strict_types=1);
$id = 'h-loop-' . substr(md5($c), 0, 6);
?>
<section class="section engage-loop" aria-labelledby="<?= e($id) ?>"><div class="container">
  <div class="section-head section-head--center"><h2 id="<?= e($id) ?>"><?= e(t("$c.loop_title")) ?></h2><p class="lead"><?= e(t("$c.loop_lead")) ?></p></div>
  <ol class="engage-loop__list">
    <?php foreach (t_list("$c.loop") as $item): ?>
      <li class="engage-loop__item"><span class="engage-loop__icon" aria-hidden="true"><?= icon($item['icon']) ?></span><h3><?= e($item['title']) ?></h3><p><?= e($item['text']) ?></p></li>
    <?php endforeach; ?>
  </ol>
</div></section>
