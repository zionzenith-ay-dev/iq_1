<?php /** IQSkool — Service status (/status): live checks of web, database and cache. Returns 503 when a dependency is down. Step 0.6 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$checks = site_status();
$allOk = !in_array(false, $checks, true);
if (!$allOk) {
    http_response_code(503);
}
header('Cache-Control: no-store');
public_page(['key' => 'status', 'title' => t('marketing.status.meta.title') . ' | IQSkool', 'description' => t('marketing.status.meta.description'), 'noindex' => true], function () use ($checks, $allOk): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('marketing.status.title')) ?></h1>
  <p class="lead <?= $allOk ? 'status-ok' : 'status-down' ?>"><?= e(t($allOk ? 'marketing.status.all_ok' : 'marketing.status.issues')) ?></p>
  <ul class="status-list">
    <?php foreach ($checks as $name => $ok): ?>
      <li><span><?= e(t('marketing.status.components.' . $name)) ?></span><span class="<?= $ok ? 'status-ok' : 'status-down' ?>"><?= e(t($ok ? 'marketing.status.ok' : 'marketing.status.down')) ?></span></li>
    <?php endforeach; ?>
  </ul>
  <p class="muted"><?= e(t('marketing.status.checked', ['time' => format_date(gmdate('Y-m-d H:i:s'), 'j M Y H:i')])) ?></p>
</div></section>
<?php });
