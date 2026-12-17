<?php
/** IQSkool — word tiles (/play/words): today's seven tiles, make words, server-checked against the reviewed word list. Roles: learner · Step 3.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/words', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $today = gmdate('Y-m-d');
    $board = wt_board($today);
    $found = wt_found($profile, $today);
    $points = array_sum(array_column($found, 'points'));
    $flash = $_SESSION['wt_result'] ?? null;
    unset($_SESSION['wt_result']);
    $yesterday = wt_board(gmdate('Y-m-d', time() - 86400)); ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('type') ?> <?= e(t('play.words_title')) ?></h2>
    <p class="muted"><?= e(t('play.words_lead')) ?> <?= e(t('play.points_rule')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('play.tiles')) ?></h2>
    <p class="tiles"><span class="visually-hidden"><?= e(implode(' ', str_split(strtoupper($board['letters'])))) ?></span><?php foreach (str_split($board['letters']) as $ch): ?><span class="tile" aria-hidden="true"><?= e(strtoupper($ch)) ?></span><?php endforeach; ?></p>
    <?php if ($flash !== null): ?><p class="alert alert--<?= $flash['ok'] ? 'success' : 'warning' ?>" role="status"><?= e($flash['ok'] ? t('play.w_ok', ['word' => $flash['word'], 'n' => $flash['points']]) : t('play.w_reasons.' . $flash['reason'])) ?></p><?php endif; ?>
    <form class="inline-form" method="post" action="/handlers/words-try"><?= csrf_field() ?>
      <div class="field"><label for="wt-word"><?= e(t('play.word')) ?></label><input id="wt-word" name="word" maxlength="7" autocomplete="off" autocapitalize="none" spellcheck="false" required></div>
      <button class="btn btn--primary" type="submit"><?= e(t('play.try')) ?></button></form>
    <p class="muted"><?= e(t('play.score_line', ['points' => $points, 'max' => $board['max'], 'found' => count($found), 'total' => count($board['answers'])])) ?> · <?= e(t('play.all_tiles')) ?></p>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('play.found')) ?></h2>
    <?php if ($found === []): ?><p class="muted"><?= e(t('play.none_found')) ?></p><?php else: ?>
    <ul class="chips list-plain"><?php foreach ($found as $f): ?><li class="chip"><?= e($f['word']) ?> · <?= e(t('play.points', ['n' => $f['points']])) ?></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
  <section class="panel">
    <h2 class="panel__title"><?= e(t('play.yesterday')) ?> <small class="muted">(<?= e(strtoupper($yesterday['letters'])) ?>)</small></h2>
    <p><?= e(implode(', ', $yesterday['answers'])) ?></p>
  </section>
<?php });
