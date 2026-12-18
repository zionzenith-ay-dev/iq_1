<?php
/**
 * IQSkool — POST /handlers/cart: change the cart (includes/cart_functions.php).
 * action=add|remove (course=<slug>), plan (plan=plan.pro|plan.elite|plan.genius, or empty to remove), clear,
 * add_item|remove_item (kind=ednet|resource|specialist, ref=<slug or offer id>, months=…, hours=… for specialist; PL-070),
 * addons (PL-084: shown[] and pick[] keys from the /pricing-v2 add-ons checklist; ajax=1 answers in JSON).
 * Goes back to /pricing, /cart or the page the item was added from (return=…), with a short message.
 * Roles: anyone except a child's session (the cart is in the session) · Step 1.3
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$return = (string) ($_POST['return'] ?? '/cart');
if (!preg_match('#^/(cart|pricing(-v2)?|techkids(/courses)?|resource-hub|ednet(\?tab=[a-z]+)?|(learn/techkids|techkids|courses)/course\?slug=[a-z0-9-]+|resource-hub/item\?slug=[a-z0-9-]+)(\#[a-z0-9-]+)?$#', $return)) {
    $return = '/cart';
}
if (!cart_can_shop()) {   // children never shop: a child's session cannot change a cart
    flash('error', t('billing.ask_parent'));
    redirect('/');
}
if (!rate_limit('cart:' . client_ip_hash(), 120, 3600)) {
    flash('error', t('marketing.cart.slow_down'));
    redirect($return);
}
$slug = (string) ($_POST['course'] ?? '');
$course = cart_course_catalogue()[$slug] ?? null;
switch ((string) ($_POST['action'] ?? '')) {
    case 'add':
        if ($course !== null && cart_add_course($slug)) {
            flash('success', t('marketing.cart.added', ['course' => $course['title']]));
        } else {
            flash('error', t($course === null ? 'marketing.cart.not_for_sale' : 'marketing.cart.full', ['n' => CART_MAX_COURSES]));
        }
        break;
    case 'remove':
        cart_remove_course($slug);
        if ($course !== null) {
            flash('success', t('marketing.cart.removed', ['course' => $course['title']]));
        }
        break;
    case 'plan':
        $plan = (string) ($_POST['plan'] ?? '');
        $age = isset($_POST['age']) && ctype_digit((string) $_POST['age']) ? (int) $_POST['age'] : null;   // PL-075: who the plan is for
        if (!cart_set_plan($plan === '' ? null : $plan, isset($_POST['level']) ? (string) $_POST['level'] : null, $age)) {
            flash('error', t('marketing.cart.not_for_sale'));
        }
        break;
    case 'clear':
        cart_clear();
        break;
    case 'add_item':
        $kind = (string) ($_POST['kind'] ?? '');
        $ok = in_array($kind, CART_ITEM_KINDS, true)
            && cart_add_item($kind, (string) ($_POST['ref'] ?? ''), (int) ($_POST['months'] ?? 3), isset($_POST['hours']) ? (int) $_POST['hours'] : null);
        $info = $ok ? cart_item_info(['kind' => $kind, 'ref' => (string) $_POST['ref'], 'months' => (int) ($_POST['months'] ?? 3), 'hours' => isset($_POST['hours']) ? (int) $_POST['hours'] : null]) : null;
        if ($info !== null) {
            flash('success', t('marketing.cart.added', ['course' => $info['title']]));
        } else {
            flash('error', t(count(cart()['items']) >= CART_MAX_ITEMS ? 'marketing.cart.full' : 'marketing.cart.not_for_sale', ['n' => CART_MAX_ITEMS]));
        }
        break;
    case 'addons':   // PL-084: the add-ons checklist — ticked keys are added, unticked ones removed
        $r = cart_sync_addons(array_values((array) ($_POST['shown'] ?? [])), array_values((array) ($_POST['pick'] ?? [])));
        $msg = $r['failed'] > 0 ? t('marketing.cart.full', ['n' => CART_MAX_ITEMS]) : t('pricingv2.addons_saved', ['n' => cart_count()]);
        if (($_POST['ajax'] ?? '') === '1') {   // addons.js: answer in JSON and stay on the page
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store');
            echo json_encode(['ok' => $r['failed'] === 0, 'count' => cart_count(), 'message' => $msg] + $r, JSON_UNESCAPED_UNICODE);
            exit;
        }
        flash($r['failed'] > 0 ? 'error' : 'success', $msg);
        break;
    case 'remove_item':
        $kind = (string) ($_POST['kind'] ?? '');
        if (in_array($kind, CART_ITEM_KINDS, true)) {
            cart_remove_item($kind, (string) ($_POST['ref'] ?? ''));
            flash('success', t('marketing.cart.removed_item'));
        }
        break;
}
redirect($return);
