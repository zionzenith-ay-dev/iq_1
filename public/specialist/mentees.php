<?php
/**
 * IQSkool — mentees (/specialist/mentees?q=&status=, PL-075): children in the specialist's programmes as a compact,
 * searchable table — programme, onboarding needs and weekly rhythm, hours used of hours bought, term end, and links to
 * the growth plan and to scheduling (/tutor/mentoring). Roles: specialist · Step 4.x · docs/billing.md §9f
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/specialist/mentees', function (array $user): void {
    $all = mentoring_subs_for_tutor($user['id']);
    $status = in_array($_GET['status'] ?? '', ['active', 'ended'], true) ? (string) $_GET['status'] : 'active';
    $q = mb_strtolower(trim((string) ($_GET['q'] ?? '')));
    $rows = array_values(array_filter($all, fn (array $s): bool => $s['status'] === $status
        && ($q === '' || str_contains(mb_strtolower($s['learner_name'] . ' ' . $s['title']), $q))));
    $sp = 'specialist'; $o_ = 'onboarding'; ?>
  <section class="panel"><h2 class="panel__title"><?= icon('users') ?> <?= e(t("$sp.mentees_title")) ?></h2><p class="muted"><?= e(t("$sp.mentees_lead")) ?></p>
    <form class="list-toolbar" method="get" action="/specialist/mentees" role="search">
      <div class="field"><label for="mq"><?= e(t("$sp.search")) ?></label><input id="mq" type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t("$sp.search_hint")) ?>"></div>
      <div class="field"><label for="ms"><?= e(t("$sp.status")) ?></label><select id="ms" name="status"><?php foreach (['active', 'ended'] as $st): ?><option value="<?= e($st) ?>"<?= $st === $status ? ' selected' : '' ?>><?= e(t('mentoring.statuses.' . $st)) ?> (<?= count(array_filter($all, fn ($s) => $s['status'] === $st)) ?>)</option><?php endforeach; ?></select></div>
      <button class="btn btn--secondary" type="submit"><?= e(t("$sp.filter")) ?></button>
    </form>
    <?php if ($rows === []): ?><p class="muted"><?= e(t("$sp.mentees_none")) ?></p><?php else: ?>
    <div class="table-scroll" tabindex="0" role="region" aria-label="<?= e(t("$sp.mentees_title")) ?>"><table class="table data-table">
      <caption class="visually-hidden"><?= e(t("$sp.mentees_title")) ?></caption>
      <thead><tr><th scope="col"><?= e(t("$sp.col_child")) ?></th><th scope="col"><?= e(t("$sp.col_programme")) ?></th><th scope="col"><?= e(t("$sp.col_needs")) ?></th><th scope="col"><?= e(t("$sp.col_hours")) ?></th><th scope="col"><?= e(t("$sp.col_ends")) ?></th><th scope="col"><span class="visually-hidden"><?= e(t("$sp.col_actions")) ?></span></th></tr></thead>
      <tbody><?php foreach ($rows as $s): $onb = onboarding_for_learner((string) $s['learner_id']); $bought = mentoring_minutes_bought($s); $pct = $bought > 0 ? (int) round(100 * (int) $s['minutes_done'] / $bought) : 0; ?>
        <tr><th scope="row"><?= e((string) $s['learner_name']) ?></th>
          <td class="wrap"><?= e($s['title']) ?><br><small class="muted"><?= e(t('mentoring.audiences.' . $s['audience'])) ?></small></td>
          <td class="wrap"><?php if ($onb !== null && $onb['status'] === 'completed'): $m = $onb['schedule_map']; ?><?= e(implode(', ', array_map(fn ($n) => t("$o_.needs.$n"), $onb['needs']))) ?><br><small class="muted"><?= e(t("$o_.rhythm", ['n' => (int) ($m['per_week'] ?? 0), 'min' => (int) ($m['minutes'] ?? 0)])) ?></small>
            <?php else: ?><span class="muted">—</span><?php endif; ?></td>
          <td><span class="meter" role="img" aria-label="<?= e(t("$sp.hours_used", ['pct' => $pct])) ?>"><span class="meter__bar" style="width: <?= $pct ?>%"></span></span><small><?= e(t('mentoring.hours_used', ['used' => round((int) $s['minutes_done'] / 60, 1), 'booked' => round((int) $s['minutes_booked'] / 60, 1), 'of' => intdiv($bought, 60)])) ?></small></td>
          <td><?= e($s['ends_on'] ? format_date((string) $s['ends_on']) : '—') ?></td>
          <td class="data-table__actions"><a class="btn btn--secondary btn--sm" href="/tutor/growth-plan?sub=<?= e($s['id']) ?>"><?= e(t('mentoring.plan_view')) ?><span class="visually-hidden"> · <?= e((string) $s['learner_name']) ?></span></a>
            <?php if ($s['status'] === 'active'): ?><a class="btn btn--ghost btn--sm" href="/tutor/mentoring#mentees"><?= e(t("$sp.schedule")) ?><span class="visually-hidden"> · <?= e((string) $s['learner_name']) ?></span></a><?php endif; ?></td></tr>
      <?php endforeach; ?></tbody></table></div>
    <?php endif; ?></section>
<?php });
