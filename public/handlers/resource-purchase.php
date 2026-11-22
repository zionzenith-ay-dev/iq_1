<?php
/**
 * IQSkool — POST /handlers/resource-purchase: start buying an IQSkool Resource Hub item for the chosen term; sends the
 * buyer to the checkout review (choose who it is for, then pay). Adults only. Roles: any signed-in adult · Step 2.7
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_login();
$slug = (string) ($_POST['slug'] ?? '');
if (!empty($user['is_child']) || ($user['active_role'] ?? '') === 'learner') {
    flash('error', t('billing.ask_parent'));
    redirect('/resource-hub/item?slug=' . rawurlencode($slug));
}
$months = (int) ($_POST['months'] ?? 3);
$item = preg_match('/^[a-z0-9-]{2,100}$/', $slug) ? rh_item($slug) : null;
if ($item === null || $item['ownership'] !== 'own' || $item['price_minor'] === null || !in_array($months, billing_terms(), true)) {
    flash('error', t('billing.not_for_sale'));
    redirect('/resource-hub');
}
redirect('/checkout?' . http_build_query(['type' => 'resource', 'slug' => $slug, 'months' => $months]));
