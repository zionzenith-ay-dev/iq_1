<?php
/**
 * IQSkool — MindGames hub (/play): chess against the computer, chess puzzles and Q-Maths Quest now; live games, leagues,
 * tournaments, Q-Code, word tiles and Q-Lang show when they arrive. No chat and no strangers (SG-05, SG-06).
 * Roles: learner · Step 2.2 · Spec: docs/ARCHITECTURE.md §8.5
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play', function (array $user): void {
    $profile = current_learner_profile();
    $rating = $profile ? mg_chess_rating($profile) : null;
    $puzzles = $profile ? mg_puzzles($profile) : [];
    $solved = count(array_filter($puzzles, fn ($p) => $p['solved_at'] !== null));
    $stars = $profile ? array_sum(array_column(qm_progress($profile), 'stars')) : 0; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('mindgames.hub_title')) ?></h2><p class="muted"><?= e(t('mindgames.hub_lead')) ?></p>
    <div class="grid grid--3">
      <div class="card"><h3 class="card__title"><?= icon('chess') ?> <?= e(t('mindgames.chess')) ?></h3><p><?= e(t('mindgames.chess_lead')) ?></p>
        <p class="muted"><small><?= $rating !== null ? e(t('mindgames.my_rating', ['r' => $rating])) . ' · ' : '' ?><?= e(t('mindgames.puzzles_solved', ['n' => $solved, 'total' => count($puzzles)])) ?></small></p>
        <p class="form-actions"><a class="btn btn--primary btn--sm" href="/play/chess"><?= e(t('mindgames.play')) ?></a> <a class="btn btn--secondary btn--sm" href="/play/chess/puzzles"><?= e(t('mindgames.puzzles')) ?></a></p></div>
      <div class="card"><h3 class="card__title"><?= icon('calc') ?> <?= e(t('mindgames.qmaths')) ?></h3><p><?= e(t('mindgames.qmaths_lead')) ?></p>
        <p class="muted"><small><?= e(t('mindgames.stars_total', ['n' => $stars])) ?></small></p>
        <p class="form-actions"><a class="btn btn--primary btn--sm" href="/play/qmaths"><?= e(t('mindgames.play')) ?></a></p></div>
      <?php foreach ([['qcode', 'Q-Code Quest', 'code', '3.3'], ['words', 'Word tiles', 'type', '3.3'], ['qlang', 'Q-Lang', 'globe', '3.3'], ['leagues', t('mindgames.coming_live'), 'trophy', '2.2']] as [$k, $name, $ic, $step]): ?>
        <div class="card"><h3 class="card__title"><?= icon($ic) ?> <?= e($k === 'leagues' ? 'Leagues and tournaments' : $name) ?></h3>
          <p class="muted"><?= e($k === 'leagues' ? $name : t('mindgames.coming', ['step' => dashboard_step_label($step)])) ?></p></div>
      <?php endforeach; ?></div></section>
<?php });
