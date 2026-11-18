<?php
/**
 * IQSkool — parent reports (/parent/reports?child=&type=study|mindgames|olympiad&days=): view each child's study,
 * MindGames and Olympiad reports, print them, and create or turn off read-only share links.
 * Roles: parent · Step 1.5 · docs/safeguarding-and-child-safety.md (sharing rules)
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/reports', function (array $user): void {
    $children = child_list_for_guardian($user['id']);
    if ($children === []) {
        echo '<section class="panel panel--empty">' . icon('users', 'panel__empty-icon') . '<p>' . e(t('report.no_children')) . '</p><a class="btn btn--primary" href="/children/add">' . e(t('child.add_cta')) . '</a></section>';
        return;
    }
    $childId = (string) ($_GET['child'] ?? $children[0]['id']);
    $profile = in_array($childId, array_column($children, 'id'), true) ? db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$childId]) : null;
    $profile ??= db_one('SELECT * FROM prf_learner_profiles WHERE id = ?', [$children[0]['id']]);
    $type = in_array($_GET['type'] ?? '', REPORT_TYPES, true) ? (string) $_GET['type'] : 'study';
    $days = (int) ($_GET['days'] ?? 30);
    $report = report_build($type, $profile, $days);
    $newUrl = $_SESSION['share_url'] ?? null;
    unset($_SESSION['share_url']);
    view('partials/report-controls', ['action' => '/parent/reports', 'type' => $type, 'days' => $report['days'], 'children' => $children, 'child' => $profile['id']]);
    echo '<section class="panel">';
    view('partials/report', ['report' => $report, 'public' => false]);
    echo '</section>';
    $shares = report_shares_for($profile['id']); ?>
  <section class="panel no-print" id="share">
    <h2 class="panel__title"><?= icon('link') ?> <?= e(t('report.share_title')) ?></h2>
    <p class="muted"><?= e(t('report.share_lead')) ?></p>
    <?php if ($newUrl): ?>
      <div class="alert alert--success"><p><?= e(t('report.created')) ?></p>
        <p class="code-box" data-copy-source><?= e($newUrl) ?></p>
        <button class="btn btn--secondary btn--sm" type="button" data-copy data-copied-label="<?= e(t('report.copied')) ?>"><?= e(t('report.copy')) ?></button></div>
    <?php endif; ?>
    <form class="form report-controls" method="post" action="/handlers/report-share">
      <?= csrf_field() ?>
      <input type="hidden" name="child" value="<?= e($profile['id']) ?>"><input type="hidden" name="type" value="<?= e($type) ?>"><input type="hidden" name="days" value="<?= e($report['days']) ?>">
      <?php view('partials/field', ['name' => 'expires', 'label' => t('report.expires'), 'type' => 'select', 'options' => t_list('report.expires_days'), 'errors' => [], 'old' => ['expires' => '30']]); ?>
      <?php view('partials/field', ['name' => 'note', 'label' => t('report.note'), 'errors' => [], 'old' => [], 'autocomplete' => 'off']); ?>
      <button class="btn btn--primary" type="submit"><?= e(t('report.create')) ?></button>
    </form>
    <h3><?= e(t('report.active_links')) ?></h3>
    <?php if ($shares === []): ?><p class="muted"><?= e(t('report.no_links')) ?></p><?php endif; ?>
    <ul class="list-plain">
      <?php foreach ($shares as $s): ?>
        <li class="row-card"><span><strong><?= e(t("report.types.{$s['report_type']}")) ?></strong> · <?= e(t('report.periods.' . $s['period_days'])) ?>
          <?= $s['audience_note'] ? ' · ' . e($s['audience_note']) : '' ?><br>
          <small class="muted"><?= e(t('report.views', ['n' => $s['view_count']])) ?> · <?= e(t('report.expires_on', ['date' => format_date($s['expires_at'])])) ?></small></span>
          <form method="post" action="/handlers/report-share-revoke"><?= csrf_field() ?><input type="hidden" name="id" value="<?= e($s['id']) ?>">
            <input type="hidden" name="back" value="<?= e('/parent/reports?child=' . $profile['id'] . '&type=' . $type . '&days=' . $report['days']) ?>">
            <button class="btn btn--ghost btn--sm" type="submit"><?= e(t('report.revoke')) ?></button></form></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php });
