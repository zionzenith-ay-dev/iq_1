<?php
/**
 * IQSkool — one child's progress (/parent/child?id=): plan, this week's minutes, active days, accuracy and topics
 * mastered, then each module — StudyMate subjects, TechKids courses, ExamPrep mocks, MindGames, Olympiad, rewards.
 * Only children linked to this parent. Roles: parent · Step 1.5 · Data: includes/parent_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/child', function (array $user): void {
    $children = child_list_for_guardian($user['id']);
    if ($children === []) {
        echo '<section class="panel panel--empty">' . icon('users', 'panel__empty-icon') . '<p>' . e(t('parent.no_children')) . '</p><a class="btn btn--primary" href="/children/add">' . e(t('parent.add_child')) . '</a></section>';
        return;
    }
    $child = parent_child($user, (string) ($_GET['id'] ?? '')) ?? $children[0];
    $o = parent_child_overview($child);
    $w = $o['week'];
    $na = t('parent.na'); ?>
  <form class="form form--inline" method="get" action="/parent/child">
    <div class="field"><label for="pc-child"><?= e(t('parent.choose_child')) ?></label>
      <select id="pc-child" name="id"><?php foreach ($children as $c): ?><option value="<?= e($c['id']) ?>"<?= $c['id'] === $child['id'] ? ' selected' : '' ?>><?= e($c['display_name']) ?></option><?php endforeach; ?></select></div>
    <div class="form-actions"><button class="btn btn--secondary" type="submit"><?= e(t('parent.show')) ?></button></div>
  </form>
  <section class="panel panel--hero">
    <div><h2 class="panel__title"><?= e($child['display_name']) ?></h2>
      <p class="muted"><?= e(t('parent.plan', ['plan' => t('common.tiers.' . $o['plan']['tier'])])) ?><?= $o['plan']['expires_at'] ? ' · ' . e(t('parent.plan_until', ['date' => format_date($o['plan']['expires_at'])])) : '' ?></p></div>
    <a class="btn btn--secondary" href="/parent/reports?child=<?= e($child['id']) ?>"><?= icon('chart') ?> <?= e(t('parent.full_report')) ?></a>
  </section>
  <section class="panel" aria-labelledby="pc-week"><h2 class="panel__title" id="pc-week"><?= e(t('parent.child_week')) ?></h2>
    <div class="stats stats--small">
      <div class="stat"><p class="stat__label"><?= e(t('parent.w_minutes')) ?></p><p class="stat__value"><?= e($w['minutes']) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('parent.w_days')) ?></p><p class="stat__value"><?= e($w['active_days']) ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('parent.w_accuracy')) ?></p><p class="stat__value"><?= e($w['accuracy'] === null ? $na : $w['accuracy'] . '%') ?></p></div>
      <div class="stat"><p class="stat__label"><?= e(t('parent.w_mastered')) ?></p><p class="stat__value"><?= e($w['mastered']) ?></p></div>
    </div></section>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="pc-sm"><h2 class="panel__title" id="pc-sm"><?= e(t('parent.sm_title')) ?></h2>
      <?php if ($o['subjects'] === []): ?><p class="muted"><?= e(t('parent.sm_none')) ?></p><?php else: ?><ul class="list-plain">
      <?php foreach ($o['subjects'] as $s): ?><li class="row-card"><span><strong><?= e($s['name']) ?></strong><br><small class="muted"><?= e(t('parent.sm_row', ['mastered' => $s['mastered'], 'topics' => $s['topics'], 'best' => $s['best_avg'] === null ? $na : $s['best_avg'] . '%'])) ?></small></span>
        <?= svg_progress($s['pct'], $s['name'] . ': ' . $s['pct'] . '%') ?></li><?php endforeach; ?></ul><?php endif; ?></section>
    <section class="panel" aria-labelledby="pc-tk"><h2 class="panel__title" id="pc-tk"><?= e(t('parent.tk_title')) ?></h2>
      <?php if ($o['courses'] === []): ?><p class="muted"><?= e(t('parent.tk_none')) ?></p><?php else: ?><ul class="list-plain">
      <?php foreach ($o['courses'] as $c): ?><li class="row-card"><span><strong><?= e($c['title']) ?></strong><br><small class="muted"><?= e(t_list('parent.tk_status')[$c['status']] ?? $c['status']) ?> · <?= e(round((float) $c['progress_pct'])) ?>%</small></span>
        <?= svg_progress((float) $c['progress_pct'], $c['title'] . ': ' . round((float) $c['progress_pct']) . '%') ?></li><?php endforeach; ?></ul><?php endif; ?></section>
    <section class="panel" aria-labelledby="pc-ep"><h2 class="panel__title" id="pc-ep"><?= e(t('parent.ep_title')) ?></h2>
      <?php $mocks = array_filter($o['mocks'], fn ($m) => $m['status'] !== 'in_progress'); ?>
      <?php if ($mocks === []): ?><p class="muted"><?= e(t('parent.ep_none')) ?></p><?php else: ?><ul class="list-plain">
      <?php foreach ($mocks as $m): ?><li><?= e(t('parent.ep_row', ['exam' => strtoupper((string) $m['exam_code']), 'pct' => (int) $m['pct'], 'date' => format_date((string) ($m['submitted_at'] ?? $m['started_at']))])) ?></li><?php endforeach; ?></ul><?php endif; ?></section>
    <section class="panel" aria-labelledby="pc-mg"><h2 class="panel__title" id="pc-mg"><?= e(t('parent.mg_title')) ?></h2>
      <p><?= e($o['chess'] === null ? t('parent.mg_none') : t('parent.mg_rating', ['n' => $o['chess']])) ?></p>
      <h3><?= e(t('parent.ol_title')) ?></h3>
      <?php if ($o['olympiad'] === []): ?><p class="muted"><?= e(t('parent.ol_none')) ?></p><?php else: ?><ul class="list-plain">
      <?php foreach ($o['olympiad'] as $r): ?><li><?= e(t('parent.ol_row', ['name' => $r['name'], 'score' => (float) $r['score'], 'award' => $r['award'] ? ' · ' . ucfirst((string) $r['award']) : ''])) ?></li><?php endforeach; ?></ul><?php endif; ?>
      <h3><?= e(t('parent.rw_title')) ?></h3>
      <p><?= e(t('parent.rw_row', ['level' => $o['rewards']['level']['level'], 'xp' => $o['rewards']['level']['xp'], 'badges' => $o['rewards']['earned']])) ?></p></section>
  </div>
<?php });
