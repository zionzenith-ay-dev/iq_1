<?php
/**
 * IQSkool — Developer dashboard: Environment and commands (/dev/environment). Facts about this machine (no secrets),
 * the everyday commands, developer tools and the developer docs in the repository. Local and staging only (404 in
 * production); needs the developer key where one is set. docs/local-setup.md §5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

if (!dev_hub_enabled()) {
    http_response_code(404);
    require IQS_ROOT . '/public/errors/404.php';
    exit;
}
if (!dev_access_ok()) {
    redirect('/dev');
}
header('Cache-Control: no-store');
$info = dev_env_info();

dev_page(['title' => t('dev.nav.environment'), 'current' => '/dev/environment'], function () use ($info): void { ?>
  <h1><?= e(t('dev.nav.environment')) ?></h1>
  <section class="dev-card" aria-labelledby="dev-env"><h2 id="dev-env"><?= e(t('dev.env_title')) ?></h2>
    <dl class="dl-grid"><?php foreach ($info as $k => $v): if ($k === 'last_migration') { continue; } ?><dt><?= e(t('dev.env.' . $k)) ?></dt><dd><?= e(is_bool($v) ? t($v ? 'dev.yes' : 'dev.no') : ($k === 'migrations' ? $v . ' (' . $info['last_migration'] . ')' : $v)) ?></dd><?php endforeach; ?></dl></section>

  <section class="dev-card" aria-labelledby="dev-cmd"><h2 id="dev-cmd"><?= e(t('dev.cmd_title')) ?></h2>
    <dl class="dl-grid"><?php foreach (t_list('dev.cmds') as [$label, $cmd]): ?><dt><?= e($label) ?></dt><dd><code><?= e($cmd) ?></code></dd><?php endforeach; ?></dl></section>

  <section class="dev-card" aria-labelledby="dev-tools"><h2 id="dev-tools"><?= e(t('dev.tools_title')) ?></h2>
    <ul><?php foreach (t_list('dev.tools') as [$path, $label]): ?><li><a href="<?= e($path) ?>"><?= e($path) ?></a> — <?= e($label) ?></li><?php endforeach; ?></ul>
    <h3><?= e(t('dev.docs_title')) ?></h3>
    <ul><?php foreach (t_list('dev.docs') as [$path, $label]): $slug = basename($path, '.md'); ?>
      <li><?php if (isset(dev_guides()[$slug])): ?><a href="/dev/guides?doc=<?= e($slug) ?>"><code><?= e($path) ?></code></a><?php else: ?><code><?= e($path) ?></code><?php endif; ?> — <?= e($label) ?></li>
    <?php endforeach; ?></ul></section>
<?php });
