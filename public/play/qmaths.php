<?php
/**
 * IQSkool — Q-Maths Quest (/play/qmaths?world=&level=): five worlds × five levels of mental maths sized to the learner's age
 * band; ten typed answers a round, stars open the next level. Roles: learner · Step 2.2 · Spec: includes/games/qmaths_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/qmaths', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $progress = qm_progress($profile);
    $world = (string) ($_GET['world'] ?? '');
    $level = (int) ($_GET['level'] ?? 0);
    $result = $_SESSION['qm_result'] ?? null;
    unset($_SESSION['qm_result']);
    $starStr = fn (int $n): string => str_repeat('★', $n) . str_repeat('☆', 3 - $n);
    if (!qm_valid($world, $level)) { ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('mindgames.hub_title')) ?></a></p>
    <h2 class="panel__title"><?= e(t('mindgames.qmaths')) ?></h2><p class="muted"><?= e(t('mindgames.qmaths_lead')) ?></p></section>
  <?php foreach (QM_WORLDS as $w => $name): ?>
  <section class="panel" aria-labelledby="qm-<?= e($w) ?>"><h2 class="panel__title" id="qm-<?= e($w) ?>"><?= e(t('mindgames.world', ['world' => $name])) ?></h2>
    <ul class="qm-grid list-plain"><?php for ($l = 1; $l <= QM_LEVELS; $l++): $st = (int) ($progress[qm_level_code($w, $l)]['stars'] ?? 0); $open = qm_is_open($progress, $w, $l); ?>
      <li class="card"><strong><?= e(t('mindgames.level_n', ['n' => $l])) ?></strong><br>
        <span class="stars" aria-label="<?= e(t('mindgames.stars', ['n' => $st])) ?>"><?= e($starStr($st)) ?></span><br>
        <?php if ($open): ?><a class="btn btn--<?= $st ? 'secondary' : 'primary' ?> btn--sm" href="/play/qmaths?world=<?= e($w) ?>&amp;level=<?= e($l) ?>"><?= e(t('mindgames.play')) ?></a>
        <?php else: ?><small class="muted"><?= icon('lock') ?> <?= e(t('mindgames.locked')) ?></small><?php endif; ?></li>
    <?php endfor; ?></ul></section>
  <?php endforeach;
        return;
    }
    $back = '<a href="/play/qmaths">' . e(t('mindgames.back_worlds')) . '</a>';
    if ($result !== null && $result['code'] === qm_level_code($world, $level)) { ?>
  <section class="panel" id="qm-round"><p class="eyebrow"><?= $back ?></p>
    <h2 class="panel__title"><?= e(QM_WORLDS[$world] . ' · ' . t('mindgames.level_n', ['n' => $level])) ?></h2>
    <p class="alert alert--<?= $result['stars'] ? 'success' : 'warning' ?>" role="status"><?= e(t('mindgames.round_result', ['right' => $result['right'], 'total' => $result['total'], 'stars' => $result['stars']])) ?>
      <?= $result['unlocked'] ? ' ' . e(t('mindgames.unlocked')) : '' ?></p>
    <ul class="list-plain"><?php foreach ($result['results'] as $r): ?><li class="quiz-q <?= $r['correct'] ? 'is-correct' : 'is-wrong' ?>"><strong><?= e($r['q']) ?> = <?= e($r['given'] === '' ? '?' : $r['given']) ?></strong>
      <?php if (!$r['correct']): ?> · <?= e(t('mindgames.right_answer', ['a' => $r['a']])) ?><?php endif; ?></li><?php endforeach; ?></ul>
    <p class="form-actions"><a class="btn btn--primary" href="/play/qmaths?world=<?= e($world) ?>&amp;level=<?= e($level) ?>"><?= e(t('mindgames.play_again')) ?></a>
      <?php if ($result['stars'] && $level < QM_LEVELS): ?><a class="btn btn--secondary" href="/play/qmaths?world=<?= e($world) ?>&amp;level=<?= e($level + 1) ?>"><?= e(t('mindgames.level_n', ['n' => $level + 1])) ?></a><?php endif; ?></p></section>
<?php
        return;
    }
    $qs = qm_start($profile, $world, $level);
    if ($qs === null) {
        echo '<section class="panel"><p class="alert alert--warning">' . e(t('mindgames.locked')) . '</p><p>' . $back . '</p></section>';
        return;
    } ?>
  <section class="panel" id="qm-round"><p class="eyebrow"><?= $back ?></p>
    <h2 class="panel__title"><?= e(QM_WORLDS[$world] . ' · ' . t('mindgames.level_n', ['n' => $level])) ?></h2><p class="muted"><?= e(t('mindgames.round_lead')) ?></p>
    <?php view('partials/band-theme', ['target' => '#qm-round form']); ?>
    <form class="form" method="post" action="/handlers/qmaths-submit"><?= csrf_field() ?>
      <input type="hidden" name="world" value="<?= e($world) ?>"><input type="hidden" name="level" value="<?= e($level) ?>">
      <?php foreach ($qs as $i => $q): ?><div class="qm-q"><label class="field__label" for="qm-<?= e($i) ?>"><?= e(($i + 1) . '.  ' . $q['q'] . ' =') ?></label>
        <input class="field__input" id="qm-<?= e($i) ?>" name="a[<?= e($i) ?>]" inputmode="numeric" pattern="-?[0-9]*" autocomplete="off" aria-label="<?= e(t('mindgames.answer') . ' ' . ($i + 1)) ?>"></div><?php endforeach; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('mindgames.check_answers')) ?></button></div>
    </form></section>
<?php });
