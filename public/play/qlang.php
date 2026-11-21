<?php
/** IQSkool — Q-Lang (/play/qlang?deck=…): language decks for the learner's band, eight-question rounds checked on the server. Roles: learner · Step 3.3 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/play/qlang', function (array $user): void {
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p>' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $decks = ql_decks((string) $profile['band']);
    $deck = isset($_GET['deck']) ? ql_deck((string) $_GET['deck']) : null;
    $deck = $deck !== null && in_array($profile['band'], $deck['bands'], true) ? $deck : null;
    $progress = ql_progress($profile);
    $starStr = fn (int $s): string => str_repeat('★', $s) . str_repeat('☆', 3 - $s);
    if ($deck === null): ?>
  <section class="panel"><p class="eyebrow"><a href="/play"><?= e(t('play.back_hub')) ?></a></p>
    <h2 class="panel__title"><?= icon('globe') ?> <?= e(t('play.qlang_title')) ?></h2><p class="muted"><?= e(t('play.qlang_lead')) ?></p>
    <p class="field__hint"><?= e(t('play.speaking_note')) ?></p></section>
  <section class="panel">
    <?php if ($decks === []): ?><p class="muted"><?= e(t('play.no_decks')) ?></p><?php endif; ?>
    <ul class="list-plain"><?php foreach ($decks as $d): $st = (int) ($progress[$d['code']]['stars'] ?? 0); ?>
      <li class="row-card"><span><strong><?= e($d['title']) ?></strong> <span class="stars" aria-label="<?= e(t('play.stars', ['n' => $st])) ?>"><?= e($starStr($st)) ?></span>
        <br><small class="muted"><?= e(t('play.cards', ['n' => count($d['cards'])])) ?><?= isset($progress[$d['code']]) ? ' · ' . e(t('play.best', ['n' => $progress[$d['code']]['best_score']])) : '' ?><?= !$d['reviewed'] ? ' · ' . e(t('play.draft_note')) : '' ?></small></span>
        <a class="btn btn--primary btn--sm" href="/play/qlang?deck=<?= e($d['code']) ?>"><?= e(t('play.start_round')) ?><span class="visually-hidden"> — <?= e($d['title']) ?></span></a></li>
    <?php endforeach; ?></ul>
  </section>
    <?php return; endif;
    $result = $_SESSION['ql_result'] ?? null;
    unset($_SESSION['ql_result']);
    $seed = random_int(1, 2_000_000_000);
    $round = ql_round($deck, $seed); ?>
  <section class="panel"><p class="eyebrow"><a href="/play/qlang"><?= e(t('play.back_decks')) ?></a></p>
    <h2 class="panel__title"><?= e($deck['title']) ?></h2>
    <?php if (!$deck['reviewed']): ?><p class="alert alert--warning"><?= e(t('play.draft_note')) ?></p><?php endif; ?>
    <?php if ($result !== null && $result['deck'] === $deck['code']): ?>
      <p class="alert alert--<?= $result['stars'] ? 'success' : 'warning' ?>" role="status"><?= e(t('play.round_result', ['right' => $result['right'], 'total' => $result['total'], 'stars' => $result['stars']])) ?></p>
      <ul class="list-plain"><?php foreach ($result['review'] as $rv): if (!$rv['ok']): ?><li class="row-card"><span><strong lang="<?= e($deck['language']) ?>"><?= e($rv['front']) ?></strong></span><span><?= e(t('play.right_answer', ['answer' => $rv['answer']])) ?></span></li><?php endif; endforeach; ?></ul>
    <?php endif; ?>
    <form class="form" method="post" action="/handlers/qlang-submit"><?= csrf_field() ?><input type="hidden" name="deck" value="<?= e($deck['code']) ?>"><input type="hidden" name="seed" value="<?= e($seed) ?>">
      <p><?= e($deck['prompt']) ?></p>
      <?php foreach ($round as $i => $q): ?>
        <fieldset class="role-picker"><legend><?= e(t('play.question_n', ['n' => $i + 1])) ?>: <strong lang="<?= e($deck['language']) ?>"><?= e($q['front']) ?></strong></legend>
          <?php foreach ($q['options'] as $j => $o): ?><label class="role-option"><input type="radio" name="a[<?= $i ?>]" value="<?= e($o) ?>" required><span><?= e($o) ?></span></label><?php endforeach; ?>
        </fieldset>
      <?php endforeach; ?>
      <button class="btn btn--primary" type="submit"><?= e(t('play.check')) ?></button></form>
  </section>
<?php });
