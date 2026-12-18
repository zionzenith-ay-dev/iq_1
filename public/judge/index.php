<?php
/**
 * IQSkool — judge home (/judge): contests you judge, with your role, deadlines and what is waiting (unmarked written
 * answers, integrity flags, appeals). Roles: judge · Step 3.1 · ol_judge_contests()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/judge', function (array $user): void {
    $contests = ol_judge_contests($user); ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('olympiad.jd_title')) ?></h2><p class="muted"><?= e(t('olympiad.jd_lead')) ?></p>
    <?php if ($contests === []): ?><p class="muted"><?= e(t('olympiad.jd_none')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($contests as $c): ?>
      <li class="row-card"><span><strong><?= e($c['name']) ?></strong> <span class="chip"><?= e(t('olympiad.jd_role_' . $c['role'])) ?></span> <span class="chip"><?= e(t('olympiad.jd_status_' . $c['status'])) ?></span><br>
        <small class="muted"><?= e(t('olympiad.jd_ends', ['date' => format_date($c['ends_at'], 'j M Y, H:i')])) ?> · <?= e(t('olympiad.jd_waiting', ['papers' => $c['papers'], 'unmarked' => $c['unmarked'], 'flags' => $c['open_flags'], 'appeals' => $c['open_appeals']])) ?></small></span>
        <span class="chips"><a class="btn btn--primary btn--sm" href="/judge/papers?contest=<?= e($c['id']) ?>"><?= e(t('olympiad.jd_papers')) ?><span class="visually-hidden"> — <?= e($c['name']) ?></span></a>
          <?php if ((int) $c['open_appeals'] > 0): ?><a class="btn btn--ghost btn--sm" href="/judge/appeals"><?= e(t('olympiad.jd_appeals')) ?></a><?php endif; ?></span></li>
    <?php endforeach; ?></ul></section>
<?php });
