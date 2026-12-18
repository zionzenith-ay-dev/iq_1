<?php
/**
 * IQSkool — finance: tutoring escrow (/finance/escrow): money held for classes not yet delivered, releases waiting for the
 * family's dispute window, open disputes to resolve (release to the educator or refund the family), freeze a hold, and
 * run the release-and-close job now (it also runs nightly: scripts/escrow-run.php). Roles: finance, admin · Step 4.x
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/finance/escrow', function (array $user): void {
    $o = escrow_finance_overview(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('escrow.finance_title')) ?></h2><p class="muted"><?= e(t('escrow.finance_lead')) ?></p>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_open_holds')) ?></p><p class="stat__value"><?= e((string) $o['holds']) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_held_all')) ?></p><p class="stat__value"><?= e(format_money($o['held'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_waiting_all', ['n' => $o['waiting_n']])) ?></p><p class="stat__value"><?= e(format_money($o['waiting'])) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('escrow.stat_disputes')) ?></p><p class="stat__value"><?= e((string) count($o['disputes'])) ?></p></div>
    </div>
    <form method="post" action="/handlers/escrow-run"><?= csrf_field() ?><button class="btn btn--primary" type="submit"><?= e(t('escrow.run_now')) ?></button></form>
    <p class="field__hint"><?= e(t('escrow.run_hint')) ?></p></section>

  <section class="panel" id="disputes"><h2 class="panel__title"><?= e(t('escrow.disputes_title')) ?></h2>
    <?php if ($o['disputes'] === []): ?><p class="muted"><?= e(t('escrow.no_disputes')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($o['disputes'] as $d): ?>
      <li class="row-card row-card--block"><p><strong><?= e(escrow_ref_label($d)) ?></strong> · <?= e(t('escrow.sources.' . $d['source_type'])) ?> · <?= e((string) $d['learner_name']) ?> — <?= e($d['tutor_name']) ?> · <?= e(format_money((int) $d['gross_minor'])) ?></p>
        <p><?= e(t('escrow.raised_by', ['name' => $d['payer_name']])) ?>: “<?= e((string) $d['dispute_reason']) ?>”</p>
        <form class="inline-form" method="post" action="/handlers/escrow-resolve"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($d['id']) ?>">
          <div class="field"><label for="rs-<?= e($d['id']) ?>"><?= e(t('escrow.resolution')) ?></label><input id="rs-<?= e($d['id']) ?>" name="note" maxlength="500" required></div>
          <button class="btn btn--primary btn--sm" type="submit" name="decision" value="release"><?= e(t('escrow.resolve_release')) ?></button>
          <button class="btn btn--secondary btn--sm" type="submit" name="decision" value="refund"><?= e(t('escrow.resolve_refund')) ?></button></form></li>
    <?php endforeach; ?></ul></section>

  <section class="panel"><h2 class="panel__title"><?= e(t('escrow.holds')) ?></h2>
    <?php if ($o['list'] === []): ?><p class="muted"><?= e(t('escrow.no_holds')) ?></p><?php else: ?>
    <table class="table"><caption class="visually-hidden"><?= e(t('escrow.holds')) ?></caption><thead><tr><th><?= e(t('escrow.col_for')) ?></th><th><?= e(t('market.tutor')) ?></th><th><?= e(t('escrow.col_kind')) ?></th><th class="num"><?= e(t('escrow.col_delivered')) ?></th><th class="num"><?= e(t('escrow.col_held')) ?></th><th><?= e(t('escrow.col_closes')) ?></th><th><?= e(t('escrow.col_status')) ?></th></tr></thead><tbody>
      <?php foreach ($o['list'] as $h): ?><tr><td><?= e((string) $h['learner_name']) ?></td><td><?= e($h['tutor_name']) ?></td><td><?= e(t('escrow.sources.' . $h['source_type'])) ?></td>
        <td class="num"><?= e(t('escrow.units.' . $h['unit'], ['n' => (int) $h['units_released'], 'of' => (int) $h['units_total']])) ?></td><td class="num"><?= e(format_money(escrow_held_minor($h))) ?></td>
        <td><?= e(format_date($h['closes_on'])) ?></td>
        <td><form method="post" action="/handlers/escrow-freeze"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($h['id']) ?>"><input type="hidden" name="freeze" value="<?= $h['status'] === 'frozen' ? '0' : '1' ?>">
          <span class="chip"><?= e(t('escrow.statuses.' . $h['status'])) ?></span> <button class="btn btn--ghost btn--sm" type="submit"><?= e(t($h['status'] === 'frozen' ? 'escrow.unfreeze' : 'escrow.freeze')) ?></button></form></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?></section>
<?php });
