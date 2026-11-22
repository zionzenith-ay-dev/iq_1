<?php
/**
 * IQSkool — affiliates (/finance/affiliates, ?partner=<id> to edit): partners with commission, cookie window, privacy
 * review and status; clicks (90 days), conversions and commission due or paid; import a partner's conversions report
 * (CSV); mark approved commission as paid. Roles: finance, admin · Step 2.7 · includes/affiliate_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/affiliates', function (array $user): void {
    $partners = aff_partners();
    $edit = isset($_GET['partner']) ? aff_partner((string) $_GET['partner']) : null;
    [$errors, $old] = form_state('affiliate-partner');
    $v = $old !== [] ? $old : ($edit ? $edit + ['commission_pct' => rtrim(rtrim(number_format((int) $edit['commission_bps'] / 100, 2), '0'), '.')] : ['cookie_days' => 30, 'status' => 'pending']);
    $result = $_SESSION['aff_import'] ?? null;
    unset($_SESSION['aff_import']);
    $statuses = [];
    foreach (AFF_STATUSES as $st) {
        $statuses[$st] = t('admin.aff_status_' . $st);
    } ?>
  <section class="panel"><h2 class="panel__title"><?= icon('link') ?> <?= e(t('admin.aff_title')) ?></h2><p class="muted"><?= e(t('admin.aff_lead')) ?></p>
    <?php if ($partners === []): ?><p class="muted"><?= e(t('admin.aff_none')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('admin.aff_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('admin.aff_partner')) ?></th><th scope="col"><?= e(t('admin.aff_rate')) ?></th><th scope="col"><?= e(t('admin.aff_clicks')) ?></th>
        <th scope="col"><?= e(t('admin.aff_conversions')) ?></th><th scope="col"><?= e(t('admin.aff_due')) ?></th><th scope="col"><?= e(t('admin.aff_paid')) ?></th><th scope="col"><span class="visually-hidden"><?= e(t('admin.aff_actions')) ?></span></th></tr></thead>
      <tbody><?php foreach ($partners as $p): ?><tr>
        <th scope="row"><a href="/finance/affiliates?partner=<?= e($p['id']) ?>#aff-form"><?= e($p['name']) ?></a><br><small class="chip"><?= e(t('admin.aff_status_' . $p['status'])) ?></small><?= $p['privacy_reviewed_at'] ? '' : ' <small class="chip chip--danger">' . e(t('admin.aff_unreviewed')) . '</small>' ?></th>
        <td><?= e(rtrim(rtrim(number_format((int) $p['commission_bps'] / 100, 2), '0'), '.')) ?>%</td><td><?= e((string) $p['clicks_90d']) ?></td><td><?= e((string) $p['conversions']) ?></td>
        <td><?= e(format_money((int) $p['commission_due'])) ?></td><td><?= e(format_money((int) $p['commission_paid'])) ?></td>
        <td><form method="post" action="/handlers/affiliate-conversions-import"><?= csrf_field() ?><input type="hidden" name="action" value="mark_paid"><input type="hidden" name="partner" value="<?= e($p['id']) ?>">
          <button class="btn btn--ghost btn--sm" type="submit" data-confirm="<?= e(t('admin.aff_mark_paid_confirm')) ?>"><?= e(t('admin.aff_mark_paid')) ?><span class="visually-hidden"> — <?= e($p['name']) ?></span></button></form></td>
      </tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
  <div class="grid grid--2">
    <section class="panel" id="aff-form" aria-labelledby="aff-form-h"><h2 class="panel__title" id="aff-form-h"><?= e($edit ? t('admin.aff_edit', ['name' => $edit['name']]) : t('admin.aff_new')) ?></h2>
      <form class="form" method="post" action="/handlers/affiliate-partner-save" novalidate><?= csrf_field() ?><?php if ($edit): ?><input type="hidden" name="id" value="<?= e($edit['id']) ?>"><?php endif; ?>
        <?php view('partials/field', ['name' => 'name', 'label' => t('admin.aff_f_name'), 'errors' => $errors, 'old' => $v, 'required' => true]); ?>
        <?php view('partials/field', ['name' => 'programme', 'label' => t('admin.aff_f_programme'), 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'website', 'label' => t('admin.aff_f_website'), 'type' => 'url', 'errors' => $errors, 'old' => $v]); ?>
        <div class="grid grid--2">
          <?php view('partials/field', ['name' => 'commission_pct', 'label' => t('admin.aff_f_commission'), 'type' => 'number', 'errors' => $errors, 'old' => $v, 'required' => true]); ?>
          <?php view('partials/field', ['name' => 'cookie_days', 'label' => t('admin.aff_f_cookie'), 'type' => 'number', 'errors' => $errors, 'old' => $v]); ?>
        </div>
        <?php view('partials/field', ['name' => 'payout_terms', 'label' => t('admin.aff_f_payout'), 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'contract_ref', 'label' => t('admin.aff_f_contract'), 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'status', 'label' => t('admin.aff_f_status'), 'type' => 'select', 'options' => $statuses, 'errors' => $errors, 'old' => $v]); ?>
        <?php if (!($edit['privacy_reviewed_at'] ?? null)): ?><?php view('partials/form-field', ['name' => 'privacy_reviewed', 'label' => t('admin.aff_f_review'), 'type' => 'checkbox', 'errors' => $errors, 'old' => $v]); ?>
        <?php else: ?><p class="muted"><?= e(t('admin.aff_reviewed_on', ['date' => format_date(substr((string) $edit['privacy_reviewed_at'], 0, 10))])) ?></p><?php endif; ?>
        <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('admin.aff_save')) ?></button><?php if ($edit): ?> <a class="btn btn--ghost" href="/finance/affiliates"><?= e(t('teach.cancel')) ?></a><?php endif; ?></p>
      </form></section>
    <section class="panel" aria-labelledby="aff-import"><h2 class="panel__title" id="aff-import"><?= e(t('admin.aff_import')) ?></h2><p class="muted"><?= e(t('admin.aff_import_lead')) ?></p>
      <?php if ($result): ?><p class="alert alert--success" role="status"><?= e(t('admin.aff_import_done', $result)) ?></p><?php endif; ?>
      <?php if ($partners !== []): ?>
      <form class="form" method="post" action="/handlers/affiliate-conversions-import" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="action" value="import">
        <div class="field"><label for="aff-partner"><?= e(t('admin.aff_partner')) ?></label><select id="aff-partner" name="partner"><?php foreach ($partners as $p): ?><option value="<?= e($p['id']) ?>"><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="aff-file"><?= e(t('admin.aff_file')) ?></label><input id="aff-file" name="file" type="file" accept=".csv,text/csv" required></div>
        <p class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('admin.aff_import_submit')) ?></button></p>
      </form><?php endif; ?>
      <h3><?= e(t('admin.aff_recent')) ?></h3>
      <?php $conv = aff_conversions('', 20); if ($conv === []): ?><p class="muted"><?= e(t('admin.aff_recent_none')) ?></p><?php else: ?><ul class="list-plain"><?php foreach ($conv as $c): ?>
        <li class="row-card"><span><?= e($c['partner']) ?> · <?= e($c['partner_ref']) ?><br><small class="muted"><?= e(format_money((int) $c['sale_minor'])) ?> → <?= e(format_money((int) $c['commission_minor'])) ?> · <?= e(format_date(substr((string) $c['reported_at'], 0, 10))) ?></small></span>
          <span class="chip"><?= e(t('admin.aff_cstatus_' . $c['status'])) ?></span></li>
      <?php endforeach; ?></ul><?php endif; ?></section>
  </div>
<?php });
