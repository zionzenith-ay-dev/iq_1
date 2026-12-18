<?php
/**
 * Getting paid: the identity check (KYC) and the bank account payouts go to. Used on /tutor/payouts and /teach/etutor.
 * Payouts are sent only to a verified educator whose bank account name matches their legal name (kyc_payable()).
 * Vars: $user, $back ('/tutor/payouts' or '/teach/etutor')
 */
declare(strict_types=1);
$acct = payout_account($user['id']);
$kyc = kyc_for($user['id']);
[$payable, $why] = kyc_payable($user['id']);
[$kErr, $kOld] = form_state('kyc');
if ($kOld === [] && $kyc !== null) {
    $kOld = ['legal_name' => $kyc['legal_name'], 'date_of_birth' => $kyc['date_of_birth'], 'id_type' => $kyc['id_type'], 'address' => (string) $kyc['address']];
}
$types = ['' => t('auth.register.choose')];
foreach (KYC_ID_TYPES as $ty) {
    $types[$ty] = t('kyc.types.' . $ty);
}
$confirmed = auth_email_confirmed($user);
?>
<section class="panel" id="kyc" aria-labelledby="kyc-h"><h2 class="panel__title" id="kyc-h"><?= icon('shield') ?> <?= e(t('kyc.title')) ?></h2>
  <p class="muted"><?= e(t('kyc.lead')) ?></p>
  <p><span class="chip"><?= e(t('kyc.status.' . ($kyc['status'] ?? 'missing'))) ?></span>
    <?php if ($payable): ?> <?= icon('check') ?> <?= e(t('kyc.ready')) ?><?php elseif ($why !== ''): ?> <small class="muted"><?= e(t('kyc.why.' . $why)) ?></small><?php endif; ?></p>
  <?php if ($kyc !== null && $kyc['status'] === 'rejected' && $kyc['review_note']): ?><p class="alert alert--error" role="status"><?= e(t('kyc.rejected_note', ['note' => $kyc['review_note']])) ?></p><?php endif; ?>
  <?php if ($kyc !== null): ?><p class="muted"><small><?= e(t('kyc.on_file', ['type' => t('kyc.types.' . $kyc['id_type']), 'last4' => $kyc['id_last4'], 'date' => substr((string) $kyc['submitted_at'], 0, 10)])) ?></small></p><?php endif; ?>
  <?php if (!$confirmed): ?><p class="alert alert--info"><?= e(t('escrow.bank_confirm_email')) ?></p>
  <?php elseif ($kyc === null || $kyc['status'] !== 'verified' || isset($_GET['kyc'])): ?>
  <form class="form" method="post" action="/handlers/kyc-submit" enctype="multipart/form-data" autocomplete="off" novalidate><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
    <div class="grid grid--2">
      <?php view('partials/field', ['name' => 'legal_name', 'label' => t('kyc.legal_name'), 'errors' => $kErr, 'old' => $kOld, 'required' => true, 'hint' => t('kyc.legal_name_hint')]); ?>
      <?php view('partials/field', ['name' => 'date_of_birth', 'label' => t('kyc.dob'), 'type' => 'date', 'errors' => $kErr, 'old' => $kOld, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'id_type', 'label' => t('kyc.id_type'), 'type' => 'select', 'options' => $types, 'errors' => $kErr, 'old' => $kOld, 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'id_number', 'label' => t('kyc.id_number'), 'errors' => $kErr, 'old' => [], 'required' => true, 'hint' => t('kyc.id_number_hint')]); ?>
    </div>
    <?php view('partials/field', ['name' => 'address', 'label' => t('kyc.address'), 'errors' => $kErr, 'old' => $kOld, 'hint' => t('kyc.optional')]); ?>
    <div class="field<?= isset($kErr['document']) ? ' field--error' : '' ?>"><label for="f-document"><?= e(t('kyc.document')) ?></label>
      <input id="f-document" name="document" type="file" accept="image/jpeg,image/png,application/pdf" required aria-describedby="f-document-hint<?= isset($kErr['document']) ? ' f-document-err' : '' ?>"<?= isset($kErr['document']) ? ' aria-invalid="true"' : '' ?>>
      <p class="field__hint" id="f-document-hint"><?= e(t('kyc.document_hint')) ?></p>
      <?php if (isset($kErr['document'])): ?><p class="field__error" id="f-document-err"><?= e($kErr['document']) ?></p><?php endif; ?></div>
    <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t($kyc ? 'kyc.resubmit' : 'kyc.submit')) ?></button></p>
  </form>
  <?php else: ?><p><a class="btn btn--ghost btn--sm" href="<?= e($back) ?>?kyc=1#kyc"><?= e(t('kyc.update')) ?></a></p><?php endif; ?>
</section>
<section class="panel" id="bank" aria-labelledby="bank-h"><h2 class="panel__title" id="bank-h"><?= e(t('escrow.bank_title')) ?></h2><p class="muted"><?= e(t('escrow.bank_lead')) ?></p>
  <?php if ($acct): ?><p><?= icon('check') ?> <strong><?= e($acct['account_name']) ?></strong> · <?= e($acct['bank_name']) ?> · ••••<?= e($acct['account_last4']) ?>
    <?php if ($kyc !== null && !kyc_name_match((string) $kyc['legal_name'], (string) $acct['account_name'])): ?><br><small class="field__error"><?= e(t('kyc.why.name_mismatch')) ?></small><?php endif; ?></p><?php endif; ?>
  <?php if (!$confirmed): ?><p class="alert alert--info"><?= e(t('escrow.bank_confirm_email')) ?></p><?php else: ?>
  <form class="form" method="post" action="/handlers/payout-account" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
    <?php view('partials/field', ['name' => 'bank', 'label' => t('escrow.bank'), 'type' => 'select', 'options' => ['' => t('auth.register.choose')] + payout_banks(), 'errors' => [], 'old' => ['bank' => $acct['bank_code'] ?? ''], 'required' => true]); ?>
    <?php view('partials/field', ['name' => 'account_number', 'label' => t('escrow.account_number'), 'errors' => [], 'old' => [], 'required' => true, 'hint' => t('escrow.account_hint')]); ?>
    <button class="btn btn--primary" type="submit"><?= e(t($acct ? 'escrow.bank_update' : 'escrow.bank_save')) ?></button></form>
  <?php endif; ?>
</section>
