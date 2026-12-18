<?php
/**
 * IQSkool — finance: tutor identity checks (/finance/kyc): educators waiting for verification with their legal name,
 * ID type and last 4 digits, the bank account name and whether it matches, and the money waiting for them; download the
 * ID document (audited), verify or reject with a reason; recently verified and rejected checks. Payouts are sent only
 * to verified educators. Roles: finance, admin · Step 4.x · docs/paystack-integration.md §8a
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/kyc', function (array $user): void {
    $pending = kyc_queue('pending');
    $verified = kyc_queue('verified');
    $rejected = kyc_queue('rejected');
    $blocked = kyc_blocked_payees(); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('shield') ?> <?= e(t('kyc.finance_title')) ?></h2><p class="muted"><?= e(t('kyc.finance_lead')) ?></p>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('kyc.stat_pending')) ?></p><p class="stat__value"><?= e((string) count($pending)) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('kyc.stat_verified')) ?></p><p class="stat__value"><?= e((string) count($verified)) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('kyc.stat_blocked')) ?></p><p class="stat__value"><?= e((string) count($blocked)) ?></p></div>
    </div></section>

  <section class="panel" id="pending"><h2 class="panel__title"><?= e(t('kyc.pending_title')) ?></h2>
    <?php if ($pending === []): ?><p class="muted"><?= e(t('kyc.none_pending')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($pending as $k): $uid = substr(md5($k['user_id']), 0, 8); ?>
      <li class="row-card"><span><strong><?= e($k['legal_name']) ?></strong> · <?= e($k['display_name']) ?> <small class="muted"><?= e($k['email']) ?></small><br>
        <small><?= e(t('kyc.types.' . $k['id_type'])) ?> ••••<?= e($k['id_last4']) ?> · <?= e(t('kyc.born', ['date' => $k['date_of_birth']])) ?> · <?= e(t('kyc.submitted_on', ['date' => substr((string) $k['submitted_at'], 0, 10)])) ?></small><br>
        <small><?php if ($k['account_name'] === null): ?><?= e(t('kyc.why.no_account')) ?><?php else: ?><?= e(t('kyc.bank_name', ['name' => $k['account_name'], 'bank' => $k['bank_name']])) ?>
          <span class="chip"><?= e(t($k['name_match'] ? 'kyc.match_yes' : 'kyc.match_no')) ?></span><?php endif; ?>
          · <?= e(t('kyc.waiting_money', ['amount' => format_money((int) $k['waiting_minor'])])) ?></small></span>
        <span class="row-card__actions">
          <form class="form form--inline" method="post" action="/handlers/kyc-document"><?= csrf_field() ?><input type="hidden" name="user" value="<?= e($k['user_id']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('kyc.view_document')) ?><span class="visually-hidden"> — <?= e($k['legal_name']) ?></span></button></form>
          <form class="form form--inline" method="post" action="/handlers/kyc-review"><?= csrf_field() ?><input type="hidden" name="user" value="<?= e($k['user_id']) ?>">
            <label class="visually-hidden" for="kn-<?= e($uid) ?>"><?= e(t('kyc.note')) ?> — <?= e($k['legal_name']) ?></label><input class="input-sm" id="kn-<?= e($uid) ?>" name="note" maxlength="255" placeholder="<?= e(t('kyc.note')) ?>">
            <button class="btn btn--primary btn--sm" type="submit" name="decision" value="verify"><?= e(t('kyc.verify')) ?><span class="visually-hidden"> — <?= e($k['legal_name']) ?></span></button>
            <button class="btn btn--secondary btn--sm" type="submit" name="decision" value="reject"><?= e(t('kyc.reject')) ?><span class="visually-hidden"> — <?= e($k['legal_name']) ?></span></button></form>
        </span></li>
    <?php endforeach; ?></ul>
    <p class="field__hint"><?= e(t('kyc.review_hint')) ?></p></section>

  <?php if ($blocked !== []): ?>
  <section class="panel" id="blocked"><h2 class="panel__title"><?= e(t('kyc.blocked_title')) ?></h2>
    <div class="table-wrap"><table class="table"><caption class="visually-hidden"><?= e(t('kyc.blocked_title')) ?></caption>
      <thead><tr><th scope="col"><?= e(t('kyc.educator')) ?></th><th scope="col" class="num"><?= e(t('kyc.waiting')) ?></th><th scope="col"><?= e(t('kyc.reason')) ?></th></tr></thead>
      <tbody><?php foreach ($blocked as $b): ?><tr><td><?= e($b['display_name']) ?></td><td class="num"><?= e(format_money((int) $b['total'])) ?></td><td><?= e(t('kyc.why.' . $b['reason'])) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
  <?php endif; ?>

  <section class="panel"><h2 class="panel__title"><?= e(t('kyc.done_title')) ?></h2>
    <?php if ($verified === [] && $rejected === []): ?><p class="muted"><?= e(t('kyc.none_done')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach (array_merge($verified, $rejected) as $k): ?>
      <li class="row-card"><span><strong><?= e($k['legal_name']) ?></strong> · <?= e($k['display_name']) ?> <span class="chip"><?= e(t('kyc.status.' . $k['status'])) ?></span><br>
        <small class="muted"><?= e(t('kyc.types.' . $k['id_type'])) ?> ••••<?= e($k['id_last4']) ?> · <?= e(substr((string) $k['reviewed_at'], 0, 10)) ?><?= $k['review_note'] ? ' · ' . e($k['review_note']) : '' ?></small></span></li>
    <?php endforeach; ?></ul></section>
<?php });
