<?php
/** Payout table. Vars: $payouts (rows), $showTutor (bool) */
declare(strict_types=1);
?>
<?php if ($payouts === []): ?><p class="muted"><?= e(t('market.no_earnings')) ?></p><?php else: ?>
<table class="table"><thead><tr><?php if ($showTutor): ?><th><?= e(t('market.tutor')) ?></th><?php endif; ?><th><?= e(t('market.period')) ?></th><th><?= e(t('market.source')) ?></th><th class="num"><?= e(t('market.amount')) ?></th><th><?= e(t('market.status')) ?></th></tr></thead><tbody>
  <?php foreach ($payouts as $p): ?><tr><?php if ($showTutor): ?><td><?= e($p['tutor_name'] ?? '') ?></td><?php endif; ?><td><?= e($p['period']) ?></td><td><?= e(t('market.sources.' . $p['source_type'])) ?></td>
    <td class="num"><?= e(format_money((int) $p['amount_minor'])) ?></td><td><span class="chip"><?= e(t('market.payout_statuses.' . $p['status'])) ?></span></td></tr><?php endforeach; ?>
</tbody></table><?php endif; ?>
