<?php
/**
 * IQSkool — seats (/school/seats?org=): seats bought (per invoice and period), how many are free, and every learner in
 * the school's classes; tick learners to give them a seat (the school plan until the seat's period ends) or to free
 * their seat. Roles: school (admins) · Step 2.5 · school_seats(), school_seat_assign()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/seats', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $s = school_seats($org['id']);
    $without = array_values(array_filter($s['learners'], fn ($l) => $l['seat_id'] === null || $l['seat_until'] === null));
    $with = array_values(array_filter($s['learners'], fn ($l) => $l['seat_id'] !== null && $l['seat_until'] !== null)); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('school.se_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.se_lead')) ?></p>
    <div class="grid grid--3 stats">
      <div class="stat"><span class="stat__value"><?= e((string) ($s['free'] + $s['assigned'])) ?></span><span class="stat__label"><?= e(t('school.se_total')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $s['assigned']) ?></span><span class="stat__label"><?= e(t('school.se_assigned')) ?></span></div>
      <div class="stat"><span class="stat__value"><?= e((string) $s['free']) ?></span><span class="stat__label"><?= e(t('school.se_free')) ?></span></div>
    </div>
    <?php if ($s['subscriptions'] === []): ?><p class="alert alert--info" role="status"><?= e(t('school.se_none')) ?> <a href="/school/billing?org=<?= e($org['id']) ?>"><?= e(t('school.bl_request')) ?></a></p>
    <?php else: ?><ul class="list-plain"><?php foreach ($s['subscriptions'] as $sub): ?>
      <li class="row-card"><span><?= e(t('school.se_batch', ['n' => $sub['seats'], 'invoice' => $sub['invoice_number']])) ?><br><small class="muted"><?= e(t('school.se_period', ['from' => format_date(substr((string) $sub['current_period_start'], 0, 10)), 'to' => format_date(substr((string) $sub['current_period_end'], 0, 10))])) ?></small></span>
        <span class="chip"><?= e(t('school.se_used', ['used' => $sub['assigned'], 'n' => $sub['seats']])) ?></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="se-give"><h2 class="panel__title" id="se-give"><?= e(t('school.se_without', ['n' => count($without)])) ?></h2>
      <?php if ($without === []): ?><p class="muted"><?= e(t('school.se_all_seated')) ?></p><?php else: ?>
      <form class="form" method="post" action="/handlers/seats-assign"><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="action" value="assign">
        <fieldset><legend><?= e(t('school.se_choose')) ?></legend>
          <?php foreach ($without as $l): ?><label class="check"><input type="checkbox" name="learners[]" value="<?= e($l['id']) ?>"><span><?= e($l['display_name']) ?> <small class="muted"><?= e($l['class_name']) ?></small></span></label><?php endforeach; ?>
        </fieldset>
        <p class="form-actions"><button class="btn btn--primary" type="submit"<?= $s['free'] === 0 ? ' disabled' : '' ?>><?= e(t('school.se_give')) ?></button></p>
      </form><?php endif; ?></section>
    <section class="panel" aria-labelledby="se-held"><h2 class="panel__title" id="se-held"><?= e(t('school.se_with', ['n' => count($with)])) ?></h2>
      <?php if ($with === []): ?><p class="muted"><?= e(t('school.se_nobody')) ?></p><?php else: ?>
      <form class="form" method="post" action="/handlers/seats-assign"><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="action" value="release">
        <fieldset><legend><?= e(t('school.se_choose_free')) ?></legend>
          <?php foreach ($with as $l): ?><label class="check"><input type="checkbox" name="learners[]" value="<?= e($l['id']) ?>"><span><?= e($l['display_name']) ?> <small class="muted"><?= e($l['class_name']) ?> · <?= e(t('school.se_until', ['date' => format_date(substr((string) $l['seat_until'], 0, 10))])) ?></small></span></label><?php endforeach; ?>
        </fieldset>
        <p class="form-actions"><button class="btn btn--secondary" type="submit" data-confirm="<?= e(t('school.se_free_confirm')) ?>"><?= e(t('school.se_release')) ?></button></p>
      </form><?php endif; ?></section>
  </div>
<?php });
