<?php
/** IQSkool — consents (/safeguarding/consents?q=…): look up a child's consent records (audited) and withdraw one after a dispute. Roles: safeguarding · Step 0.10 · SG-02 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/safeguarding/consents', function (array $user): void {
    $q = trim((string) ($_GET['q'] ?? ''));
    $rows = $q !== '' ? sg_consent_lookup($user, $q) : [];
    $methods = (array) trans_raw('safety.methods'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('check') ?> <?= e(t('safety.consents_title')) ?></h2>
    <p class="muted"><?= e(t('safety.consents_lead')) ?></p>
    <form class="inline-form" method="get" action="/safeguarding/consents">
      <?php view('partials/field', ['name' => 'q', 'label' => t('safety.lookup'), 'errors' => [], 'old' => ['q' => $q]]); ?>
      <button class="btn btn--secondary" type="submit"><?= e(t('safety.search')) ?></button>
    </form>
  </section>
  <?php if ($q !== ''): ?>
  <section class="panel">
    <?php if ($rows === []): ?><p class="muted"><?= e(t('safety.no_consents')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $c): $active = $c['revoked_at'] === null; ?>
      <li class="row-card"><span><strong><?= e($c['learner_name']) ?></strong> · <?= e(t('safety.scope')) ?>: <?= e($c['scope']) ?> · <span class="chip"><?= e(t($active ? 'safety.active' : 'safety.revoked')) ?></span>
        <br><small class="muted"><?= e(t('safety.method')) ?>: <?= e($methods[$c['method']] ?? $c['method']) ?> · <?= e(t('safety.granted')) ?> <?= e(format_date($c['granted_at'])) ?>
          <?= $c['revoked_at'] ? ' · ' . e(t('safety.revoked')) . ' ' . e(format_date($c['revoked_at'])) : '' ?> · <?= e(t('safety.policy')) ?>: <?= e(trim(($c['policy'] ?? '') . ' ' . ($c['version'] ?? ''))) ?>
          · <?= e((string) $c['guardian_email']) ?></small></span>
        <?php if ($active): ?>
        <details class="row-card__more"><summary><?= e(t('safety.revoke')) ?></summary>
          <form class="form" method="post" action="/handlers/safeguarding-action"><?= csrf_field() ?><input type="hidden" name="action" value="revoke_consent">
            <input type="hidden" name="consent" value="<?= e($c['id']) ?>"><input type="hidden" name="q" value="<?= e($q) ?>">
            <p class="field__hint"><?= e(t('safety.revoke_note')) ?></p>
            <div class="field"><label for="reason-<?= e($c['id']) ?>"><?= e(t('safety.reason')) ?></label><input id="reason-<?= e($c['id']) ?>" name="reason" required minlength="5"></div>
            <button class="btn btn--primary btn--sm" type="submit"><?= e(t('safety.revoke')) ?></button>
          </form></details>
        <?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
  <?php endif; ?>
<?php });
