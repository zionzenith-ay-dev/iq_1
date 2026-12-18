<?php
/** IQSkool — preview a role (/admin/preview?role=…): read-only view of a role's dashboard groups and pages, and which are built. Roles: admin · Step 0.10 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/preview', function (array $user): void {
    $roles = array_keys(dashboard_roles());
    $role = in_array($_GET['role'] ?? '', $roles, true) ? (string) $_GET['role'] : $roles[0];
    $def = admin_role_preview($role); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('eye') ?> <?= e(t('admin.preview_title')) ?></h2>
    <p class="muted"><?= e(t('admin.preview_lead')) ?></p>
    <form class="inline-form" method="get" action="/admin/preview">
      <?php view('partials/field', ['name' => 'role', 'label' => t('admin.preview_role'), 'type' => 'select', 'errors' => [], 'old' => ['role' => $role],
          'options' => array_combine($roles, array_map('dashboard_role_label', $roles))]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('admin.show')) ?></button>
    </form>
    <p class="field__hint"><?= e(t('admin.demo_note')) ?></p>
  </section>
  <?php foreach ($def['groups'] ?? [] as $g): ?>
  <section class="panel">
    <h3 class="panel__title"><?= e($g['label'] ?? '') ?></h3>
    <ul class="list-plain"><?php foreach ($g['items'] as $item): ?>
      <li class="row-card"><span><?= icon($item['icon'] ?? 'file') ?> <strong><?= e($item['label']) ?></strong> <small class="muted"><code><?= e($item['path']) ?></code></small>
        <br><small class="muted"><?= e($item['summary'] ?? '') ?></small></span>
        <span class="row-card__actions"><span class="chip"><?= e(t('admin.' . ($item['build'] === 'built' ? 'built' : ($item['build'] === 'shell' ? 'shell' : 'placeholder')))) ?></span>
          <small class="muted"><?= e(t('admin.step', ['step' => $item['step'] ?? '—'])) ?></small></span></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endforeach; ?>
<?php });
