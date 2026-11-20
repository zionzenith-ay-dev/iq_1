<?php
/** IQSkool — audit log (/admin/audit, &format=csv to export): search by action, person, target and period. Roles: admin · Step 0.10 · docs/security.md */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$filters = ['action' => (string) ($_GET['action'] ?? ''), 'actor' => (string) ($_GET['actor'] ?? ''), 'target' => (string) ($_GET['target'] ?? ''), 'days' => (int) ($_GET['days'] ?? 30)];
if (($_GET['format'] ?? '') === 'csv') {
    $staff = require_role('admin');
    audit('admin.audit_exported', 'staff', $staff['id'], null, null, array_filter($filters));
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="iqskool-audit-' . gmdate('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    echo admin_audit_csv(admin_audit_search($filters, 5000));
    exit;
}

dashboard_page('/admin/audit', function (array $user) use ($filters): void {
    $rows = admin_audit_search($filters); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('list') ?> <?= e(t('admin.audit_title')) ?></h2>
    <p class="muted"><?= e(t('admin.audit_lead')) ?></p>
    <form class="inline-form" method="get" action="/admin/audit">
      <?php view('partials/field', ['name' => 'action', 'label' => t('admin.action'), 'errors' => [], 'old' => $filters]); ?>
      <?php view('partials/field', ['name' => 'actor', 'label' => t('admin.actor'), 'type' => 'email', 'errors' => [], 'old' => $filters]); ?>
      <?php view('partials/field', ['name' => 'target', 'label' => t('admin.target'), 'errors' => [], 'old' => $filters]); ?>
      <?php view('partials/field', ['name' => 'days', 'label' => t('admin.days'), 'type' => 'number', 'errors' => [], 'old' => $filters]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('admin.filter')) ?></button>
    </form>
    <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/admin/audit?<?= e(http_build_query(array_filter($filters) + ['format' => 'csv'])) ?>"><?= e(t('admin.export')) ?></a></p>
  </section>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('admin.no_audit')) ?></p><?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t('admin.audit_title')) ?>"><table class="table">
      <thead><tr><th><?= e(t('admin.when')) ?></th><th><?= e(t('admin.by')) ?></th><th><?= e(t('admin.action')) ?></th><th><?= e(t('admin.target')) ?></th><th><?= e(t('admin.details')) ?></th></tr></thead>
      <tbody><?php foreach ($rows as $r): ?><tr><td><?= e(format_date($r['at'], 'j M Y H:i')) ?></td><td><?= e($r['actor_email'] ?? t('admin.system')) ?></td><td><code><?= e($r['action']) ?></code></td>
        <td><?= e(trim(($r['target_type'] ?? '') . ' ' . substr((string) $r['target_id'], 0, 13))) ?></td><td class="wrap"><small><?= e(mb_substr((string) $r['details'], 0, 160)) ?></small></td></tr><?php endforeach; ?></tbody>
    </table></div><?php endif; ?>
  </section>
<?php });
