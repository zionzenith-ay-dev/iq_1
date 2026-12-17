<?php
/** IQSkool — Q-Code Quest (/play/qcode?world=&level=): program a robot with F, L, R and loops; the server replays every program. Roles: learner · Step 3.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/qcode', function (array $user): void {
    $profile = current_learner_profile();
    view('partials/mg-free-allowance', ['profile' => $profile, 'upgrade' => learner_upgrade_url($user, $profile, 'pro')]);
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $progress = qc_progress($profile);
    $world = (string) ($_GET['world'] ?? '');
    $n = (int) ($_GET['level'] ?? 0);
    $found = qc_level($world, $n);
    $starStr = fn (int $s): string => str_repeat('★', $s) . str_repeat('☆', 3 - $s);
    if ($found === null || !qc_is_open($progress, $world, $n)) { ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('code') ?> <?= e(t('play.qcode_title')) ?></h2><p class="muted"><?= e(t('play.qcode_lead')) ?></p></section>
  <?php foreach (qc_levels() as $w): ?>
  <section class="panel" aria-labelledby="qc-<?= e($w['code']) ?>"><h2 class="panel__title" id="qc-<?= e($w['code']) ?>"><?= e($w['title']) ?></h2>
    <p class="muted"><?= e(t('play.world_skill', ['skill' => $w['skill']])) ?></p>
    <ul class="qm-grid list-plain"><?php foreach ($w['levels'] as $i => $l): $code = "qcode:{$w['code']}:" . ($i + 1); $st = (int) ($progress[$code]['stars'] ?? 0); $open = qc_is_open($progress, $w['code'], $i + 1); ?>
      <li class="card"><strong><?= e(t('play.level_n', ['n' => $i + 1])) ?></strong><br><small><?= e($l['title']) ?></small><br>
        <span class="stars" aria-label="<?= e(t('play.stars', ['n' => $st])) ?>"><?= e($starStr($st)) ?></span><br>
        <?php if ($open): ?><a class="btn btn--<?= $st ? 'secondary' : 'primary' ?> btn--sm" href="/play/qcode?world=<?= e($w['code']) ?>&amp;level=<?= $i + 1 ?>"><?= e(t('play.play')) ?><span class="visually-hidden"> — <?= e($l['title']) ?></span></a>
        <?php else: ?><small class="muted"><?= icon('lock') ?> <?= e(t('play.locked')) ?></small><?php endif; ?></li>
    <?php endforeach; ?></ul></section>
  <?php endforeach;
        return;
    }
    [$w, $level] = $found;
    $result = $_SESSION['qc_result'] ?? null;
    unset($_SESSION['qc_result']);
    $result = $result !== null && $result['code'] === "qcode:$world:$n" ? $result : null;
    $path = [];
    foreach ((array) ($result['path'] ?? []) as [$pr, $pc]) {
        $path["$pr,$pc"] = true;
    } ?>
  <section class="panel"><p class="eyebrow"><a href="/play/qcode"><?= e(t('play.back_worlds')) ?></a></p>
    <h2 class="panel__title"><?= e($w['title'] . ' · ' . t('play.level_n', ['n' => $n]) . ' · ' . $level['title']) ?></h2>
    <p class="muted"><?= e(t('play.qcode_lead')) ?><?= $w['repeat'] ? ' ' . e(t('play.qcode_loops')) : '' ?></p>
    <?php if ($result !== null): ?><p class="alert alert--<?= isset($result['error']) ? 'warning' : ($result['outcome'] === 'solved' ? 'success' : 'warning') ?>" role="status">
      <?= e(isset($result['error']) ? t('play.errors.' . $result['error']) : ($result['outcome'] === 'solved' ? t('play.solved', ['stars' => $result['stars']]) : t('play.' . $result['outcome']))) ?></p><?php endif; ?>
    <table class="qcode-grid" aria-label="<?= e(t('play.grid_alt')) ?>"><tbody>
      <?php foreach ($level['grid'] as $ri => $row): ?><tr><?php foreach (str_split($row) as $ci => $ch): $cls = ['S' => 'start', 'G' => 'goal', '#' => 'wall'][$ch] ?? 'open'; $on = isset($path["$ri,$ci"]); ?>
        <td class="qcode-grid__cell qcode-grid__cell--<?= $cls ?><?= $on ? ' qcode-grid__cell--path' : '' ?>"><span class="visually-hidden"><?= e($cls === 'open' ? ($on ? t('play.cell_path') : '') : t('play.cell_' . $cls)) ?></span><?= $cls === 'start' ? '▶' : ($cls === 'goal' ? '⚑' : '') ?></td>
      <?php endforeach; ?></tr><?php endforeach; ?></tbody></table>
    <form class="form" method="post" action="/handlers/qcode-submit"><?= csrf_field() ?><input type="hidden" name="world" value="<?= e($world) ?>"><input type="hidden" name="level" value="<?= e($n) ?>">
      <div class="field"><label for="qc-prog"><?= e(t('play.program')) ?></label><input id="qc-prog" name="program" class="code-input" maxlength="<?= QC_MAX_PROGRAM ?>" autocomplete="off" spellcheck="false"
        value="<?= e((string) ($result['program'] ?? '')) ?>" aria-describedby="qc-par"></div>
      <p class="field__hint" id="qc-par"><?= e(t('play.par', ['n' => $level['par']])) ?></p>
      <button class="btn btn--primary" type="submit"><?= e(t('play.run')) ?></button></form>
  </section>
<?php });
