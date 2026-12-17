<?php
/**
 * IQSkool — the dashboard's collapsible right sidebar (PL-080). A <details> so it opens and closes without JavaScript
 * (dashboard.js remembers the choice and starts it closed on small screens). Shows the panels the page added with
 * dashboard_rail(); otherwise the person's card and quick links to their busiest pages. Switched on or off per
 * dashboard role on /admin/layout. Vars: $user, $role, $nav, $current
 */
declare(strict_types=1);
$panels = dashboard_rail_panels();
$initials = mb_strtoupper(implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice(preg_split('/\s+/', trim((string) $user['name'])) ?: ['?'], 0, 2))));
$quick = [];
foreach ($nav as $group) {
    foreach ($group['items'] as $it) {
        if ($it['path'] !== $current && count($quick) < 6) {
            $quick[] = $it;
        }
    }
}
?>
<details class="dash-rail" open data-dash-rail>
  <summary class="dash-rail__toggle" aria-label="<?= e(t('dashboard.rail_toggle')) ?>"><?= icon('layers') ?><span><?= e(t('dashboard.rail_title')) ?></span><?= icon('chevron', 'dash-rail__chev') ?></summary>
  <aside class="dash-rail__body" aria-label="<?= e(t('dashboard.rail_title')) ?>">
    <?php if ($panels !== []): ?>
      <?php foreach ($panels as $html): ?><?= $html ?><?php endforeach; ?>
    <?php else: ?>
      <section class="rail-card rail-card--me">
        <span class="rail-card__avatar" aria-hidden="true"><?= e($initials) ?></span>
        <div><strong><?= e((string) $user['name']) ?></strong><small><?= e(dashboard_role_label($role)) ?></small></div>
      </section>
      <?php if ($quick !== []): ?>
      <section class="rail-card">
        <h2 class="rail-card__title"><?= e(t('dashboard.rail_quick')) ?></h2>
        <ul class="rail-links"><?php foreach ($quick as $q): ?><li><a href="<?= e($q['path']) ?>"><?= icon($q['icon']) ?> <?= e($q['label']) ?></a></li><?php endforeach; ?></ul>
      </section>
      <?php endif; ?>
    <?php endif; ?>
    <section class="rail-card rail-card--help"><a href="/help"><?= icon('help') ?> <?= e(t('dashboard.help')) ?></a></section>
  </aside>
</details>
