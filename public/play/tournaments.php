<?php
/** IQSkool — tournaments (/play/tournaments): this week's Q-Maths sprint for the learner's band, standings and results. Roles: learner · Step 2.2 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/tournaments', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $t = mg_tournament_current((string) $profile['band']);
    $entry = mg_tournament_entry($profile, (string) $t['id']);
    $result = $_SESSION['sprint_result'] ?? null;
    unset($_SESSION['sprint_result']);
    $standings = mg_tournament_standings($profile, $t); ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('medal') ?> <?= e(t('play.tournaments_title')) ?></h2>
    <p class="muted"><?= e(t('play.tournaments_lead')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e($t['title']) ?></h2>
    <p class="muted"><?= e(t('play.closes', ['date' => format_date($t['ends_at'], 'j M H:i')])) ?> UTC</p>
    <?php if ($result !== null): ?><p class="alert alert--<?= $result['late'] ? 'warning' : 'success' ?>" role="status"><?= e($result['late'] ? t('play.late') : t('play.your_result', ['score' => $result['score'], 'seconds' => round($result['duration_ms'] / 1000)])) ?></p><?php endif; ?>
    <?php if ($entry === null): ?>
      <form method="post" action="/handlers/tournament-sprint"><?= csrf_field() ?><input type="hidden" name="action" value="start"><button class="btn btn--primary" type="submit"><?= e(t('play.start')) ?></button></form>
    <?php elseif ($entry['submitted_at'] === null): $qs = mg_sprint_questions($t); ?>
      <p class="alert alert--warning"><?= e(t('play.started_note')) ?></p>
      <form class="form" method="post" action="/handlers/tournament-sprint"><?= csrf_field() ?><input type="hidden" name="action" value="submit">
        <ol class="qm-round"><?php foreach ($qs as $i => $q): ?>
          <li><label for="sp-<?= $i ?>"><strong><?= e($q['q']) ?> =</strong> <span class="visually-hidden"><?= e(t('play.answer_n', ['n' => $i + 1])) ?></span></label>
            <input class="input-sm" id="sp-<?= $i ?>" name="a[<?= $i ?>]" inputmode="numeric" autocomplete="off"></li><?php endforeach; ?></ol>
        <button class="btn btn--primary" type="submit"><?= e(t('play.submit')) ?></button></form>
    <?php else: ?><p><?= e(t('play.your_result', ['score' => $entry['score'], 'seconds' => round((int) $entry['duration_ms'] / 1000)])) ?></p><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('play.standings')) ?></h2>
    <?php if ($profile['band'] === 'little'): ?><p class="muted"><?= e(t('play.own_only')) ?></p><?php endif; ?>
    <?php if ($standings === []): ?><p class="muted"><?= e(t('play.no_entries')) ?></p><?php else: ?>
    <table class="table league"><thead><tr><th class="num"><?= e(t('play.rank')) ?></th><th><?= e(t('play.name')) ?></th><th class="num"><?= e(t('play.score')) ?></th><th class="num"><?= e(t('play.time')) ?></th></tr></thead><tbody>
      <?php foreach ($standings as $r): ?><tr<?= $r['me'] ? ' class="league__me"' : '' ?>><td class="num"><?= e($r['rank']) ?></td><td><?= e($r['name']) ?><?= $r['me'] ? ' (' . e(t('play.you')) . ')' : '' ?></td><td class="num"><?= e($r['score']) ?></td><td class="num"><?= e($r['seconds']) ?></td></tr><?php endforeach; ?>
    </tbody></table><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('play.history')) ?></h2>
    <?php $h = mg_tournament_history($profile); if ($h === []): ?><p class="muted"><?= e(t('play.no_history')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($h as $r): ?><li class="row-card"><span><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e(format_date($r['ends_at'])) ?></small></span>
      <span><?= e($r['score']) ?>/10<?= $profile['band'] !== 'little' ? ' · ' . e(t('play.place', ['n' => $r['rank_pos']])) : '' ?></span></li><?php endforeach; ?></ul>
  </section>
<?php });
