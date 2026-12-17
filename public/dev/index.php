<?php
/**
 * IQSkool — Developer dashboard (/dev), overview page: machine facts at a glance, one-click demo sign-in, demo
 * credentials, walkthroughs and the user guides. The sidebar (templates/dev-layout.php) leads to Demo sign-in
 * (/dev/login), Environment and commands (/dev/environment) and every guide (/dev/guides). For developers and testers only. Linked quietly from the sign-in page. Local and staging only
 * (404 in production); on staging a developer key (DEV_ACCESS_KEY) is entered once and kept in a signed cookie for
 * 12 hours. Step 0.7 · docs/local-setup.md §5 · docs/security-qa-checklist.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (!dev_hub_enabled()) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    require_post();
    if (($_POST['action'] ?? '') === 'lock') {
        setcookie(DEV_ACCESS_COOKIE, '', ['expires' => 1, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax']);
        flash('success', t('dev.locked'));
        redirect('/login');
    }
    if (!rate_limit('dev-unlock:' . client_ip_hash(), 5, 900)) {
        flash('error', t('dev.too_many'));
    } elseif (dev_unlock((string) ($_POST['key'] ?? ''))) {
        flash('success', t('dev.unlocked'));
    } else {
        flash('error', t('dev.bad_key'));
    }
    redirect('/dev');
}
csrf_token();
$ok = dev_access_ok();
$info = $ok ? dev_env_info() : [];

dev_page(['title' => t('dev.title'), 'current' => '/dev'], function () use ($ok, $info): void { ?>
  <h1><?= e($ok ? t('dev.dashboard') : t('dev.title')) ?></h1>
  <?php if (!$ok): ?>
  <section class="dev-card" aria-labelledby="dev-unlock"><h2 id="dev-unlock"><?= e(t('dev.unlock_title')) ?></h2>
    <p class="muted"><?= e(t('dev.unlock_lead')) ?></p>
    <form class="form" method="post" action="/dev" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="action" value="unlock">
      <?php view('partials/field', ['name' => 'key', 'label' => t('dev.key'), 'type' => 'password', 'errors' => [], 'old' => [], 'required' => true, 'autocomplete' => 'off']); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('dev.unlock')) ?></button></form></section>
  <?php return; endif; ?>
  <p class="muted"><?= e(t('dev.lead')) ?></p>

  <ul class="dev-stats">
    <li><small><?= e(t('dev.stats.env')) ?></small><strong><?= e($info['env']) ?></strong></li>
    <li><small><?= e(t('dev.stats.migrations')) ?></small><strong><?= e((string) $info['migrations']) ?></strong></li>
    <li><small><?= e(t('dev.stats.demo_users')) ?></small><strong><?= e((string) $info['demo_users']) ?></strong></li>
    <li><small><?= e(t('dev.stats.paystack')) ?></small><strong><?= e($info['paystack']) ?></strong></li>
  </ul>

  <section class="dev-card" aria-labelledby="dev-quick"><h2 id="dev-quick"><?= e(t('dev.quick_title')) ?></h2>
    <?php view('partials/demo-bar', ['variant' => 'panel']); ?>
    <p><a class="btn btn--secondary btn--sm" href="/dev/login"><?= e(t('dev.all_accounts')) ?></a></p></section>

  <section class="dev-card" aria-labelledby="dev-creds"><h2 id="dev-creds"><?= e(t('dev.creds_title')) ?></h2>
    <dl class="dl-grid"><?php foreach (t_list('dev.creds') as [$label, $value]): ?><dt><?= e($label) ?></dt><dd><code><?= e($value) ?></code></dd><?php endforeach; ?></dl></section>

  <section class="dev-card" aria-labelledby="dev-ref"><h2 id="dev-ref"><?= e(t('dev.ref_title')) ?></h2>
    <p class="muted"><?= e(t('dev.ref_lead')) ?></p>
    <ul class="dev-guides"><?php foreach (t_list('dev.refs') as $r): ?><li><a href="<?= e($r['href']) ?>"><?= icon($r['icon']) ?><span><strong><?= e($r['title']) ?></strong><small><?= e($r['note']) ?></small></span></a></li><?php endforeach; ?></ul></section>

  <section class="dev-card" aria-labelledby="dev-guides"><h2 id="dev-guides"><?= e(t('dev.guides_title')) ?></h2>
    <p class="muted"><?= e(t('dev.guides_lead')) ?></p>
    <ul class="dev-guides"><?php foreach (dev_guides() as $slug => $g): ?><li><a href="/dev/guides?doc=<?= e($slug) ?>"><?= icon('book') ?><span><strong><?= e($g['title']) ?></strong><small><?= e($g['group']) ?></small></span></a></li><?php endforeach; ?></ul></section>

  <section class="dev-card" aria-labelledby="dev-walk"><h2 id="dev-walk"><?= e(t('dev.walk_title')) ?></h2>
    <div class="table-wrap"><table class="table"><thead><tr><th scope="col"><?= e(t('dev.walk_flow')) ?></th><th scope="col"><?= e(t('dev.walk_steps')) ?></th><th scope="col"><?= e(t('dev.walk_see')) ?></th></tr></thead><tbody>
      <?php foreach (t_list('dev.walks') as [$flow, $steps, $see]): ?><tr><th scope="row"><?= e($flow) ?></th><td><?= e($steps) ?></td><td><?= e($see) ?></td></tr><?php endforeach; ?>
    </tbody></table></div></section>
<?php });
