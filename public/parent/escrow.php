<?php
/**
 * IQSkool — payments held (/parent/escrow): what the family paid for tutoring, eTutoring and mentoring is held by IQSkool
 * and released to the educator one delivered class at a time. Families see each class released, can raise a problem
 * within the dispute window, and see what came back for classes not delivered. Roles: parent · Step 4.x · docs/billing.md §9e
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/escrow', function (array $user): void {
    $holds = escrow_holds_for_payer($user['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('escrow.family_title')) ?></h2><p class="muted"><?= e(t('escrow.family_lead', ['hours' => (int) config('payments.escrow.dispute_hours', 48)])) ?></p>
    <?php if ($holds === []): ?><p class="muted"><?= e(t('escrow.family_none')) ?></p>
      <p><a class="btn btn--primary" href="/parent/tutors"><?= e(t('escrow.find_tutor')) ?></a> <a class="btn btn--secondary" href="/parent/etutoring#specialists"><?= e(t('escrow.find_mentor')) ?></a></p><?php endif; ?></section>
  <?php foreach ($holds as $h): $entries = escrow_entries($h['id']); ?>
    <section class="panel"><h2 class="panel__title"><?= e(t('escrow.sources.' . $h['source_type'])) ?> · <?= e((string) $h['learner_name']) ?> — <?= e($h['tutor_name']) ?></h2>
      <p><?= e(t('escrow.family_summary', ['paid' => format_money((int) $h['total_minor']), 'held' => format_money(escrow_held_minor($h)), 'back' => format_money((int) $h['refunded_minor'])])) ?>
        · <?= e(t('escrow.units.' . $h['unit'], ['n' => (int) $h['units_released'], 'of' => (int) $h['units_total']])) ?> · <span class="chip"><?= e(t('escrow.statuses.' . $h['status'])) ?></span></p>
      <?php if ($entries !== []): ?><ul class="list-plain">
        <?php foreach ($entries as $en): $open = $en['status'] === 'waiting' && strtotime($en['release_after'] . ' UTC') > time(); ?>
          <li class="row-card row-card--block"><p><strong><?= e(escrow_ref_label($en)) ?></strong> · <?= e(format_money((int) $en['gross_minor'])) ?>
            <span class="chip"><?= e(t('escrow.entry_statuses.' . ($en['kind'] === 'refund' ? 'refund' : $en['status']))) ?></span>
            <?php if ($open): ?><small class="muted"><?= e(t('escrow.releases_on', ['date' => tutoring_local($en['release_after'])])) ?></small><?php endif; ?></p>
            <?php if ($open): ?><form class="inline-form" method="post" action="/handlers/escrow-dispute"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($en['id']) ?>">
              <div class="field"><label for="dp-<?= e($en['id']) ?>"><?= e(t('escrow.dispute_reason')) ?></label><input id="dp-<?= e($en['id']) ?>" name="reason" minlength="10" maxlength="500" required></div>
              <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('escrow.dispute')) ?></button></form><?php endif; ?>
            <?php if ($en['resolution']): ?><p class="muted"><?= e(t('escrow.resolved', ['note' => $en['resolution']])) ?></p><?php endif; ?></li>
        <?php endforeach; ?></ul><?php endif; ?></section>
  <?php endforeach; ?>
<?php });
