<?php
/** IQSkool — POST /handlers/checkout-create: create the invoice and send the payer to Paystack (or the local mock). Step 0.9 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
require_confirmed_email('/account/billing');   // payments need a confirmed email (receipts and refunds go there)
if (!rate_limit('checkout:' . $user['id'], 20, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect('/account/billing');
}
$item = ['type' => (string) ($_POST['type'] ?? ''), 'code' => (string) ($_POST['code'] ?? ''), 'slug' => (string) ($_POST['slug'] ?? ''),
         'booking' => (string) ($_POST['booking'] ?? ''), 'months' => (int) ($_POST['months'] ?? 3),
         'learners' => array_values(array_filter((array) ($_POST['learner'] ?? []), fn ($v) => is_string($v) && $v !== ''))];
if ($item['type'] === 'cart') {
    $item['cart'] = cart();   // the cart in this session (TechKids courses, EdNet courses, Resource Hub items, specialist programmes and an optional plan)
    $item['plan_learners'] = array_values(array_filter((array) ($_POST['plan_learner'] ?? []), fn ($v) => is_string($v) && $v !== ''));
}
$result = checkout_create($user, $item);
if (!$result['ok']) {
    flash('error', $result['error']);
    redirect('/checkout?' . http_build_query(['type' => $item['type'], 'code' => $item['code'], 'slug' => $item['slug'], 'booking' => $item['booking'], 'months' => $item['months'], 'learner' => $item['learners'], 'plan_learner' => $item['plan_learners'] ?? []]));
}
if ($item['type'] === 'cart') {
    $_SESSION['cart_checkout_ref'] = $result['reference'];   // checkout/return empties the cart once this invoice is paid
    cart_apply_level($item['cart'], (string) ($item['learners'][0] ?? ''));   // PL-075: the class category chosen on /pricing
}
if (str_starts_with($result['redirect'], '/')) {
    redirect($result['redirect']);
}
header('Location: ' . $result['redirect'], true, 303);   // Paystack's hosted checkout (https)
exit;
