<?php
/** IQSkool — leagues (/play/leagues): weekly XP league for ages 12+, class table for 8–11, own progress for 5–7 (SG-05). Roles: learner · Step 1.4 / 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/leagues', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $v = gm_league_view($profile); ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('trophy') ?> <?= e(t('play.leagues_title')) ?></h2>
    <p class="muted"><?= e(t('play.leagues_lead')) ?> <?= e(t('play.week_ends', ['date' => format_date($v['ends'], 'j M')])) ?></p>
  </section>
  <?php if ($v['mode'] !== 'private' && !learner_has_tier($profile['id'] ?? null, 'elite')): // PL-082: league tables are Elite and Genius; the Weekly Cup is on every plan ?>
  <section class="panel"><p class="alert alert--info"><?= e(t('play.league_locked')) ?></p>
    <a class="btn btn--primary" href="<?= e(learner_upgrade_url($user, $profile, 'elite')) ?>"><?= e(t('learner.upgrade')) ?></a> <a class="btn btn--secondary" href="/play/tournaments"><?= e(t('play.league_cup')) ?></a></section>
  <?php elseif ($v['mode'] === 'private'): ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('play.private_title')) ?></h2><p class="muted"><?= e(t('play.private_lead')) ?></p>
    <ul class="list-plain"><?php foreach ($v['weeks'] as $w): ?><li class="row-card"><span><?= e(t('play.week')) ?> <?= e(substr($w['week'], 6)) ?></span><strong><?= e($w['xp']) ?> XP</strong></li><?php endforeach; ?></ul></section>
  <?php else: ?>
  <section class="panel">
    <h2 class="panel__title"><?= e($v['mode'] === 'league' ? t('play.tier', ['tier' => GM_LEAGUE_TIERS[$v['tier']]]) : t('play.class_title', ['class' => $v['class']])) ?></h2>
    <?php if ($v['mode'] === 'class'): ?><p class="muted"><?= e(t('play.class_lead')) ?></p><?php endif; ?>
    <?php if ($v['mode'] === 'league'): ?><p class="muted"><?= e($v['promote'] ? t('play.promote_zone', ['n' => $v['promote']]) . ' · ' : '') ?><?= e($v['relegate'] ? t('play.relegate_zone', ['n' => $v['relegate']]) : '') ?></p>
      <?php if ($v['last']): ?><p><?= e(t('play.last_week', ['rank' => '#' . $v['last']['final_rank'], 'outcome' => t('play.outcomes.' . $v['last']['outcome'])])) ?></p><?php endif; endif; ?>
    <table class="table league"><thead><tr><th class="num"><?= e(t('play.rank')) ?></th><th><?= e(t('play.name')) ?></th><th class="num"><?= e(t('play.xp')) ?></th></tr></thead><tbody>
      <?php $n = count($v['rows']); foreach ($v['rows'] as $i => $r): $zone = $v['mode'] === 'league' ? ($i < $v['promote'] ? ' league__up' : ($i >= $n - $v['relegate'] ? ' league__down' : '')) : ''; ?>
        <tr class="<?= trim(($r['me'] ? 'league__me' : '') . $zone) ?>"><td class="num"><?= $i + 1 ?></td><td><?= e($r['name']) ?><?= $r['me'] ? ' (' . e(t('play.you')) . ')' : '' ?></td><td class="num"><?= e($r['xp']) ?></td></tr>
      <?php endforeach; ?></tbody></table>
  </section>
  <?php endif; ?>
<?php });
