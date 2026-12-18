<?php
/**
 * IQSkool — Chess (/play/chess): start a game against the computer (three levels, either colour), continue or review
 * games, rating against the computer. Roles: learner · Step 2.2 · Spec: includes/mindgames_functions.php mg_chess_new()
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/play/chess', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-head', ['profile' => $profile, 'active' => 'chess', 'title' => t('mindgames.chess'), 'lead' => t('mindgames.chess_lead')]);
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    $games = $profile ? mg_chess_games($profile) : [];
    $rating = $profile ? mg_chess_rating($profile) : null; ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('mindgames.hub_title')) ?></a> · <a href="/play/chess/puzzles"><?= e(t('mindgames.puzzles')) ?></a></p>
    <h2 class="panel__title"><?= e(t('mindgames.new_game')) ?></h2>
    <?php if ($rating !== null): ?><p><?= e(t('mindgames.my_rating', ['r' => $rating])) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/chess-new"><?= csrf_field() ?>
      <fieldset class="field"><legend class="field__label"><?= e(t('mindgames.level')) ?></legend>
        <?php foreach (CHESS_LEVELS as $n => $lv): ?><label class="check"><input type="radio" name="level" value="<?= e($n) ?>"<?= $n === 1 ? ' checked' : '' ?>><span><?= e($lv['name']) ?></span></label><?php endforeach; ?></fieldset>
      <fieldset class="field"><legend class="field__label"><?= e(t('mindgames.color')) ?></legend>
        <label class="check"><input type="radio" name="color" value="w" checked><span><?= e(t('mindgames.white')) ?></span></label>
        <label class="check"><input type="radio" name="color" value="b"><span><?= e(t('mindgames.black')) ?></span></label></fieldset>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('mindgames.start_game')) ?></button></div>
    </form></section>
  <section class="panel" aria-labelledby="mg-games"><h2 class="panel__title" id="mg-games"><?= e(t('mindgames.my_games')) ?></h2>
    <?php if ($games === []): ?><p class="muted"><?= e(t('mindgames.games_none')) ?></p><?php else: ?>
    <ul class="list-plain"><?php foreach ($games as $g): $res = $g['result'] === null ? 'in_progress' : (str_starts_with((string) $g['result'], 'draw') ? 'result_draw' : 'result_' . $g['result']); ?>
      <li class="row-card"><span><strong><?= e(t('mindgames.vs_level', ['level' => CHESS_LEVELS[(int) $g['ai_level']]['name'] ?? ''])) ?></strong> · <?= e($g['learner_color'] === 'w' ? t('mindgames.side_w') : t('mindgames.side_b')) ?><br>
        <small class="muted"><?= e(format_date(substr((string) $g['started_at'], 0, 10))) ?></small></span>
        <span class="chips"><span class="chip<?= $res === 'result_won' ? ' chip--win' : ($res === 'in_progress' ? '' : ($res === 'result_draw' ? ' chip--draw' : ' chip--loss')) ?>"><?= e(t('mindgames.' . $res)) ?></span>
          <a class="btn btn--<?= $g['result'] === null ? 'primary' : 'secondary' ?> btn--sm" href="/play/chess/game?id=<?= e($g['id']) ?>"><?= e(t($g['result'] === null ? 'mindgames.continue' : 'mindgames.view')) ?></a></span></li>
    <?php endforeach; ?></ul><?php endif; ?></section>
<?php });
