<?php
/**
 * IQSkool — My progress (/learn/progress, PL-084): the learner's progress pages in one place — Assignments (how many are
 * still open), Rewards (level and XP), My growth plan and My reports. In the sidebar it is the parent of those four
 * pages, a dropdown that opens and closes on click. Roles: learner · Step 1.4
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/progress', function (array $user): void {
    $profile = current_learner_profile();
    $open = $profile !== null ? count(array_filter(site_safe(fn () => learner_assignments($profile), []), fn ($a) => empty($a['completed_at']))) : 0;
    $level = $profile !== null ? site_safe(fn () => gm_level(gm_total_xp($profile['id'])), null) : null;   // read-only: badges are awarded on /learn/rewards
    $tiles = [
        ['/learn/assignments', 'clipboard', t('learner.progress_assignments'), t('learner.progress_assignments_n', ['n' => $open])],
        ['/learn/rewards', 'gift', t('learner.progress_rewards'), $level !== null ? t('learner.progress_rewards_level', ['level' => $level['level'], 'xp' => number_format((int) $level['xp'])]) : t('learner.progress_rewards_text')],
        ['/learn/growth', 'target', t('learner.progress_growth'), t('learner.progress_growth_text')],
        ['/learn/reports', 'chart', t('learner.progress_reports'), t('learner.progress_reports_text')],
    ]; ?>
  <section class="panel" aria-labelledby="pr-title">
    <h2 class="panel__title" id="pr-title"><?= e(t('learner.progress_title')) ?></h2>
    <p class="muted"><?= e(t('learner.progress_lead')) ?></p>
    <ul class="nav-tiles list-plain">
      <?php foreach ($tiles as [$href, $ic, $label, $text]): ?>
        <li><a class="nav-tile" href="<?= e($href) ?>"><span class="nav-tile__icon"><?= icon($ic) ?></span><span><strong><?= e($label) ?></strong><small class="muted"><?= e($text) ?></small></span></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php });
