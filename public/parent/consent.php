<?php
/**
 * IQSkool — consents (/parent/consent): every consent given for each child (account, AI helper, sharing with classes,
 * voice), with its policy version and history, and a button to withdraw it (posts to /handlers/parent-consent-revoke).
 * Roles: parent · Step 1.5 · docs/privacy-engineering.md §3
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/consent', function (array $user): void {
    $all = parent_consents($user);
    $scopes = t_list('parent.cn_scope'); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('parent.cn_title')) ?></h2><p class="muted"><?= e(t('parent.cn_lead')) ?></p></section>
  <?php if ($all === []): ?><section class="panel panel--empty"><?= icon('users', 'panel__empty-icon') ?><p><?= e(t('parent.no_children')) ?></p></section><?php endif; ?>
  <?php foreach ($all as $row): $c = $row['child']; ?>
    <section class="panel" aria-labelledby="cn-<?= e($c['id']) ?>"><h3 class="panel__title" id="cn-<?= e($c['id']) ?>"><?= e($c['display_name']) ?></h3>
      <?php if ($row['records'] === []): ?><p class="muted"><?= e(t('parent.cn_none')) ?></p><?php else: ?>
      <ul class="list-plain">
        <?php foreach ($row['records'] as $r): ?>
          <li class="row-card">
            <span><strong><?= e($scopes[$r['scope']] ?? $r['scope']) ?></strong><br>
              <small class="muted"><?= e(t('parent.cn_granted', ['date' => format_date((string) $r['granted_at'])])) ?><?= $r['revoked_at'] ? ' · ' . e(t('parent.cn_revoked', ['date' => format_date((string) $r['revoked_at'])])) : '' ?><?= $r['policy'] ? ' · ' . e(t('parent.cn_policy', ['policy' => $r['policy'], 'version' => $r['version']])) : '' ?></small></span>
            <?php if ($r['revoked_at'] === null && isset($scopes[$r['scope']])): ?>
              <form method="post" action="/handlers/parent-consent-revoke"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($r['id']) ?>">
                <button class="btn btn--secondary btn--sm" type="submit" data-confirm="<?= e(t('parent.cn_confirm')) ?>"><?= e(t('parent.cn_withdraw')) ?><span class="visually-hidden"> — <?= e(($scopes[$r['scope']] ?? $r['scope']) . ', ' . $c['display_name']) ?></span></button></form>
            <?php else: ?><span class="chip"><?= e(t('parent.cn_revoked', ['date' => format_date((string) $r['revoked_at'])])) ?></span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul><?php endif; ?>
    </section>
  <?php endforeach; ?>
<?php });
