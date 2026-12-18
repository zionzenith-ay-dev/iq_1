<?php
/**
 * IQSkool — POST /handlers/group-plan (PL-080): the Family & school builder on /pricing-v2 and the /group-plan page.
 * op=build (kind, term, school_name, members[i][name|level|tier|techkids|resource]) prices and saves the group, then
 * opens /group-plan?t=<token>. op=pay (t, link[member id]=learner id, method=paystack|flutterwave|usd_grey|usd_cleva):
 * a parent pays for a family group (gp_checkout). op=quote (t, school_name, email): a school asks for an invoice.
 * Roles: anyone except a child's session; paying needs a signed-in parent with a confirmed email · Step 0.9
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
if (!cart_can_shop()) {   // children never shop
    flash('error', t('billing.ask_parent'));
    redirect('/');
}
$user = current_user();
$op = (string) ($_POST['op'] ?? '');
if (!rate_limit('group-plan:' . ($user['id'] ?? client_ip()), 30, 3600)) {
    flash('error', t('auth.login.rate_limited'));
    redirect('/pricing-v2');
}
if ($op === 'build') {
    $built = gp_build(['kind' => $_POST['kind'] ?? '', 'term' => $_POST['term'] ?? 3, 'members' => (array) ($_POST['members'] ?? [])]);
    if (!$built['ok']) {
        flash('error', $built['error']);
        redirect('/pricing-v2');
    }
    redirect('/group-plan?t=' . gp_save($built, $user, trim((string) ($_POST['school_name'] ?? ''))));
}
$g = gp_load((string) ($_POST['t'] ?? ''));
if ($g === null || !gp_can_view($g, $user)) {
    flash('error', t('pricingv2.review.not_found'));
    redirect('/pricing-v2');
}
$back = '/group-plan?t=' . $g['token'];
if ($op === 'quote') {
    $r = gp_request_quote($user, $g, (string) ($_POST['school_name'] ?? ''), trim((string) ($_POST['email'] ?? '')));
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? t('pricingv2.review.quote_sent') : $r['error']);
    redirect($back);
}
if ($op === 'pay') {
    if ($user === null) {
        flash('error', t('pricingv2.err_signin'));
        $_SESSION['after_login'] = $back;
        redirect('/login');
    }
    require_confirmed_email($back);
    $links = array_filter((array) ($_POST['link'] ?? []), fn ($v, $k) => is_string($v) && is_string($k), ARRAY_FILTER_USE_BOTH);
    $r = gp_checkout($user, $g, $links, (string) ($_POST['method'] ?? ''));
    if (!$r['ok']) {
        flash('error', $r['error']);
        redirect($back);
    }
    if (!isset($r['redirect'])) {
        redirect($back);   // USD transfer: the page now shows the account and the amount
    }
    if (str_starts_with($r['redirect'], '/')) {
        redirect($r['redirect']);
    }
    header('Location: ' . $r['redirect'], true, 303);
    exit;
}
redirect($back);
