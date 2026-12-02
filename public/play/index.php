<?php
/**
 * IQSkool — MindGames hub (/play): the two lead features — the IQSkool Olympiad (daily challenge streak, contests for the
 * learner's division, latest result) and the Weekly Cup (this week's points and place) — then every game — chess and puzzles, Q-Maths Quest, Q-Code Quest, word tiles,
 * Q-Lang, leagues and tournaments. No chat and no strangers (SG-05, SG-06).
 * Roles: learner · Step 2.2 · Spec: docs/ARCHITECTURE.md §8.5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play', function (array $user): void {
    $profile = current_learner_profile();
    $rating = $profile ? mg_chess_rating($profile) : null;
    $puzzles = $profile ? mg_puzzles($profile) : [];
    $solved = count(array_filter($puzzles, fn ($p) => $p['solved_at'] !== null));
    $stars = $profile ? array_sum(array_column(qm_progress($profile), 'stars')) : 0;
    $contests = $profile ? ol_contests_for($profile) : [];
    $latest = $profile ? (ol_my_results($profile)[0] ?? null) : null;
    $streak = $profile ? ol_daily_streak($profile) : 0;
    $cup = $profile ? mg_cup_me($profile) : null;
    $games = [
        ['chess', t('mindgames.chess'), t('mindgames.chess_lead'), '/play/chess', ($rating !== null ? t('mindgames.my_rating', ['r' => $rating]) . ' · ' : '') . t('mindgames.puzzles_solved', ['n' => $solved, 'total' => count($puzzles)])],
        ['calc', t('mindgames.qmaths'), t('mindgames.qmaths_lead'), '/play/qmaths', t('mindgames.stars_total', ['n' => $stars])],
        ['code', t('mindgames.qcode'), t('mindgames.qcode_lead'), '/play/qcode', ''],
        ['type', t('mindgames.words'), t('mindgames.words_lead'), '/play/words', ''],
        ['grid', t('play.wg_title'), t('mindgames.wordgrid_lead'), '/play/wordgrid', ($wgBest = $profile ? wg_best($profile) : null) !== null ? t('play.wg_best', ['n' => $wgBest]) : ''],
        ['globe', t('mindgames.qlang'), t('mindgames.qlang_lead'), '/play/qlang', ''],
        ['trophy', t('mindgames.leagues'), t('mindgames.leagues_lead'), '/play/leagues', ''],
    ]; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mindgames.hub_title')) ?></h2><p class="muted"><?= e(t('mindgames.hub_lead')) ?></p></section>
  <section class="panel panel--hero" aria-labelledby="mg-olympiad">
    <div><h2 class="panel__title" id="mg-olympiad"><?= icon('trophy') ?> <?= e(t('mindgames.olympiad')) ?></h2>
      <p class="muted"><?= e(t('mindgames.olympiad_lead')) ?></p>
      <p><small><?= e(t('mindgames.olympiad_stats', ['streak' => $streak, 'n' => count($contests)])) ?><?= $latest ? ' · ' . e(t('mindgames.olympiad_latest', ['name' => $latest['name'], 'score' => (float) $latest['score']])) : '' ?></small></p></div>
    <p class="form-actions"><a class="btn btn--primary" href="/learn/olympiad"><?= e(t('mindgames.olympiad_open')) ?></a></p>
  </section>
  <section class="panel panel--hero" aria-labelledby="mg-cup">
    <div><h2 class="panel__title" id="mg-cup"><?= icon('trophy') ?> <?= e(t('play.cup_title')) ?></h2>
      <p class="muted"><?= e(t('mindgames.cup_lead')) ?></p>
      <?php if ($cup !== null): ?><p><small><?= e(t('play.cup_my_points', ['n' => $cup['points']])) ?> · <?= e(t('play.cup_events_short', ['s' => $cup['sprint'], 'w' => $cup['wordgrid'], 'p' => $cup['puzzles']])) ?></small></p><?php endif; ?></div>
    <p class="form-actions"><a class="btn btn--primary" href="/play/tournaments"><?= e(t('mindgames.cup_open')) ?></a></p>
  </section>
  <section class="panel" aria-labelledby="mg-games"><h2 class="panel__title" id="mg-games"><?= e(t('mindgames.games')) ?></h2>
    <div class="grid grid--3"><?php foreach ($games as [$ic, $name, $lead, $url, $meta]): ?>
      <div class="card"><h3 class="card__title"><?= icon($ic) ?> <?= e($name) ?></h3><p><?= e($lead) ?></p>
        <?php if ($meta !== ''): ?><p class="muted"><small><?= e($meta) ?></small></p><?php endif; ?>
        <p class="form-actions"><a class="btn btn--secondary btn--sm" href="<?= e($url) ?>"><?= e(t('mindgames.play')) ?><span class="visually-hidden"> — <?= e($name) ?></span></a></p></div>
    <?php endforeach; ?></div></section>
<?php });
