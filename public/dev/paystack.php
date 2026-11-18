<?php
/**
 * IQSkool — LOCAL ONLY Paystack test checkout (/dev/paystack?reference=…). Used when no PAYSTACK_SECRET is set and
 * APP_ENV=local: records a success or failure for the reference, then returns to /checkout/return like Paystack does.
 * 404 everywhere else. Step 0.9 · docs/local-setup.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (paystack_mode() !== 'mock') {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
$user = require_login();
$reference = (string) ($_GET['reference'] ?? '');
$invoice = db_one("SELECT * FROM bil_invoices WHERE checkout_ref = ? AND buyer_user_id = ? AND status = 'open'", [$reference, $user['id']]);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post();
    if ($invoice) {
        paystack_mock_record($reference, ($_POST['outcome'] ?? '') === 'success');
    }
    redirect('/checkout/return?reference=' . rawurlencode($reference) . '&trxref=' . rawurlencode($reference));
}
csrf_token();
auth_page(['key' => 'dev-paystack', 'title' => t('billing.mock_title'), 'aside' => 'none'], function () use ($invoice, $reference): void { ?>
  <h1><?= e(t('billing.mock_title')) ?></h1>
  <p class="muted"><?= e(t('billing.mock_lead')) ?></p>
  <?php if ($invoice === null): ?><div class="alert alert--error"><?= e(t('billing.return_unknown')) ?></div><?php else: ?>
    <p class="code-box"><?= e(t('billing.mock_invoice', ['number' => $invoice['number'], 'amount' => format_money((int) $invoice['total_minor'])])) ?></p>
    <form method="post" action="/dev/paystack?reference=<?= e($reference) ?>" class="form-actions"><?= csrf_field() ?>
      <button class="btn btn--primary" type="submit" name="outcome" value="success"><?= e(t('billing.mock_pay')) ?></button>
      <button class="btn btn--secondary" type="submit" name="outcome" value="failed"><?= e(t('billing.mock_fail')) ?></button>
    </form>
  <?php endif; ?>
<?php });
