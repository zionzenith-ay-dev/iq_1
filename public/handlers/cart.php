<?php
/**
 * IQSkool — POST /handlers/cart: change the cart (includes/cart_functions.php).
 * action=add|remove (course=<slug>), plan (plan=plan.pro|plan.elite|plan.genius, or empty to remove), clear.
 * Goes back to /pricing#course-fees, /cart or a TechKids course page (return=…), with a short message.
 * Roles: anyone (the cart is in the session) · Step 1.3
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$return = (string) ($_POST['return'] ?? '/cart');
if (!preg_match('#^/(cart|pricing|learn/techkids/course\?slug=[a-z0-9-]+)(\#[a-z-]+)?$#', $return)) {
    $return = '/cart';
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
        if (!cart_set_plan($plan === '' ? null : $plan)) {
            flash('error', t('marketing.cart.not_for_sale'));
        }
        break;
    case 'clear':
        cart_clear();
        break;
}
redirect($return);
