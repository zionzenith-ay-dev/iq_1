<?php
/**
 * IQSkool — My TechKids activity (/learn/techkids/activity): a timeline, grouped by day, of what the learner did in
 * TechKids — courses started and completed, modules passed, projects and milestones, code-lab pages, portfolio items and
 * certificates — each linking back to the item. Roles: learner · Step 1.3 · Spec: includes/techkids_functions.php tk_activity()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids/activity', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/tk-head', ['active' => 'activity', 'profile' => $profile, 'title' => t('learner.tk_act_title'), 'lead' => t('learner.tk_act_lead')]);
    $rows = $profile ? tk_activity($profile) : [];
    if ($rows === []) {
        echo '<section class="panel tk-empty"><p>' . e(t('learner.tk_act_none')) . '</p><a class="btn btn--primary" href="/learn/techkids">' . e(t('learner.tk_catalogue')) . '</a></section>';
        return;
    }
    $days = [];
    foreach ($rows as $r) {
        $days[substr($r['at'], 0, 10)][] = $r;
    }
    $today = date('Y-m-d');
    $yesterday = date('Y-m-d', strtotime('-1 day'));
    $kinds = (array) trans_raw('learner.tk_act'); ?>
  <section class="panel tk-timeline" aria-label="<?= e(t('learner.tk_act_title')) ?>">
    <?php foreach ($days as $day => $items): ?>
      <h3 class="tk-timeline__day"><?= e($day === $today ? t('learner.tk_act_today') : ($day === $yesterday ? t('learner.tk_act_yesterday') : format_date($day))) ?></h3>
      <ol class="tk-timeline__list">
        <?php foreach ($items as $r): ?>
          <li class="tk-ev tk-ev--<?= e($r['kind']) ?>"><span class="tk-ev__icon"><?= icon($r['icon']) ?></span>
            <div class="tk-ev__body"><p class="tk-ev__kind"><?= e($kinds[$r['kind']] ?? $r['kind']) ?> <time datetime="<?= e(str_replace(' ', 'T', $r['at'])) ?>"><?= e(substr($r['at'], 11, 5)) ?></time></p>
              <?php if ($r['href'] !== ''): ?><a class="tk-ev__title" href="<?= e($r['href']) ?>"><?= e($r['title']) ?></a><?php else: ?><span class="tk-ev__title"><?= e($r['title']) ?></span><?php endif; ?>
              <?php if ($r['detail'] !== ''): ?><small class="muted"><?= e($r['detail']) ?></small><?php endif; ?></div></li>
        <?php endforeach; ?>
      </ol>
    <?php endforeach; ?>
  </section>
<?php });
