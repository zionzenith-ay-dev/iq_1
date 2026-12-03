<?php
/**
 * IQSkool — DEMO one-click sign-in (/dev/login): local and staging only. Lists every seeded @demo.iqskool.com account
 * (learners, parents, educators, schools, judges, sponsors, authors and staff) and the demo children, and signs in as
 * any of them in one click — the same session, roles and home page as a real sign-in, without the password or the staff
 * 2FA code. Two Paystack demo families go straight to a Pro checkout (mock gateway locally, Paystack test mode when a
 * test key is set). 404 in production. Step 0.7 · docs/local-setup.md §5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (!dev_hub_enabled()) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
if (!dev_access_ok()) {   // developers only: enter the key on /dev first
    redirect('/dev');
}
header('Cache-Control: no-store');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post();
    $to = demo_quick_login((string) ($_POST['kind'] ?? 'user'), (string) ($_POST['id'] ?? ''));
    if ($to === null) {
        flash('error', t('auth.demo.not_demo'));
        redirect('/dev/login');
    }
    $pay = demo_pay_checkout((string) ($_POST['pay'] ?? ''));
    redirect($pay ?? $to);
}
csrf_token();
$accounts = demo_accounts();
$families = DEMO_PAY_FAMILIES;
$groups = [];
foreach ($accounts['adults'] as $a) {
    if (isset($families[$a['email']])) {
        continue;
    }
    $groups[$a['staff'] ? 'staff' : ($a['role_primary'] === 'learner' ? 'learners' : 'adults')][] = $a;
}
$mode = paystack_mode();

auth_page(['key' => 'dev-login', 'title' => t('auth.demo.title') . ' | IQSkool', 'aside' => 'none'], function () use ($accounts, $groups, $families, $mode): void { ?>
  <h1><?= e(t('auth.demo.title')) ?></h1>
  <p class="alert alert--warning" role="status"><?= e(t('auth.demo.warning')) ?></p>
  <p class="muted"><?= e(t('auth.demo.lead')) ?></p>

  <section aria-labelledby="demo-pay"><h2 id="demo-pay"><?= e(t('auth.demo.pay_title')) ?></h2>
    <p class="muted"><?= e(t($mode === 'live' ? 'auth.demo.pay_live' : 'auth.demo.pay_mock')) ?></p>
    <?php if ($mode === 'live'): ?><p class="field__hint"><?= e(t('auth.demo.test_card')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($families as $email => $f): ?>
      <li class="row-card"><span><strong><?= e($f['parent']) ?></strong> · <?= e(t('auth.demo.child', ['name' => $f['child']])) ?><br><small class="muted"><?= e($email) ?></small></span>
        <form class="form form--inline" method="post" action="/dev/login"><?= csrf_field() ?><input type="hidden" name="kind" value="user"><input type="hidden" name="id" value="<?= e($email) ?>"><input type="hidden" name="pay" value="<?= e($email) ?>">
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('auth.demo.pay_button')) ?><span class="visually-hidden"> — <?= e($f['parent']) ?></span></button></form>
        <form class="form form--inline" method="post" action="/dev/login"><?= csrf_field() ?><input type="hidden" name="kind" value="user"><input type="hidden" name="id" value="<?= e($email) ?>">
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('auth.demo.sign_in')) ?><span class="visually-hidden"> — <?= e($f['parent']) ?></span></button></form></li>
    <?php endforeach; ?></ul></section>

  <?php foreach (['learners', 'adults', 'staff'] as $g): if (empty($groups[$g])) { continue; } ?>
  <section aria-labelledby="demo-<?= e($g) ?>"><h2 id="demo-<?= e($g) ?>"><?= e(t('auth.demo.group_' . $g)) ?></h2>
    <ul class="list-plain"><?php foreach ($groups[$g] as $a): ?>
      <li class="row-card"><span><strong><?= e($a['display_name']) ?></strong> <?php foreach ($a['roles'] as $r): ?><span class="chip"><?= e($r) ?></span> <?php endforeach; ?><br><small class="muted"><?= e($a['email']) ?></small></span>
        <form class="form form--inline" method="post" action="/dev/login"><?= csrf_field() ?><input type="hidden" name="kind" value="user"><input type="hidden" name="id" value="<?= e($a['email']) ?>">
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('auth.demo.sign_in')) ?><span class="visually-hidden"> — <?= e($a['display_name']) ?></span></button></form></li>
    <?php endforeach; ?></ul></section>
  <?php endforeach; ?>

  <?php if ($accounts['children'] !== []): ?>
  <section aria-labelledby="demo-children"><h2 id="demo-children"><?= e(t('auth.demo.group_children')) ?></h2>
    <ul class="list-plain"><?php foreach ($accounts['children'] as $c): ?>
      <li class="row-card"><span><strong><?= e($c['display_name']) ?></strong> <span class="chip"><?= e(t('bands.names.' . $c['band'])) ?></span><br><small class="muted"><?= e(t('auth.demo.child_of', ['email' => $c['guardian_email'], 'method' => $c['method']])) ?></small></span>
        <form class="form form--inline" method="post" action="/dev/login"><?= csrf_field() ?><input type="hidden" name="kind" value="child"><input type="hidden" name="id" value="<?= e($c['id']) ?>">
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('auth.demo.sign_in')) ?><span class="visually-hidden"> — <?= e($c['display_name']) ?></span></button></form></li>
    <?php endforeach; ?></ul></section>
  <?php endif; ?>
  <p class="auth__links"><a href="/login"><?= e(t('auth.demo.normal_login')) ?></a></p>
<?php });
