<?php
/**
 * TechKids portfolio cards (PL-085): each item with its kind, date, story, milestones and skills, plus a skills summary.
 * Shared by the learner's portfolio, the parent's child page and the read-only link (/portfolio?t=).
 * Vars: $view (tk_portfolio_view()), $owner? (true: show the learner's remove buttons), $headingLevel? (2|3, default 2)
 */
declare(strict_types=1);
$h = (int) ($headingLevel ?? 2);
$owner = !empty($owner);
$icons = ['project' => 'kanban', 'course' => 'award', 'page' => 'code'];
?>
<div class="tk-pf">
  <div class="tk-pf__items">
    <?php foreach ($view['items'] as $it): $k = (string) $it['kind_label']; ?>
      <article class="tk-pf-card tk-pf-card--<?= e($k) ?>">
        <header class="tk-pf-card__head"><span class="tk-pf-card__icon"><?= icon($icons[$k] ?? 'star') ?></span>
          <div><p class="tk-pf-card__kind"><?= e(t('learner.portfolio_kind_' . $k)) ?> · <?= e(format_date(substr((string) $it['created_at'], 0, 10))) ?></p>
            <h<?= $h + 1 ?> class="tk-pf-card__title"><?= e($it['title']) ?></h<?= $h + 1 ?>>
            <?php if (!empty($it['subtitle'])): ?><p class="tk-pf-card__sub"><?= e($it['subtitle']) ?></p><?php endif; ?></div></header>
        <?php if ($it['story'] !== [] || !empty($it['note'])): ?><div class="tk-pf-card__story"><p class="tk-pf-card__label"><?= e(t('learner.portfolio_story')) ?></p>
          <?php foreach ($it['story'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?><?php if (!empty($it['note'])): ?><p><?= e($it['note']) ?></p><?php endif; ?></div><?php endif; ?>
        <?php if ($it['milestones'] !== []): ?><p class="tk-pf-card__label"><?= e(t('learner.portfolio_milestones')) ?></p>
          <ul class="tk-pf-card__ms"><?php foreach ($it['milestones'] as $m): ?><li><?= icon('check') ?> <?= e($m) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($it['skills'] !== []): ?><ul class="tk-chips"><?php foreach (array_slice($it['skills'], 0, 6) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if ($owner): ?><form class="tk-pf-card__foot" method="post" action="/handlers/portfolio-visibility"><?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($it['kind']) ?>"><input type="hidden" name="ref" value="<?= e($it['ref']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit" name="action" value="remove"><?= e(t('learner.portfolio_remove')) ?></button></form><?php endif; ?>
      </article>
    <?php endforeach; ?>
  </div>
  <aside class="tk-pf__skills" aria-labelledby="tk-pf-skills"><h<?= $h ?> class="tk-pf__h" id="tk-pf-skills"><?= icon('target') ?> <?= e(t('learner.portfolio_skills')) ?></h<?= $h ?>>
    <?php if ($view['skills'] === []): ?><p class="muted"><?= e(t('learner.portfolio_skills_none')) ?></p>
    <?php else: ?><ul class="tk-chips tk-chips--list"><?php foreach ($view['skills'] as $s): ?><li><?= icon('check') ?> <?= e($s) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <dl class="tk-pf__stats"><?php foreach (['modules', 'projects', 'completed'] as $k): ?><div><dt><?= e(t($k === 'completed' ? 'learner.tk_act.course_completed' : 'learner.tk_stat_' . $k)) ?></dt><dd><?= e($view['stats'][$k]) ?></dd></div><?php endforeach; ?></dl>
  </aside>
</div>
