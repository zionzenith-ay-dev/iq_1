<?php
/** IQSkool — app tokens (/account/api-tokens): create scoped, expiring tokens for the app or scripts; revoke them. Roles: adults · Step 2.6 · docs/API.md §3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/api-tokens', function (array $user): void {
    $tokens = api_tokens_for($user['id']);
    $fresh = $_SESSION['new_api_token'] ?? null;
    unset($_SESSION['new_api_token']);
    [$errors, $old] = form_state('api-token');
    $scopes = (array) trans_raw('account.scopes'); ?>
  <section class="panel">
    <h2 class="panel__title"><?= icon('key') ?> <?= e(t('account.tokens_title')) ?></h2>
    <p class="muted"><?= e(t('account.tokens_lead')) ?></p>
    <?php if (is_string($fresh)): ?>
      <div class="alert alert--success" role="status"><p><?= e(t('account.token_created')) ?></p><p><code class="secret-key"><?= e($fresh) ?></code></p>
        <p class="field__hint"><?= e(t('account.token_example')) ?>: <code>curl -H "Authorization: Bearer <?= e(substr($fresh, 0, 8)) ?>…" <?= e(url('/api/v1/notifications')) ?></code></p></div>
    <?php endif; ?>
    <?php if ($tokens === []): ?><p class="muted"><?= e(t('account.tokens_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($tokens as $tk): $expired = $tk['expires_at'] <= gmdate('Y-m-d H:i:s'); $status = $tk['revoked_at'] ? 'revoked' : ($expired ? 'expired' : 'active'); ?>
      <li class="row-card"><span><strong><?= e($tk['name']) ?></strong> <span class="chip"><?= e(t('account.token_status_' . $status)) ?></span>
        <br><small class="muted"><?= e(t('account.token_prefix')) ?> <code><?= e($tk['prefix']) ?></code> · <?= e(implode(', ', array_map(fn ($s) => $scopes[$s] ?? $s, json_decode((string) $tk['scopes'], true) ?: []))) ?>
          · <?= e(t('account.token_expires')) ?> <?= e(format_date($tk['expires_at'])) ?> · <?= e(t('account.token_last_used')) ?> <?= e($tk['last_used_at'] ? format_date($tk['last_used_at'], 'j M Y H:i') : t('account.token_never')) ?></small></span>
        <?php if ($status === 'active'): ?><form method="post" action="/handlers/api-token-save"><?= csrf_field() ?><input type="hidden" name="action" value="revoke"><input type="hidden" name="id" value="<?= e($tk['id']) ?>">
          <button class="btn btn--secondary btn--sm" type="submit"><?= e(t('account.token_revoke')) ?><span class="visually-hidden"> — <?= e($tk['name']) ?></span></button></form><?php endif; ?></li>
    <?php endforeach; ?></ul>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('account.token_new')) ?></h2>
    <form class="form" method="post" action="/handlers/api-token-save"><?= csrf_field() ?><input type="hidden" name="action" value="create">
      <?php view('partials/field', ['name' => 'name', 'label' => t('account.token_name_label'), 'required' => true, 'errors' => $errors, 'old' => $old]); ?>
      <fieldset class="role-picker"><legend><?= e(t('account.token_scopes_label')) ?></legend>
        <?php foreach ($scopes as $code => $label): ?><label class="check"><input type="checkbox" name="scopes[]" value="<?= e($code) ?>"<?= in_array($code, (array) ($old['scopes'] ?? ['notifications:read']), true) ? ' checked' : '' ?>> <?= e($label) ?> <code><?= e($code) ?></code></label><?php endforeach; ?>
      </fieldset>
      <?php if (isset($errors['scopes'])): ?><p class="field__error"><?= e($errors['scopes']) ?></p><?php endif; ?>
      <?php view('partials/field', ['name' => 'days', 'label' => t('account.token_days_label'), 'type' => 'select', 'errors' => $errors, 'old' => $old + ['days' => '90'],
          'options' => array_combine(API_TOKEN_DAYS, array_map(fn ($d) => t('account.token_days_n', ['n' => $d]), API_TOKEN_DAYS))]); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('account.token_create')) ?></button>
    </form>
  </section>
<?php });
