<?php
/**
 * IQSkool — Chess puzzles (/play/chess/puzzles?code=&from=): checkmate in one; any mating move solves it. List with solved
 * state, then one puzzle at a time with a hint. Roles: learner · Step 2.2 · Spec: includes/mindgames_functions.php mg_puzzle_try()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/play/chess/puzzles', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    $all = $profile ? mg_puzzles($profile) : [];
    $byCode = array_column($all, null, 'code');
    $p = $byCode[(string) ($_GET['code'] ?? '')] ?? null;
    if ($p === null) { ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('mindgames.hub_title')) ?></a> · <a href="/play/chess"><?= e(t('mindgames.chess')) ?></a></p>
    <h2 class="panel__title"><?= e(t('mindgames.puzzles')) ?></h2><p class="muted"><?= e(t('mindgames.puzzles_lead')) ?></p>
    <ul class="list-plain"><?php foreach ($all as $i => $pz): ?>
      <li class="row-card"><span><strong><?= e(($i + 1) . '. ' . $pz['theme']) ?></strong><br><small class="muted"><?= e(t('mindgames.puzzle_goal', ['side' => t('mindgames.side_' . chess_parse($pz['fen'])['turn'])])) ?></small></span>
        <span class="chips"><span class="chip<?= $pz['solved_at'] ? ' chip--win' : '' ?>"><?= e(t($pz['solved_at'] ? 'mindgames.solved' : 'mindgames.not_solved')) ?></span>
          <a class="btn btn--<?= $pz['solved_at'] ? 'secondary' : 'primary' ?> btn--sm" href="/play/chess/puzzles?code=<?= e(rawurlencode($pz['code'])) ?>"><?= e(t('mindgames.play')) ?></a></span></li>
    <?php endforeach; ?></ul></section>
<?php
        return;
    }
    $s = chess_parse($p['fen']);
    $result = $_SESSION['mg_puzzle'][$p['code']] ?? null;
    unset($_SESSION['mg_puzzle'][$p['code']]);
    $codes = array_keys($byCode);
    $next = $codes[array_search($p['code'], $codes, true) + 1] ?? null;
    $from = preg_match('/^[a-h][1-8]$/', (string) ($_GET['from'] ?? '')) ? (string) $_GET['from'] : ''; ?>
  <section class="panel" id="puzzle"><p class="eyebrow"><a href="/play/chess/puzzles"><?= e(t('mindgames.back_puzzles')) ?></a></p>
    <h2 class="panel__title"><?= e($p['theme']) ?></h2>
    <p><?= e(t('mindgames.puzzle_goal', ['side' => t('mindgames.side_' . $s['turn'])])) ?></p>
    <?php if ($result !== null): ?><p class="alert alert--<?= $result ? 'success' : 'warning' ?>" role="status"><?= e(t($result ? 'mindgames.puzzle_right' : 'mindgames.puzzle_wrong')) ?></p><?php endif; ?>
    <div class="grid grid--2">
      <div><?php view('partials/chess-board', ['state' => $s, 'color' => $s['turn'], 'select' => '/play/chess/puzzles?code=' . rawurlencode($p['code']) . '&from=', 'from' => $from,
          'action' => '/handlers/chess-puzzle-try', 'hidden' => ['code' => $p['code']], 'active' => !$result, 'last' => null]); ?></div>
      <div><details><summary><?= e(t('mindgames.hint')) ?></summary><p><?= e($p['hint']) ?></p></details>
        <p class="form-actions"><?php if ($next): ?><a class="btn btn--<?= $result ? 'primary' : 'secondary' ?>" href="/play/chess/puzzles?code=<?= e(rawurlencode($next)) ?>"><?= e(t('mindgames.next_puzzle')) ?></a><?php endif; ?>
          <a class="btn btn--ghost" href="/play/chess/puzzles"><?= e(t('mindgames.back_puzzles')) ?></a></p></div>
    </div></section>
<?php });
