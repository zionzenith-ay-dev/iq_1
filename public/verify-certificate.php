<?php
/**
 * IQSkool — public certificate verification (/verify-certificate?code=…): checks EdNet course certificates (Ed25519
 * signature, not revoked or expired) and Olympiad certificates. Roles: public · Step 2.4 / 3.1
 */
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';

$code = strtoupper(trim((string) ($_GET['code'] ?? '')));
$result = $code !== '' && rate_limit('verify-cert:' . bin2hex(client_ip_hash()), 60, 3600) ? cred_verify($code) : null;
public_page(['key' => 'verify-certificate', 'title' => t('cpd.verify_title') . ' | IQSkool', 'description' => t('cpd.verify_lead'), 'css' => ['dashboard']],
    function () use ($code, $result): void { ?>
<section class="section"><div class="container prose">
  <h1><?= e(t('cpd.verify_title')) ?></h1>
  <p class="lead"><?= e(t('cpd.verify_lead')) ?></p>
  <form class="report-controls" method="get" action="/verify-certificate">
    <?php view('partials/field', ['name' => 'code', 'label' => t('cpd.verify_code'), 'errors' => [], 'old' => ['code' => $code], 'autocomplete' => 'off']); ?>
    <button class="btn btn--primary" type="submit"><?= e(t('cpd.verify_submit')) ?></button>
  </form>
  <?php if ($code !== '' && $result === null): ?>
    <div class="alert alert--error" role="status"><?= e(t('cpd.verify_not_found')) ?></div>
  <?php elseif ($result !== null): ?>
    <div class="panel">
      <p><span class="chip <?= $result['valid'] ? 'chip--win' : 'chip--loss' ?>"><?= icon($result['valid'] ? 'shield' : 'alert') ?> <?= e(t($result['valid'] ? 'cpd.verify_valid' : 'cpd.verify_invalid')) ?></span>
        <?= !empty($result['reason']) ? e(t('cpd.reasons.' . $result['reason'])) : '' ?></p>
      <table class="table"><tbody>
        <tr><th><?= e(t('cpd.holder')) ?></th><td><?= e($result['holder']) ?></td></tr>
        <tr><th><?= e(t('cpd.credential')) ?></th><td><?= e($result['details']['course'] ?? $result['title']) ?></td></tr>
        <tr><th><?= e(t('cpd.issued_on')) ?></th><td><?= e(format_date(str_replace(['T', 'Z'], [' ', ''], (string) $result['issued_at']))) ?></td></tr>
        <?php if ($result['kind'] === 'olympiad'): ?>
          <tr><th><?= e(t('cpd.olympiad_award')) ?></th><td><?= e($result['details']['award'] ? t('report.awards.' . $result['details']['award']) : '—') ?></td></tr>
          <tr><th><?= e(t('cpd.olympiad_score')) ?></th><td><?= e(round((float) $result['details']['score'], 1) . ' / ' . round((float) $result['details']['max_score'])) ?></td></tr>
          <tr><th><?= e(t('cpd.olympiad_rank')) ?></th><td><?= e($result['details']['rank'] . ' / ' . $result['details']['participants']) ?></td></tr>
        <?php else: ?>
          <tr><th><?= e(t('cpd.my_hours')) ?></th><td><?= e($result['details']['cpd_hours'] ?? '—') ?></td></tr>
        <?php endif; ?>
      </tbody></table>
      <?php if ($result['kind'] === 'ednet'): ?><p><a href="/certificate?code=<?= e($code) ?>"><?= e(t('cpd.view_certificate')) ?></a></p><?php endif; ?>
    </div>
  <?php endif; ?>
</div></section>
<?php });
