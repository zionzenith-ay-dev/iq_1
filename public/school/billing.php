<?php
/**
 * IQSkool — school billing (/school/billing?org=&invoice=): ask for an invoice for seats (one learner for a year at the
 * school price, paid by bank transfer, purchase-order number optional); see invoices and their status; open one to
 * print it with the bank details. Roles: school (admins) · Step 2.5 · billing_school_invoice()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/billing', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $invoices = billing_school_invoices($org['id']);
    $one = null;
    foreach ($invoices as $i) {
        if ($i['id'] === ($_GET['invoice'] ?? '')) {
            $one = $i;
        }
    }
    if ($one !== null) {
        $lines = billing_invoice_lines($one['id']);
        $bank = config('payments.bank_transfer'); ?>
  <section class="panel invoice"><p class="eyebrow no-print"><a href="/school/billing?org=<?= e($org['id']) ?>"><?= e(t('school.bl_title')) ?></a></p>
    <h2 class="panel__title"><?= e(t('school.bl_invoice', ['number' => $one['number']])) ?> <span class="chip"><?= e(t('school.bl_status_' . $one['status'])) ?></span></h2>
    <p><strong><?= e($org['name']) ?></strong><?= $one['po_number'] ? '<br>' . e(t('school.bl_po_show', ['po' => $one['po_number']])) : '' ?><br>
      <?= e(t('school.bl_issued', ['date' => format_date(substr((string) $one['issued_at'], 0, 10))])) ?><?= $one['due_at'] ? ' · ' . e(t('school.bl_due', ['date' => format_date(substr((string) $one['due_at'], 0, 10))])) : '' ?></p>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('school.bl_invoice', ['number' => $one['number']])) ?></caption>
      <thead><tr><th scope="col"><?= e(t('school.bl_item')) ?></th><th scope="col"><?= e(t('school.bl_qty')) ?></th><th scope="col"><?= e(t('school.bl_unit')) ?></th><th scope="col"><?= e(t('school.bl_amount')) ?></th></tr></thead>
      <tbody><?php foreach ($lines as $l): ?><tr><td><?= e($l['description']) ?></td><td><?= e((string) $l['quantity']) ?></td><td><?= e(format_money((int) $l['unit_amount_minor'])) ?></td><td><?= e(format_money((int) $l['amount_minor'])) ?></td></tr><?php endforeach; ?></tbody>
      <tfoot><tr><th scope="row" colspan="3"><?= e(t('school.bl_vat')) ?></th><td><?= e(format_money((int) $one['tax_minor'])) ?></td></tr><tr><th scope="row" colspan="3"><?= e(t('school.bl_total')) ?></th><td><strong><?= e(format_money((int) $one['total_minor'])) ?></strong></td></tr></tfoot></table></div>
    <?php if ($one['status'] === 'open'): ?>
      <div class="callout"><h3><?= e(t('school.bl_how_pay')) ?></h3>
        <p><?= e(t('school.bl_bank', ['bank' => $bank['bank'] ?: t('school.bl_bank_tbc'), 'name' => $bank['account_name'], 'number' => $bank['account_number'] ?: t('school.bl_bank_tbc')])) ?></p>
        <p><?= e(t('school.bl_reference', ['number' => $one['number']])) ?></p></div>
    <?php endif; ?>
    <p class="form-actions no-print"><button class="btn btn--secondary" type="button" data-print><?= e(t('teach.lp_print')) ?></button></p>
  </section>
<?php
        return;
    }
    [$errors, $old] = form_state('school-quote');
    $price = billing_seat_price();
    $seats = school_seats($org['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.bl_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.bl_lead')) ?></p>
    <div class="grid grid--3 stats">
      <div class="stat"><span class="stat__value"><?= e($price ? format_money((int) $price['amount_minor']) : '—') ?></span><span class="stat__label"><?= e(t('school.bl_price')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $seats['assigned']) ?></span><span class="stat__label"><?= e(t('school.se_assigned')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $seats['free']) ?></span><span class="stat__label"><?= e(t('school.se_free')) ?></span></div>
    </div>
    <p><a class="btn btn--secondary btn--sm" href="/school/seats?org=<?= e($org['id']) ?>"><?= e(t('school.se_title')) ?></a></p></section>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="bl-quote"><h2 class="panel__title" id="bl-quote"><?= e(t('school.bl_request')) ?></h2>
      <form class="form" method="post" action="/handlers/school-quote-request" novalidate><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>">
        <?php view('partials/field', ['name' => 'seats', 'label' => t('school.bl_seats'), 'type' => 'number', 'errors' => $errors, 'old' => $old, 'required' => true,
            'hint' => t('school.bl_seats_hint', ['min' => config('payments.school_min_seats'), 'n' => count($seats['learners'])])]); ?>
        <?php view('partials/field', ['name' => 'po', 'label' => t('school.bl_po'), 'errors' => $errors, 'old' => $old]); ?>
        <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('school.bl_send')) ?></button></p>
      </form></section>
    <section class="panel" aria-labelledby="bl-list"><h2 class="panel__title" id="bl-list"><?= e(t('school.bl_invoices')) ?></h2>
      <?php if ($invoices === []): ?><p class="muted"><?= e(t('school.bl_none')) ?></p><?php endif; ?>
      <ul class="list-plain"><?php foreach ($invoices as $i): ?>
        <li class="row-card"><span><a href="/school/billing?org=<?= e($org['id']) ?>&amp;invoice=<?= e($i['id']) ?>"><strong><?= e($i['number']) ?></strong></a><br>
          <small class="muted"><?= e(format_money((int) $i['total_minor'])) ?><?= (int) $i['seats'] ? ' · ' . e(t('school.bl_seats_n', ['n' => $i['seats']])) : '' ?> · <?= e(format_date(substr((string) $i['created_at'], 0, 10))) ?></small></span>
          <span class="chip"><?= e(t('school.bl_status_' . $i['status'])) ?></span></li>
      <?php endforeach; ?></ul></section>
  </div>
<?php });
