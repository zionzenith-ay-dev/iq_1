<?php
/**
 * IQSkool — TechKids course (/learn/techkids/course?slug=&m=): overview (outcomes, modules, projects) or one module
 * (lessons with code, a challenge and a 3-question quiz). Module 1 free; the rest open once the course is bought — TechKids
 * courses are premium add-ons with a one-off fee (cart: /handlers/cart → /cart → /checkout?type=cart).
 * Roles: learner · Step 1.3
 */
declare(strict_types=1);

require __DIR__ . '/../../../includes/bootstrap.php';

dashboard_page('/learn/techkids/course', function (array $user): void {
    $profile = current_learner_profile();
    $slug = (string) ($_GET['slug'] ?? '');
    $c = techkids_course($slug);
    if ($c === null) {
        echo '<section class="panel"><p>' . e(t('learner.course_missing')) . '</p><a class="btn btn--secondary" href="/learn/techkids">' . e(t('learner.all_courses')) . '</a></section>';
        return;
    }
    $content = techkids_content($slug);
    $outline = techkids_outline($slug);
    $en = $profile ? (techkids_enrollments_for($profile['id'])[$slug] ?? null) : null;
    $done = $en['completed_modules'] ?? [];
    $inc = techkids_included($profile, $c);
    $canBuy = learner_upgrade_url($user, $profile, (string) $c['tier']) !== null;   // an adult learner buying for themselves
    $fee = techkids_fee_label($c['fee_minor'] ?? null);
    $m = isset($_GET['m']) ? (int) $_GET['m'] : null;
    $module = $m !== null ? ($content['modules'][$m] ?? null) : null;

    if ($module !== null && techkids_can_open($profile, $c, $m)) {
        $result = $_SESSION['tk_result'][$slug][$m] ?? null;
        unset($_SESSION['tk_result'][$slug][$m]);
        $hasNext = isset($content['modules'][$m + 1]); ?>
  <article class="panel lesson-body" id="lesson">
    <?php view('partials/band-theme', ['target' => '#lesson']); ?>
    <p class="eyebrow"><a href="/learn/techkids/course?slug=<?= e($slug) ?>"><?= e($c['title']) ?></a> · <?= e(t('learner.module_n', ['n' => $m + 1])) ?> · <?= e(t('learner.minutes', ['n' => $module['minutes']])) ?></p>
    <h2 class="panel__title"><?= e($module['title']) ?></h2>
    <?php foreach ($module['lessons'] as $l): ?><h3><?= e($l['heading']) ?></h3><?php foreach ($l['body'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
      <?php if (!empty($l['code'])): ?><pre class="code-block"><code><?= e($l['code']) ?></code></pre><?php endif; ?><?php endforeach; ?>
    <div class="callout"><h3><?= icon('target') ?> <?= e(t('learner.challenge')) ?>: <?= e($module['challenge']['title']) ?></h3>
      <ol class="lesson-steps"><?php foreach ($module['challenge']['steps'] as $st): ?><li><?= e($st) ?></li><?php endforeach; ?></ol>
      <p><strong><?= e(t('learner.challenge_check')) ?>:</strong> <?= e($module['challenge']['check']) ?></p></div>
  </article>
  <section class="panel" id="quiz"><h2 class="panel__title"><?= e(t('learner.quiz')) ?></h2>
    <?php if ($result): ?><div class="alert alert--<?= $result['passed'] ? 'success' : 'warning' ?>" role="status"><?= e(t($result['passed'] ? 'learner.quiz_passed' : 'learner.quiz_failed', ['correct' => $result['correct'], 'total' => $result['total']])) ?></div>
      <?php if (!empty($result['course_completed'])): ?><p class="alert alert--success"><?= e(t('learner.course_done')) ?></p><?php endif; ?>
    <?php else: ?><p class="muted"><?= e(t('learner.quiz_lead')) ?></p><?php endif; ?>
    <form class="form" method="post" action="/handlers/techkids-quiz-submit"><?= csrf_field() ?>
      <input type="hidden" name="slug" value="<?= e($slug) ?>"><input type="hidden" name="m" value="<?= e($m) ?>">
      <?php foreach ($module['quiz'] as $qi => $q): $r = $result['results'][$qi] ?? null; ?>
        <fieldset class="quiz-q<?= $r ? ($r['correct'] ? ' is-correct' : ' is-wrong') : '' ?>"><legend><?= e(($qi + 1) . '. ' . $q['q']) ?></legend>
          <?php foreach ($q['options'] as $oi => $opt): ?><label class="check"><input type="radio" name="a[<?= e($qi) ?>]" value="<?= e($oi) ?>" required<?= $r && $r['given'] === $oi ? ' checked' : '' ?>><span><?= e($opt) ?></span></label><?php endforeach; ?>
          <?php if ($r): ?><p class="quiz-q__why"><strong><?= e(t($r['correct'] ? 'learner.correct' : 'learner.not_quite')) ?>.</strong> <?= e($q['explain']) ?></p><?php endif; ?></fieldset>
      <?php endforeach; ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t($result ? 'learner.try_again' : 'learner.check')) ?></button>
        <?php if ($hasNext && techkids_can_open($profile, $c, $m + 1)): ?><a class="btn btn--secondary" href="/learn/techkids/course?slug=<?= e($slug) ?>&amp;m=<?= e($m + 1) ?>"><?= e(t('learner.next_module')) ?></a><?php endif; ?>
        <a class="btn btn--ghost" href="/learn/techkids/course?slug=<?= e($slug) ?>"><?= e(t('learner.back_course')) ?></a></div>
    </form></section>
<?php
        return;
    }
    if ($module !== null) {   // locked module
        echo '<p class="alert alert--warning">' . t_money('learner.tk_locked', ['fee' => (int) $c['fee_minor']]) . '</p>';
    }
    $mods = techkids_modules($slug);
    $pct = $content ? (int) round(100 * count($done) / count($content['modules'])) : 0; ?>
  <section class="panel panel--hero">
    <div><p class="eyebrow"><span class="chip chip--<?= e($c['tier']) ?>"><?= e(techkids_level_label($c)) ?></span> <?= e(t('learner.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?> · <?= e(t('learner.weeks', ['n' => $c['duration_weeks']])) ?></p>
      <h2 class="panel__title"><?= e($c['title']) ?></h2><p class="muted"><?= e($c['summary']) ?></p>
      <p><small><?= e(t('learner.runtime')) ?>: <?= e($c['runtime']) ?></small></p></div>
    <div class="hero-stats"><?php if ($content): ?><?= svg_progress($pct, t('learner.progress', ['pct' => $pct])) ?><p><strong><?= e(t('learner.progress', ['pct' => $pct])) ?></strong></p><?php endif; ?>
      <p><?= $inc ? e(t('learner.tk_owned')) : t_money('learner.tk_taster', ['fee' => (int) ($c['fee_minor'] ?? 0)]) ?></p>
      <?php if (!$inc && $canBuy && $fee !== ''): ?><form method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="course" value="<?= e($slug) ?>"><input type="hidden" name="return" value="/cart">
        <button class="btn btn--primary btn--sm" type="submit"><?= icon('cart') ?> <?= e(t('learner.tk_add')) ?></button></form>
      <?php elseif (!$inc): ?><small class="muted"><?= e(t('learner.tk_ask_parent')) ?></small><?php endif; ?></div>
  </section>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.what_you_learn')) ?></h2>
    <ul class="feature-list"><?php foreach ($outline['Learning outcomes'] ?? [] as $o): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?></ul>
    <?php if (!$content): ?><div class="callout"><p><?= e(t('learner.outline_course')) ?></p></div><?php endif; ?></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.modules')) ?></h2><ol class="list-plain">
    <?php foreach ($mods['modules'] as $i => $mod): $passed = isset($done[(string) $i]); $open = $content && techkids_can_open($profile, $c, $i); ?>
      <li class="topic-row"><span class="topic-row__num<?= $passed ? ' is-met' : '' ?>"><?= $passed ? icon('check') : e($i + 1) ?></span>
        <div class="topic-row__body"><div><h3><?= e($mod['title']) ?></h3>
          <?php if (!empty($mod['summary'])): ?><small class="muted"><?= e($mod['summary']) ?><?= !empty($mod['minutes']) ? ' · ' . e(t('learner.topic_desc_minutes', ['n' => $mod['minutes']])) : '' ?></small><?php endif; ?></div><div class="topic-row__actions">
          <?php if (!$content): ?><span class="chip chip--draw"><?= e(t('learner.topic_soon')) ?></span>
          <?php elseif (!$open): ?><span class="chip chip--<?= e($c['tier']) ?>"><?= icon('lock') ?> <?= e(t('learner.tk_locked_chip')) ?></span>
          <?php else: ?><?php if ($passed): ?><span class="chip chip--win"><?= e(t('learner.module_passed')) ?></span><?php endif; ?>
            <a class="btn btn--<?= $passed ? 'secondary' : 'primary' ?> btn--sm" href="/learn/techkids/course?slug=<?= e($slug) ?>&amp;m=<?= e($i) ?>"><?= e(t($passed ? 'learner.module_open' : 'learner.module_start')) ?></a><?php endif; ?>
        </div></div></li>
    <?php endforeach; ?></ol></section>
  <section class="panel"><h2 class="panel__title"><?= e(t('learner.price_title')) ?></h2>
    <ul class="feature-list">
      <li class="feature-list__item"><?= icon('gift') ?><span><strong><?= e(t('learner.price_free')) ?></strong> <?= e(t('learner.price_free_course')) ?></span></li>
      <?php if ($fee !== ''): ?><li class="feature-list__item"><?= icon('tag') ?><span><strong><?= t_money('learner.tk_fee', ['fee' => (int) $c['fee_minor']]) ?></strong> <?= e(t('learner.tk_fee_note')) ?></span></li><?php endif; ?>
    </ul>
    <?php if ($inc): ?><p class="alert alert--success"><?= e(t('learner.tk_owned')) ?></p><?php endif; ?>
    <?php if (!empty($mods['coming_later'])): ?><h3><?= e(t('learner.coming_later')) ?></h3>
      <ul class="list-plain"><?php foreach ($mods['coming_later'] as $later): ?><li class="row-card"><span><?= icon('clock') ?> <?= e($later) ?></span><span class="chip chip--draw"><?= e(t('learner.topic_soon')) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  </section>
  <?php if (!empty($outline['Projects (Kanban milestones)'])): ?><section class="panel"><h2 class="panel__title"><?= e(t('learner.projects')) ?></h2>
    <ul class="feature-list"><?php foreach ($outline['Projects (Kanban milestones)'] as $p): ?><li class="feature-list__item"><?= icon('kanban') ?><span><?= e($p) ?></span></li><?php endforeach; ?></ul></section><?php endif; ?>
<?php });
