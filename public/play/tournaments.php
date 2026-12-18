<?php
/**
 * IQSkool — the Weekly Cup (/play/tournaments): MindGames' weekly tournament for the learner's age group. Three events
 * count each week — the Q-Maths sprint (taken here), the Word Grid cup board and chess puzzles solved — with combined
 * standings (first names only; ages 5–7 see only their own points, SG-05), last week's gold, silver and bronze, and the
 * learner's past Cup results. Weeks close on Monday and the top three win bonus XP.
 * Roles: learner · Step 2.2 · mg_cup_*() in includes/mindgames_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/tournaments', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-head', ['profile' => $profile, 'active' => 'cup', 'title' => t('play.cup_title'), 'lead' => t('play.cup_lead')]);
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    mg_cup_close_due();
    $t = mg_tournament_current((string) $profile['band']);
    $entry = mg_tournament_entry($profile, (string) $t['id']);
    $result = $_SESSION['sprint_result'] ?? null;
    unset($_SESSION['sprint_result']);
    $me = mg_cup_me($profile);
    $standings = mg_cup_standings($profile);
    $cupGame = wg_cup_game($profile);
    $little = ($profile['band'] ?? '') === 'little';
    $podium = $little ? [] : mg_cup_podium((string) $profile['band']);
    $awards = (array) trans_raw('play.cup_awards'); ?>
  <section class="panel panel--hero"><div><h2 class="panel__title"><?= icon('trophy') ?> <?= e(t('play.cup_my_title')) ?></h2>
    <p><small><?= e(t('play.cup_closes', ['date' => format_date($t['ends_at'], 'D j M H:i')])) ?></small></p></div>
    <p><strong><?= e(t('play.cup_my_points', ['n' => $me['points']])) ?></strong><?= $me['rank'] && !$little ? '<br><small>' . e(t('play.cup_place', ['n' => $me['rank']])) . '</small>' : '' ?></p>
  </section>

  <section class="panel" aria-labelledby="cup-events"><h2 class="panel__title" id="cup-events"><?= e(t('play.cup_events')) ?></h2>
    <div class="grid grid--3">
      <div class="card"><h3 class="card__title"><?= icon('calc') ?> <?= e(t('play.cup_event_sprint')) ?></h3><p class="muted"><?= e(t('play.cup_event_sprint_lead')) ?></p>
        <p><strong><?= e(t('play.cup_points')) ?>: <?= e((string) $me['sprint']) ?></strong></p>
        <?php if ($result !== null): ?><p class="alert alert--<?= $result['late'] ? 'warning' : 'success' ?>" role="status"><?= e($result['late'] ? t('play.late') : t('play.your_result', ['score' => $result['score'], 'seconds' => round($result['duration_ms'] / 1000)])) ?></p><?php endif; ?>
        <?php if ($entry === null): ?><form method="post" action="/handlers/tournament-sprint"><?= csrf_field() ?><input type="hidden" name="action" value="start"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('play.start')) ?></button></form>
        <?php elseif ($entry['submitted_at'] !== null): ?><p class="muted"><small><?= e(t('play.your_result', ['score' => $entry['score'], 'seconds' => round((int) $entry['duration_ms'] / 1000)])) ?></small></p><?php endif; ?></div>
      <div class="card"><h3 class="card__title"><?= icon('grid') ?> <?= e(t('play.cup_event_wordgrid')) ?></h3><p class="muted"><?= e(t('play.cup_event_wordgrid_lead', ['max' => MG_CUP_WORDGRID_MAX])) ?></p>
        <p><strong><?= e(t('play.cup_points')) ?>: <?= e((string) $me['wordgrid']) ?></strong></p>
        <?php if ($cupGame === null): ?><form method="post" action="/handlers/wordgrid-play"><?= csrf_field() ?><input type="hidden" name="action" value="new"><input type="hidden" name="mode" value="cup"><button class="btn btn--primary btn--sm" type="submit"><?= e(t('play.cup_play_board')) ?></button></form>
        <?php else: ?><a class="btn btn--secondary btn--sm" href="/play/wordgrid?game=<?= e($cupGame['id']) ?>"><?= e($cupGame['status'] === 'active' ? t('play.wg_continue') : t('play.wg_board')) ?></a><?php endif; ?></div>
      <div class="card"><h3 class="card__title"><?= icon('chess') ?> <?= e(t('play.cup_event_puzzles')) ?></h3><p class="muted"><?= e(t('play.cup_event_puzzles_lead', ['max' => MG_CUP_PUZZLES_MAX])) ?></p>
        <p><strong><?= e(t('play.cup_points')) ?>: <?= e((string) $me['puzzles']) ?></strong></p>
        <a class="btn btn--secondary btn--sm" href="/play/chess/puzzles"><?= e(t('play.cup_solve')) ?></a></div>
    </div>
  </section>

  <?php if ($entry !== null && $entry['submitted_at'] === null): $qs = mg_sprint_questions($t); ?>
  <section class="panel" aria-labelledby="cup-sprint"><h2 class="panel__title" id="cup-sprint"><?= e($t['title']) ?></h2>
    <p class="alert alert--warning"><?= e(t('play.started_note')) ?></p>
    <form class="form" method="post" action="/handlers/tournament-sprint"><?= csrf_field() ?><input type="hidden" name="action" value="submit">
      <ol class="qm-round"><?php foreach ($qs as $i => $q): ?>
        <li><label for="sp-<?= $i ?>"><strong><?= e($q['q']) ?> =</strong> <span class="visually-hidden"><?= e(t('play.answer_n', ['n' => $i + 1])) ?></span></label>
          <input class="input-sm" id="sp-<?= $i ?>" name="a[<?= $i ?>]" inputmode="numeric" autocomplete="off"></li><?php endforeach; ?></ol>
      <button class="btn btn--primary" type="submit"><?= e(t('play.submit')) ?></button></form>
  </section>
  <?php endif; ?>

  <section class="panel" aria-labelledby="cup-standings"><h2 class="panel__title" id="cup-standings"><?= e(t('play.cup_standings')) ?></h2>
    <?php if ($little): ?><p class="muted"><?= e(t('play.own_only')) ?></p><?php endif; ?>
    <?php if ($standings === []): ?><p class="muted"><?= e(t('play.no_entries')) ?></p><?php else: ?>
    <div class="table-wrap"><table class="table league"><caption class="visually-hidden"><?= e(t('play.cup_standings')) ?></caption>
      <thead><tr><th scope="col" class="num"><?= e(t('play.rank')) ?></th><th scope="col"><?= e(t('play.name')) ?></th><th scope="col" class="num"><?= e(t('play.cup_event_sprint')) ?></th><th scope="col" class="num"><?= e(t('play.cup_event_wordgrid')) ?></th><th scope="col" class="num"><?= e(t('play.cup_event_puzzles')) ?></th><th scope="col" class="num"><?= e(t('play.cup_points')) ?></th></tr></thead>
      <tbody><?php foreach ($standings as $r): ?><tr<?= $r['me'] ? ' class="league__me"' : '' ?>><td class="num"><?= e((string) $r['rank']) ?></td><td><?= e(strtok((string) $r['name'], ' ')) ?><?= $r['me'] ? ' (' . e(t('play.you')) . ')' : '' ?></td>
        <td class="num"><?= e((string) $r['sprint']) ?></td><td class="num"><?= e((string) $r['wordgrid']) ?></td><td class="num"><?= e((string) $r['puzzles']) ?></td><td class="num"><strong><?= e((string) $r['points']) ?></strong></td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
  </section>

  <?php if (!$little): ?>
  <section class="panel" aria-labelledby="cup-podium"><h2 class="panel__title" id="cup-podium"><?= e(t('play.cup_last_week')) ?></h2>
    <?php if ($podium === []): ?><p class="muted"><?= e(t('play.cup_no_winners')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($podium as $p): ?><li class="row-card"><span><span class="chip"><?= e($awards[$p['award']] ?? $p['award']) ?></span> <strong><?= e(strtok((string) $p['display_name'], ' ')) ?></strong></span><span><?= e((string) $p['points']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
  <?php endif; ?>

  <section class="panel" aria-labelledby="cup-history"><h2 class="panel__title" id="cup-history"><?= e(t('play.cup_history')) ?></h2>
    <?php $h = mg_cup_history($profile); if ($h === []): ?><p class="muted"><?= e(t('play.cup_no_history')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($h as $r): ?><li class="row-card"><span><strong><?= e($r['week']) ?></strong><?= $r['award'] ? ' <span class="chip">' . e($awards[$r['award']] ?? $r['award']) . '</span>' : '' ?></span>
      <span><?= e(t('play.cup_points')) ?>: <?= e((string) $r['points']) ?><?= !$little ? ' · ' . e(t('play.place', ['n' => $r['rank_pos']])) : '' ?></span></li><?php endforeach; ?></ul>
  </section>
<?php });
