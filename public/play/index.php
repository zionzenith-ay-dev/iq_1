<?php
/**
 * IQSkool — MindGames hub (/play), in five sections: Chess (games and puzzles), Word Duel (IQSkool's own word board
 * game against the computer), IQ Ninja (Q-Maths Quest, Q-Code Quest, word tiles, Word Grid, Q-Lang), League (the Weekly
 * Cup tournament and weekly XP leagues) and the Olympiad (the annual Olympiad and special competitions, plus the daily
 * challenge and practice rounds). No chat and no strangers (SG-05, SG-06).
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
    $contests = $profile ? ol_contests_grouped(ol_contests_for($profile)) : ['annual' => [], 'special' => [], 'practice' => []];
    $latest = $profile ? (ol_my_results($profile)[0] ?? null) : null;
    $streak = $profile ? ol_daily_streak($profile) : 0;
    $cup = $profile ? mg_cup_me($profile) : null;
    $duel = $profile ? wd_record($profile) : null;
    $wgBest = $profile ? wg_best($profile) : null;
    $ninja = [
        ['calc', t('mindgames.qmaths'), t('mindgames.qmaths_lead'), '/play/qmaths', t('mindgames.stars_total', ['n' => $stars])],
        ['code', t('mindgames.qcode'), t('mindgames.qcode_lead'), '/play/qcode', ''],
        ['type', t('mindgames.words'), t('mindgames.words_lead'), '/play/words', ''],
        ['grid', t('play.wg_title'), t('mindgames.wordgrid_lead'), '/play/wordgrid', $wgBest !== null ? t('play.wg_best', ['n' => $wgBest]) : ''],
        ['globe', t('mindgames.qlang'), t('mindgames.qlang_lead'), '/play/qlang', ''],
    ]; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mindgames.hub_title')) ?></h2><p class="muted"><?= e(t('mindgames.hub_lead')) ?></p>
    <nav aria-label="<?= e(t('mindgames.sections')) ?>"><p class="form-actions">
      <a class="chip" href="#mg-chess"><?= e(t('mindgames.chess')) ?></a> <a class="chip" href="#mg-duel"><?= e(t('play.wd_title')) ?></a> <a class="chip" href="#mg-ninja"><?= e(t('mindgames.ninja')) ?></a>
      <a class="chip" href="#mg-league"><?= e(t('mindgames.league')) ?></a> <a class="chip" href="#mg-olympiad"><?= e(t('mindgames.olympiad')) ?></a></p></nav></section>
  <div class="grid grid--2">
    <section class="panel" aria-labelledby="mg-chess"><h2 class="panel__title" id="mg-chess"><?= icon('chess') ?> <?= e(t('mindgames.chess')) ?></h2>
      <p><?= e(t('mindgames.chess_lead')) ?></p>
      <p class="muted"><small><?= e(($rating !== null ? t('mindgames.my_rating', ['r' => $rating]) . ' · ' : '') . t('mindgames.puzzles_solved', ['n' => $solved, 'total' => count($puzzles)])) ?></small></p>
      <p class="form-actions"><a class="btn btn--primary btn--sm" href="/play/chess"><?= e(t('mindgames.play')) ?><span class="visually-hidden"> — <?= e(t('mindgames.chess')) ?></span></a></p></section>
    <section class="panel" aria-labelledby="mg-duel"><h2 class="panel__title" id="mg-duel"><?= icon('grid') ?> <?= e(t('play.wd_title')) ?></h2>
      <p><?= e(t('mindgames.wordduel_lead')) ?></p>
      <?php if ($duel !== null): ?><p class="muted"><small><?= e(t('play.wd_record', $duel)) ?></small></p><?php endif; ?>
      <p class="form-actions"><a class="btn btn--primary btn--sm" href="/play/wordduel"><?= e(t('mindgames.play')) ?><span class="visually-hidden"> — <?= e(t('play.wd_title')) ?></span></a></p></section>
  </div>
  <section class="panel" aria-labelledby="mg-ninja"><h2 class="panel__title" id="mg-ninja"><?= icon('star') ?> <?= e(t('mindgames.ninja')) ?></h2>
    <p class="muted"><?= e(t('mindgames.ninja_lead')) ?></p>
    <div class="grid grid--3"><?php foreach ($ninja as [$ic, $name, $lead, $url, $meta]): ?>
      <div class="card"><h3 class="card__title"><?= icon($ic) ?> <?= e($name) ?></h3><p><?= e($lead) ?></p>
        <?php if ($meta !== ''): ?><p class="muted"><small><?= e($meta) ?></small></p><?php endif; ?>
        <p class="form-actions"><a class="btn btn--secondary btn--sm" href="<?= e($url) ?>"><?= e(t('mindgames.play')) ?><span class="visually-hidden"> — <?= e($name) ?></span></a></p></div>
    <?php endforeach; ?></div></section>
  <section class="panel" aria-labelledby="mg-league"><h2 class="panel__title" id="mg-league"><?= icon('trophy') ?> <?= e(t('mindgames.league')) ?></h2>
    <p class="muted"><?= e(t('mindgames.league_lead')) ?></p>
    <div class="grid grid--2">
      <div class="card"><h3 class="card__title"><?= e(t('play.cup_title')) ?></h3><p><?= e(t('mindgames.cup_lead')) ?></p>
        <?php if ($cup !== null): ?><p class="muted"><small><?= e(t('play.cup_my_points', ['n' => $cup['points']])) ?> · <?= e(t('play.cup_events_short', ['s' => $cup['sprint'], 'w' => $cup['wordgrid'], 'p' => $cup['puzzles']])) ?></small></p><?php endif; ?>
        <p class="form-actions"><a class="btn btn--primary btn--sm" href="/play/tournaments"><?= e(t('mindgames.cup_open')) ?></a></p></div>
      <div class="card"><h3 class="card__title"><?= e(t('mindgames.leagues')) ?></h3><p><?= e(t('mindgames.leagues_lead')) ?></p>
        <p class="form-actions"><a class="btn btn--secondary btn--sm" href="/play/leagues"><?= e(t('mindgames.leagues_open')) ?></a></p></div>
    </div></section>
  <section class="panel panel--hero" aria-labelledby="mg-olympiad">
    <div><h2 class="panel__title" id="mg-olympiad"><?= icon('trophy') ?> <?= e(t('mindgames.olympiad')) ?></h2>
      <p class="muted"><?= e(t('mindgames.olympiad_lead')) ?></p>
      <ul><li><?= e(t('mindgames.olympiad_annual', ['n' => count($contests['annual'])])) ?></li><li><?= e(t('mindgames.olympiad_special', ['n' => count($contests['special'])])) ?></li></ul>
      <p><small><?= e(t('mindgames.olympiad_stats', ['streak' => $streak, 'n' => count($contests['practice'])])) ?><?= $latest ? ' · ' . e(t('mindgames.olympiad_latest', ['name' => $latest['name'], 'score' => (float) $latest['score']])) : '' ?></small></p></div>
    <p class="form-actions"><a class="btn btn--primary" href="/learn/olympiad"><?= e(t('mindgames.olympiad_open')) ?></a></p>
  </section>
<?php });
