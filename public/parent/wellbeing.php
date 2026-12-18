<?php
/**
 * IQSkool — wellbeing settings (/parent/wellbeing?child=): daily learning time, bedtime window (Lagos time), whether
 * the child's first name appears on leaderboards, and moderated class chat for 13s and over. Posts to
 * /handlers/parent-wellbeing-save. Enforced by parent_time_check(). Roles: parent · Step 1.5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/parent/wellbeing', function (array $user): void {
    $children = child_list_for_guardian($user['id']);
    if ($children === []) {
        echo '<section class="panel panel--empty">' . icon('users', 'panel__empty-icon') . '<p>' . e(t('parent.no_children')) . '</p></section>';
        return;
    }
    $child = parent_child($user, (string) ($_GET['child'] ?? '')) ?? $children[0];
    [$errors, $old] = form_state('wellbeing');
    $w = $old !== [] ? $old + parent_wellbeing((string) $child['id']) : parent_wellbeing((string) $child['id']);
    $age = auth_age((int) $child['birth_year'], (int) $child['birth_month']);
    $limits = [];
    foreach (PARENT_DAILY_LIMITS as $m) {
        $limits[$m === null ? '' : (string) $m] = $m === null ? t('parent.wb_no_limit') : t('parent.wb_minutes', ['n' => $m]);
    } ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('parent.wb_title')) ?></h2><p class="muted"><?= e(t('parent.wb_lead')) ?></p>
    <?php view('partials/tabs', ['items' => array_map(fn ($c) => [$c['display_name'], '/parent/wellbeing?child=' . $c['id']], $children), 'current' => '/parent/wellbeing?child=' . $child['id'], 'label' => t('parent.choose_child')]); ?>
    <form class="form" method="post" action="/handlers/parent-wellbeing-save" novalidate><?= csrf_field() ?><input type="hidden" name="child" value="<?= e($child['id']) ?>">
      <?php view('partials/field', ['name' => 'daily_minutes_limit', 'label' => t('parent.wb_limit'), 'type' => 'select', 'options' => $limits, 'errors' => $errors, 'old' => ['daily_minutes_limit' => (string) ($w['daily_minutes_limit'] ?? '')]]); ?>
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'bedtime_start', 'label' => t('parent.wb_bedtime_start'), 'type' => 'time', 'errors' => $errors, 'old' => $w, 'hint' => t('parent.wb_bedtime_hint')]); ?>
        <?php view('partials/field', ['name' => 'bedtime_end', 'label' => t('parent.wb_bedtime_end'), 'type' => 'time', 'errors' => [], 'old' => $w]); ?>
      </div>
      <?php view('partials/form-field', ['name' => 'leaderboards_visible', 'label' => t('parent.wb_leaderboards'), 'type' => 'checkbox', 'errors' => [], 'old' => ['leaderboards_visible' => $w['leaderboards_visible']]]); ?>
      <?php if ($age >= 13): view('partials/form-field', ['name' => 'chat_enabled', 'label' => t('parent.wb_chat'), 'type' => 'checkbox', 'errors' => [], 'old' => ['chat_enabled' => $w['chat_enabled']]]);
      else: ?><p class="muted"><?= e(t('parent.wb_chat_off')) ?></p><?php endif; ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('parent.wb_save')) ?></button></p>
    </form></section>
<?php });
