<?php
/**
 * IQSkool — school Olympiad (/school/olympiad?org=): contests the school can enter; enter a team of 2 to 6 learners from
 * your classes in the contest's age group; see teams, members and scores. Roles: school (admins) · Step 3.1
 * Spec: includes/olympiad_functions.php ol_team_create()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/olympiad', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $contests = ol_school_contests($org['id']);
    $learners = school_seats($org['id'])['learners']; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('olympiad.tm_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('olympiad.tm_lead')) ?></p>
    <?php if ($contests === []): ?><p class="muted"><?= e(t('olympiad.tm_none')) ?></p><?php endif; ?></section>
  <?php foreach ($contests as $c): $eligible = array_values(array_filter($learners, fn ($l) => $l['band'] === $c['division'])); ?>
  <section class="panel" aria-labelledby="ct-<?= e($c['id']) ?>"><h2 class="panel__title" id="ct-<?= e($c['id']) ?>"><?= e($c['name']) ?></h2>
    <p class="muted"><?= e(t('olympiad.tm_line', ['division' => t('bands.names.' . $c['division']), 'from' => format_date($c['starts_at'], 'j M, H:i'), 'to' => format_date($c['ends_at'], 'j M, H:i')])) ?>
      <?php if ($c['slug']): ?> · <a href="/olympiad/event?slug=<?= e($c['slug']) ?>"><?= e(t('olympiad.tm_event_page')) ?></a><?php endif; ?></p>
    <?php foreach ($c['teams'] as $tm): ?>
      <div class="row-card"><span><strong><?= e($tm['name']) ?></strong> · <?= e(t('olympiad.tm_coach', ['name' => $tm['coach']])) ?><br>
        <small class="muted"><?= e(implode(', ', array_map(fn ($m) => $m['display_name'] . ($m['score'] !== null ? ' (' . (float) $m['score'] . ')' : ''), $tm['members']))) ?></small></span>
        <span class="chip"><?= e(t('olympiad.tm_score', ['n' => $tm['score']])) ?></span></div>
    <?php endforeach; ?>
    <?php if (count($eligible) < 2): ?><p class="muted"><?= e(t('olympiad.tm_not_enough')) ?></p><?php else: ?>
    <details><summary><?= e(t('olympiad.tm_enter')) ?></summary>
      <form class="form" method="post" action="/handlers/olympiad-team"><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>"><input type="hidden" name="contest" value="<?= e($c['id']) ?>">
        <div class="field"><label for="tn-<?= e($c['id']) ?>"><?= e(t('olympiad.tm_name')) ?></label><input id="tn-<?= e($c['id']) ?>" name="name" maxlength="80" required></div>
        <fieldset><legend><?= e(t('olympiad.tm_members')) ?></legend><?php foreach ($eligible as $l): ?>
          <label class="check"><input type="checkbox" name="learners[]" value="<?= e($l['id']) ?>"><span><?= e($l['display_name']) ?> <small class="muted"><?= e($l['class_name']) ?></small></span></label><?php endforeach; ?></fieldset>
        <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('olympiad.tm_submit')) ?></button></p></form></details>
    <?php endif; ?></section>
  <?php endforeach; ?>
<?php });
