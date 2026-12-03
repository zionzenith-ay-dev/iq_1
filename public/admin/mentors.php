<?php
/**
 * IQSkool — admin: mentors (/admin/mentors): review applications from platinum and gold tutors to offer premium per-hour
 * mentoring for special students; approve (only while the tutor is still top tier), reject or suspend with a note.
 * Roles: admin · Step 4.x · docs/billing.md §9f · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/mentors', function (array $user): void {
    $rows = mentoring_mentors(); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mentoring.admin_title')) ?></h2><p class="muted"><?= e(t('mentoring.admin_lead')) ?></p>
    <?php if ($rows === []): ?><p class="muted"><?= e(t('mentoring.admin_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($rows as $m): $fid = substr($m['user_id'], -8); ?>
      <li class="row-card row-card--block"><p><strong><?= e($m['display_name']) ?></strong> · <?= e($m['tier'] ? t('market.tiers.' . $m['tier']) : t('mentoring.no_tier')) ?>
        <span class="chip"><?= e(t('mentoring.mentor_statuses.' . $m['status'])) ?></span></p>
        <p class="muted"><?= e(implode(', ', array_map(fn ($a) => t('mentoring.audiences.' . $a), $m['specialisms']))) ?></p>
        <p><?= e($m['statement']) ?></p>
        <?php if ($m['review_note']): ?><p class="muted"><?= e(t('mentoring.review_note', ['note' => $m['review_note']])) ?></p><?php endif; ?>
        <form class="inline-form" method="post" action="/handlers/mentoring-review"><?= csrf_field() ?><input type="hidden" name="user" value="<?= e($m['user_id']) ?>">
          <div class="field"><label for="rn-<?= e($fid) ?>"><?= e(t('mentoring.note')) ?></label><input id="rn-<?= e($fid) ?>" name="note" maxlength="500"></div>
          <?php if ($m['status'] !== 'approved'): ?><button class="btn btn--primary btn--sm" type="submit" name="decision" value="approve"><?= e(t('mentoring.approve')) ?></button><?php endif; ?>
          <?php if ($m['status'] === 'pending'): ?><button class="btn btn--secondary btn--sm" type="submit" name="decision" value="reject"><?= e(t('mentoring.reject')) ?></button><?php endif; ?>
          <?php if ($m['status'] === 'approved'): ?><button class="btn btn--secondary btn--sm" type="submit" name="decision" value="suspend"><?= e(t('mentoring.suspend')) ?></button><?php endif; ?></form></li>
    <?php endforeach; ?></ul></section>
<?php });
