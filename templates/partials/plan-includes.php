<?php
/**
 * "Price and access" panel for a StudyMate subject or TechKids course.
 * Vars: $tier (lowest plan that opens everything: pro|elite|genius), $kind ('subject'|'course'), $upgrade (checkout URL or null),
 *       $included (bool: the learner's plan already opens it), $coming (list of what arrives later)
 */
declare(strict_types=1);
$tiers = array_slice(['pro', 'elite', 'genius'], array_search($tier, ['pro', 'elite', 'genius'], true) ?: 0);
?>
<section class="panel"><h2 class="panel__title"><?= e(t('learner.price_title')) ?></h2>
  <ul class="feature-list">
    <li class="feature-list__item"><?= icon('gift') ?><span><strong><?= e(t('learner.price_free')) ?></strong> <?= e(t('learner.price_free_' . $kind)) ?></span></li>
    <?php foreach ($tiers as $tr): $p = plan_price_summary($tr); if ($p === null) { continue; } ?>
      <li class="feature-list__item"><?= icon('star') ?><span><strong><?= e($p['name']) ?></strong> — <?= t_money('learner.price_monthly', ['amount' => (int) $p['monthly']]) ?>
        <small class="muted"><?= implode(' · ', array_map(fn ($m, $a) => t_money('learner.price_term', ['amount' => (int) $a], ['n' => $m]), array_keys($p['terms']), $p['terms'])) ?></small>
        <br><small><?= e(t('learner.price_opens_' . $kind)) ?></small></span></li>
    <?php endforeach; ?>
    <?php if ($tier === 'pro'): ?><li class="feature-list__item"><?= icon('users') ?><span><?= money_text(t('learner.price_family')) ?></span></li><?php endif; ?>
  </ul>
  <?php if ($included): ?><p class="alert alert--success"><?= e(t('learner.included')) ?></p>
  <?php elseif ($upgrade): ?><p><a class="btn btn--primary" href="<?= e($upgrade) ?>"><?= e(t('learner.upgrade')) ?></a></p>
  <?php else: ?><p class="field__hint"><?= e(t('learner.upgrade_child')) ?></p><?php endif; ?>
  <?php if (!empty($coming)): ?><h3><?= e(t('learner.coming_later')) ?></h3>
    <ul class="list-plain"><?php foreach ($coming as $c): ?><li class="row-card"><span><?= icon('clock') ?> <?= e($c) ?></span><span class="chip chip--draw"><?= e(t('learner.topic_soon')) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
</section>
