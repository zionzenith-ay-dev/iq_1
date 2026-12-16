<?php
/**
 * IQSkool — placeholder body for a dashboard page that isn't built yet: purpose, planned features and the build step.
 * Home pages also show stat tiles and shortcuts to every section. Vars: $item, $role, $user, $nav, $home
 */
declare(strict_types=1);
$isHome = $item['path'] === $home;
?>
<section class="panel panel--hero">
  <div>
    <?php if ($isHome): ?><p class="eyebrow"><?= e(t('dashboard.welcome', ['name' => strtok((string) $user['name'], ' ')])) ?></p><?php endif; ?>
    <h2 class="panel__title"><?= e($item['summary']) ?></h2>
    <p class="muted"><?= e(t('dashboard.placeholder_intro')) ?></p>
  </div>
  <span class="chip chip--step"><?= icon('clock') ?> <?= e(dashboard_step_label($item['step'])) ?></span>
</section>

<?php if ($isHome): ?>
  <section class="stats" aria-label="<?= e(t('dashboard.at_a_glance')) ?>">
    <?php foreach (array_slice($item['features'], 0, 4) as $i => $f): ?>
      <div class="stat">
        <p class="stat__label"><?= e($f) ?></p>
        <p class="stat__value" aria-label="<?= e(t('dashboard.no_data')) ?>">—</p>
        <p class="stat__hint muted"><?= e(t('dashboard.no_data')) ?></p>
      </div>
    <?php endforeach; ?>
  </section>
  <section>
    <h2 class="section-title"><?= e(t('dashboard.shortcuts')) ?></h2>
    <div class="nav-tiles">
      <?php foreach ($nav as $group): foreach ($group['items'] as $it): if ($it['path'] === $home) { continue; } ?>
        <a class="nav-tile" href="<?= e($it['path']) ?>">
          <span class="nav-tile__icon"><?= icon($it['icon']) ?></span>
          <span><strong><?= e($it['label']) ?></strong><small class="muted"><?= e($it['summary']) ?></small></span>
        </a>
      <?php endforeach; endforeach; ?>
    </div>
  </section>
<?php else: ?>
  <section>
    <h2 class="section-title"><?= e(t('dashboard.planned')) ?></h2>
    <ul class="feature-list">
      <?php foreach ($item['features'] as $f): ?>
        <li class="feature-list__item"><?= icon('check') ?><span><?= e($f) ?></span><span class="chip"><?= e(t('dashboard.planned_badge')) ?></span></li>
      <?php endforeach; ?>
    </ul>
  </section>
  <section class="panel panel--empty">
    <?= icon($item['icon'], 'panel__empty-icon') ?>
    <h2><?= e(t('dashboard.empty_title')) ?></h2>
    <p class="muted"><?= e(t('dashboard.empty_text')) ?></p>
    <a class="btn btn--secondary" href="<?= e($home) ?>"><?= e(t('dashboard.back_home')) ?></a>
  </section>
<?php endif; ?>
