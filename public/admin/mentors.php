<?php
/**
 * IQSkool — admin: mentors (/admin/mentors): review applications from platinum and gold tutors to offer premium per-hour
 * mentoring for special students; approve (only while the tutor is still top tier), reject or suspend with a note.
 * Below, the programmes shown on the EdNet page (PL-074): edit the card summary, the display order and the status.
 * Roles: admin · Step 4.x · docs/billing.md §9f · docs/safeguarding-and-child-safety.md
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/mentors', function (array $user): void {
    $rows = mentoring_mentors();
    $offers = mentoring_admin_offers(); ?>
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

  <section class="panel" id="programmes"><h2 class="panel__title"><?= e(t('mentoring.offers_title')) ?></h2><p class="muted"><?= e(t('mentoring.offers_lead')) ?></p>
    <?php if ($offers === []): ?><p class="muted"><?= e(t('mentoring.offers_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($offers as $o): $oid = substr($o['id'], -8); ?>
      <li class="row-card row-card--block"><p><strong><?= e($o['title']) ?></strong> · <?= e($o['tutor_name']) ?> · <?= money_html((int) $o['hourly_rate_minor']) ?>/h
        <span class="chip"><?= e(t('mentoring.offer_statuses.' . $o['status'])) ?></span></p>
        <p class="muted"><?= e(mentoring_offer_summary($o)) ?></p>
        <form class="inline-form" method="post" action="/handlers/mentoring-offer-admin"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($o['id']) ?>">
          <div class="field"><label for="os-<?= e($oid) ?>"><?= e(t('mentoring.summary')) ?></label><input id="os-<?= e($oid) ?>" name="summary" maxlength="140" value="<?= e((string) $o['summary']) ?>"></div>
          <div class="field"><label for="oo-<?= e($oid) ?>"><?= e(t('mentoring.sort_order')) ?></label><input id="oo-<?= e($oid) ?>" name="sort_order" type="number" min="0" max="999" value="<?= (int) $o['sort_order'] ?>"></div>
          <div class="field"><label for="ost-<?= e($oid) ?>"><?= e(t('mentoring.status')) ?></label><select id="ost-<?= e($oid) ?>" name="status">
            <?php foreach (t_list('mentoring.offer_statuses') as $sk => $sl): ?><option value="<?= e($sk) ?>"<?= $sk === $o['status'] ? ' selected' : '' ?>><?= e($sl) ?></option><?php endforeach; ?></select></div>
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t('mentoring.save_card')) ?></button></form></li>
    <?php endforeach; ?></ul>
    <p><a class="btn btn--secondary btn--sm" href="/ednet#specialists"><?= e(t('mentoring.view_on_ednet')) ?></a></p></section>
<?php });
