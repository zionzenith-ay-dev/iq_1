<?php
/**
 * IQSkool — back from Paystack (/checkout/return?reference=…). Verifies the payment with Paystack before granting
 * anything (the webhook does the same; whichever arrives first wins, the other is a no-op). Step 0.9
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$user = require_login();
$reference = (string) ($_GET['reference'] ?? $_GET['trxref'] ?? '');
$invoice = db_one('SELECT * FROM bil_invoices WHERE checkout_ref = ? AND buyer_user_id = ?', [$reference, $user['id']]);
$status = $invoice ? billing_confirm($reference) : 'unknown';
$status = $status === 'already_paid' ? 'paid' : $status;
$invoice = $invoice ? db_one('SELECT * FROM bil_invoices WHERE id = ?', [$invoice['id']]) : null;
auth_page(['key' => 'checkout-return', 'title' => t('billing.checkout') . ' | IQSkool', 'aside' => 'none'], function () use ($status, $invoice): void { ?>
  <p class="eyebrow"><?= icon($status === 'paid' ? 'check' : ($status === 'pending' ? 'clock' : 'alert')) ?></p>
  <h1><?= e(t('billing.return_' . $status)) ?></h1>
  <?php if ($invoice): ?><p class="muted"><?= e(t('billing.receipt', ['number' => $invoice['number']])) ?> · <?= e(format_money((int) $invoice['total_minor'])) ?></p><?php endif; ?>
  <p class="form-actions">
    <?php if ($status === 'paid'): ?>
      <a class="btn btn--primary" href="<?= e(auth_home_path()) ?>"><?= e(t('billing.go_dashboard')) ?></a>
      <a class="btn btn--secondary" href="/account/billing?invoice=<?= e($invoice['id']) ?>"><?= e(t('billing.view_receipt')) ?></a>
    <?php elseif ($status === 'pending'): ?>
      <a class="btn btn--secondary" href="/checkout/return?reference=<?= e($invoice['checkout_ref']) ?>"><?= e(t('billing.update')) ?></a>
    <?php else: ?>
      <a class="btn btn--primary" href="/account/billing"><?= e(t('billing.back')) ?></a>
    <?php endif; ?>
  </p>
<?php });
