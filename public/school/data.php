<?php
/**
 * IQSkool — school data (/school/data?org=): download learners, classes and results as CSV or a OneRoster 1.1 package
 * (&export=learners|classes|results|oneroster; every export is logged); accept the data-processing agreement; manage
 * signed webhooks for the school's systems. Posts to /handlers/school-data. Roles: school (admins) · Steps 2.5, 2.6, 3.5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (isset($_GET['export'])) {
    $user = require_role('school');
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    $kind = (string) $_GET['export'];
    $body = $org === null ? null : ($kind === 'oneroster' ? oneroster_zip($user, $org['id']) : school_export_csv($user, $org['id'], $kind));
    if ($body === null) {
        http_response_code(404);
        require IQS_ROOT . '/public/errors/404.php';
        exit;
    }
    header('Content-Type: ' . ($kind === 'oneroster' ? 'application/zip' : 'text/csv; charset=utf-8'));
    header('Content-Disposition: attachment; filename="' . ($kind === 'oneroster' ? 'oneroster' : $kind) . '-' . gmdate('Y-m-d') . ($kind === 'oneroster' ? '.zip' : '.csv') . '"');
    echo $body;
    exit;
}

dashboard_page('/school/data', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $dpa = school_dpa_status($org['id']);
    $hooks = webhook_subscriptions($org['id']);
    [$errors, $old] = form_state('school-data');
    $newSecret = $_SESSION['webhook_secret'] ?? null;
    unset($_SESSION['webhook_secret']);
    $base = '/school/data?org=' . e($org['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.dt_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.dt_lead')) ?></p>
    <ul class="list-plain"><?php foreach (SCHOOL_EXPORTS as $k): ?>
      <li class="row-card"><span><strong><?= e(t('school.dt_export_' . $k)) ?></strong><br><small class="muted"><?= e(t('school.dt_export_' . $k . '_hint')) ?></small></span>
        <a class="btn btn--secondary btn--sm" href="<?= $base ?>&amp;export=<?= e($k) ?>"><?= e(t('school.dt_download')) ?><span class="visually-hidden"> — <?= e(t('school.dt_export_' . $k)) ?></span></a></li>
    <?php endforeach; ?>
      <li class="row-card"><span><strong><?= e(t('school.dt_oneroster')) ?></strong><br><small class="muted"><?= e(t('school.dt_oneroster_hint')) ?></small></span>
        <a class="btn btn--secondary btn--sm" href="<?= $base ?>&amp;export=oneroster"><?= e(t('school.dt_download')) ?><span class="visually-hidden"> — <?= e(t('school.dt_oneroster')) ?></span></a></li>
    </ul>
    <p class="muted"><small><?= e(t('school.dt_logged')) ?></small></p></section>
  <section class="panel" aria-labelledby="dt-dpa"><h2 class="panel__title" id="dt-dpa"><?= e(t('school.dt_dpa')) ?></h2>
    <p><?= e(t('school.dt_dpa_lead')) ?> <a href="/legal/dpa"><?= e(t('school.dt_dpa_read')) ?></a></p>
    <?php if ($dpa['accepted']): ?>
      <p class="alert alert--success" role="status"><?= e(t('school.dt_dpa_done', ['version' => $dpa['version'], 'name' => $dpa['by'], 'date' => format_date(substr((string) $dpa['at'], 0, 10))])) ?></p>
    <?php else: ?>
      <?php if ($dpa['version']): ?><p class="alert alert--warning"><?= e(t('school.dt_dpa_new', ['version' => $dpa['current']])) ?></p><?php endif; ?>
      <form class="form" method="post" action="/handlers/school-data" novalidate><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="action" value="dpa">
        <?php view('partials/field', ['name' => 'role', 'label' => t('school.dt_dpa_role'), 'errors' => $errors, 'old' => $old, 'required' => true, 'hint' => t('school.dt_dpa_role_hint')]); ?>
        <?php view('partials/form-field', ['name' => 'agree', 'label' => t('school.dt_dpa_agree', ['school' => $org['name'], 'version' => $dpa['current']]), 'type' => 'checkbox', 'errors' => $errors, 'old' => $old, 'required' => true]); ?>
        <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('school.dt_dpa_accept')) ?></button></p>
      </form>
    <?php endif; ?></section>
  <section class="panel" aria-labelledby="dt-wh"><h2 class="panel__title" id="dt-wh"><?= e(t('school.wh_title')) ?></h2><p class="muted"><?= e(t('school.wh_lead')) ?></p>
    <?php if ($newSecret): ?><div class="alert alert--success" role="status"><p><?= e(t('school.wh_secret')) ?></p><p><code><?= e($newSecret) ?></code></p></div><?php endif; ?>
    <ul class="list-plain"><?php foreach ($hooks as $h): ?>
      <li class="row-card"><span><strong><?= e($h['url']) ?></strong> <span class="chip"><?= e(t('school.wh_status_' . $h['status'])) ?></span><br>
        <small class="muted"><?= e(implode(', ', $h['events'])) ?> · <?= e(t('school.wh_counts', ['ok' => $h['delivered_7d'], 'failed' => $h['failed_7d']])) ?></small></span>
        <span class="chips"><?php foreach ($h['status'] === 'active' ? ['pause', 'delete'] : ['resume', 'delete'] as $act): ?>
          <form method="post" action="/handlers/school-data"><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="action" value="webhook_<?= e($act) ?>"><input type="hidden" name="id" value="<?= e($h['id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"<?= $act === 'delete' ? ' data-confirm="' . e(t('school.wh_delete_confirm')) . '"' : '' ?>><?= e(t('school.wh_' . $act)) ?><span class="visually-hidden"> — <?= e($h['url']) ?></span></button></form>
        <?php endforeach; ?></span></li>
    <?php endforeach; ?></ul>
    <?php if (count($hooks) < WEBHOOK_MAX_PER_ORG): ?>
    <form class="form" method="post" action="/handlers/school-data" novalidate><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="action" value="webhook_add">
      <?php view('partials/field', ['name' => 'url', 'label' => t('school.wh_url'), 'type' => 'url', 'errors' => $errors, 'old' => $old, 'hint' => t('school.wh_url_hint')]); ?>
      <?php view('partials/form-field', ['name' => 'events', 'label' => t('school.wh_events'), 'type' => 'checkboxes', 'options' => array_combine(WEBHOOK_EVENTS, WEBHOOK_EVENTS), 'errors' => $errors, 'old' => $old]); ?>
      <p class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('school.wh_add')) ?></button></p>
    </form><?php endif; ?></section>
<?php });
