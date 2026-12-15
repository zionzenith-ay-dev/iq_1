<?php
/**
 * IQSkool — Resource Hub item (/resource-hub/item?slug=). Own items: plan inclusion or price; a paid learner item has
 * an "Add to cart" box with 3, 6 or 12 months (PL-070).
 * Partner picks: disclosure always; the partner link only for signed-in adults (never learners or visitors),
 * through /api/v1/resource-hub/affiliate-click (step 2.7) so clicks are tracked without personal data.
 * Roles: public · Step 0.6 · Spec: docs/resource-hub.md §4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

$slug = (string) ($_GET['slug'] ?? '');
$item = preg_match('/^[a-z0-9-]{2,100}$/', $slug) ? site_safe(fn () => rh_item($slug), null) : null;
if ($item === null) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
csrf_token();   // start the session before any output (the "Add to cart" box posts a CSRF token, PL-070)
public_page(['key' => 'resource-item', 'title' => $item['title'] . ' — Resource Hub | IQSkool', 'description' => $item['summary']], function () use ($item): void {
    $isAffiliate = $item['ownership'] === 'affiliate'; ?>
<section class="hero hero--module hero--resources"><div class="container">
  <p class="eyebrow"><a href="/resource-hub">Resource Hub</a> · <?= e($item['category_name']) ?></p>
  <span class="badge badge--<?= $isAffiliate ? 'affiliate' : 'own' ?>"><?= e(t('marketing.resources.' . $item['ownership'])) ?></span>
  <?php if ($item['status'] === 'coming_soon'): ?><span class="badge badge--muted"><?= e(t('marketing.resources.coming_soon')) ?></span><?php endif; ?>
  <h1><?= e($item['title']) ?></h1>
  <p class="lead"><?= e($item['summary']) ?></p>
  <table class="table"><tbody>
    <?php if ($item['creator']): ?><tr><th scope="row"><?= e(t('marketing.resources.by')) ?></th><td><?= e($item['creator']) ?></td></tr><?php endif; ?>
    <tr><th scope="row"><?= e(t('marketing.resources.for_ages')) ?></th><td><?= e($item['min_age']) ?>–<?= e($item['max_age']) ?></td></tr>
    <tr><th scope="row"><?= e(t('marketing.resources.format')) ?></th><td><?= e(strtoupper(str_replace('_', ' ', $item['format']))) ?></td></tr>
  </tbody></table>
  <?php if (!$isAffiliate && $item['status'] === 'published'): ?>
    <?php if ($item['included_in_tier']): ?><p><strong><?= e(t('marketing.resources.included', ['tier' => t('common.tiers.' . $item['included_in_tier'])])) ?></strong></p><?php endif; ?>
    <?php if ($item['price_minor'] !== null): ?><p><strong><?= $item['currency'] === 'NGN' ? t_money('marketing.resources.price', ['price' => (int) $item['price_minor']]) : e(t('marketing.resources.price', ['price' => format_money((int) $item['price_minor'], (string) $item['currency'])])) ?></strong> <span class="muted">(<?= e(t('billing.term_short.3')) ?>)</span></p>
      <p class="muted"><?= e(t('billing.buy_resource')) ?>: <?php foreach (billing_terms() as $m): ?><?= e(t('billing.term_short.' . $m)) ?> <?= money_html(billing_term_amount((int) $item['price_minor'], $m)) ?><?= $m !== 12 ? ' · ' : '' ?><?php endforeach; ?></p>
      <?php $paid = site_safe(fn () => rh_paid_items(), [])[$item['slug']] ?? null;
      if ($paid !== null):   // PL-070: into the cart from the item's own page (children get an "ask a parent" note instead)
        view('partials/buy-box', ['kind' => 'resource', 'ref' => $item['slug'], 'title' => $item['title'], 'prices' => $paid['prices'], 'return' => '/resource-hub/item?slug=' . $item['slug']]);
      elseif (current_user()): ?>
      <form class="form form--inline" method="post" action="/handlers/resource-purchase"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($item['slug']) ?>">
        <div class="field"><label for="rp-months"><?= e(t('billing.term')) ?></label><select id="rp-months" name="months"><?php foreach (billing_terms() as $m): ?><option value="<?= e((string) $m) ?>"><?= e(t('billing.term_short.' . $m)) ?></option><?php endforeach; ?></select></div>
        <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('billing.buy')) ?></button></div></form>
      <?php else: ?><a class="btn btn--primary" href="/login"><?= e(t('billing.buy')) ?></a><?php endif; ?>
    <?php endif; ?>
    <?php $me = current_user(); $schools = $me && in_array('school', $me['roles'], true) && $item['audience'] === 'learner' ? school_orgs($me) : [];
    if ($schools !== [] && ($item['included_in_tier'] !== null || $item['price_minor'] === null)): $classes = []; foreach ($schools as $o) { foreach (school_classes($o['id']) as $c) { $classes[$o['id'] . '|' . $c['id']] = $o['name'] . ' — ' . $c['name']; } } ?>
      <?php if ($classes !== []): ?>
      <form class="form form--inline" method="post" action="/handlers/library-grant"><?= csrf_field() ?><input type="hidden" name="slug" value="<?= e($item['slug']) ?>">
        <div class="field"><label for="lg-class"><?= e(t('school.lg_class')) ?></label><select id="lg-class" name="class"><?php foreach ($classes as $k => $label): ?><option value="<?= e($k) ?>"><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('school.lg_give')) ?></button></div></form>
      <?php endif; ?>
    <?php endif; ?>
  <?php endif; ?>
  <?php if ($isAffiliate): ?>
    <p class="disclosure"><?= e(t('marketing.resources.disclosure')) ?></p>
    <?php if (rh_can_see_affiliate_links()): ?>
      <a class="btn btn--primary" rel="sponsored noopener" href="/api/v1/resource-hub/affiliate-click?item=<?= e(rawurlencode($item['slug'])) ?>"><?= e(t('common.actions.learn_more')) ?></a>
    <?php else: ?><p class="muted"><?= e(t('marketing.resources.adults_only')) ?></p><?php endif; ?>
  <?php endif; ?>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
});
