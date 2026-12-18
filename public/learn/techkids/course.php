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
  <?php view('partials/tk-head', ['active' => 'courses', 'profile' => $profile, 'compact' => true, 'title' => $c['title']]);
    $media = lesson_media($module['media'] ?? []);   // PL-086: lesson map, colour-coded parts, challenge box, optional lesson files ?>
  <article class="panel lesson-body lesson" id="lesson" data-lesson data-got="<?= e(t('learner.lesson_got_it')) ?>" data-got-done="<?= e(t('learner.lesson_got_it_done')) ?>">
    <?php view('partials/band-theme', ['target' => '#lesson']); ?>
    <p class="eyebrow"><a href="/learn/techkids/course?slug=<?= e($slug) ?>"><?= e($c['title']) ?></a> · <?= e(t('learner.module_n', ['n' => $m + 1])) ?> · <?= e(t('learner.minutes', ['n' => $module['minutes']])) ?></p>
    <h2 class="panel__title"><?= e($module['title']) ?></h2>
    <nav class="lesson-map" aria-label="<?= e(t('learner.lesson_map')) ?>"><ol>
      <?php foreach ($module['lessons'] as $i => $l): ?><li><a href="#l-part-<?= e($i + 1) ?>"><?= e($l['heading']) ?></a></li><?php endforeach; ?>
      <li><a href="#l-challenge"><?= e(t('learner.challenge')) ?></a></li>
      <?php if ($media !== []): ?><li><a href="#lesson-files"><?= e(t('learner.lesson_files')) ?></a></li><?php endif; ?>
      <li><a href="#quiz"><?= e(t('learner.quiz')) ?></a></li></ol>
      <p class="lesson-map__progress" data-lesson-progress hidden><span data-lesson-count>0</span>/<span data-lesson-total>0</span> <?= e(t('learner.lesson_parts_done')) ?></p></nav>
    <?php foreach ($module['lessons'] as $i => $l): ?>
      <section class="lesson-box lesson-box--c<?= e($i % 4) ?>" id="l-part-<?= e($i + 1) ?>" data-lesson-step>
        <h3 class="lesson-box__head"><span class="lesson-box__num" aria-hidden="true"><?= e($i + 1) ?></span><span><span class="visually-hidden"><?= e(t('learner.lesson_part', ['n' => $i + 1])) ?>: </span><?= e($l['heading']) ?></span></h3>
        <?php foreach ($l['body'] as $p): ?><p><?= e($p) ?></p><?php endforeach; ?>
        <?php if (!empty($l['code'])): ?><p class="lesson-box__label"><?= icon('code') ?> <?= e(t('learner.lesson_code')) ?></p><pre class="code-block" tabindex="0" aria-label="<?= e(t('learner.lesson_code')) ?>"><code><?= e($l['code']) ?></code></pre><?php endif; ?>
      </section>
    <?php endforeach; ?>
    <section class="lesson-box lesson-box--challenge" id="l-challenge" data-lesson-step><h3 class="lesson-box__head"><?= icon('target') ?> <?= e(t('learner.challenge')) ?>: <?= e($module['challenge']['title']) ?></h3>
      <ol class="lesson-steps"><?php foreach ($module['challenge']['steps'] as $st): ?><li><?= e($st) ?></li><?php endforeach; ?></ol>
      <p class="lesson-answer"><strong><?= e(t('learner.challenge_check')) ?>:</strong> <?= e($module['challenge']['check']) ?></p>
      <p><a class="btn btn--secondary btn--sm" href="/learn/techkids/lab?new=1"><?= icon('terminal') ?> <?= e(t('learner.lesson_open_lab')) ?></a></p></section>
    <?php view('partials/lesson-media', ['media' => $media]); ?>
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
    $mods = techkids_modules($slug);   // PL-085: modules on the left; overview, outcomes, projects and price fold away on the right
    $pct = $content ? (int) round(100 * count($done) / count($content['modules'])) : 0; ?>
  <?php view('partials/tk-head', ['active' => 'courses', 'profile' => $profile, 'compact' => true, 'title' => $c['title']]); ?>
  <section class="tk-course-hero">
    <div class="tk-course-hero__img"><?php view('partials/photo', techkids_course_image($slug) + ['alt' => '', 'width' => 320, 'height' => 180, 'lazy' => false]); ?></div>
    <div class="tk-course-hero__facts"><p class="chips"><span class="chip chip--<?= e($c['tier']) ?>"><?= e(techkids_level_label($c)) ?></span>
        <span class="chip"><?= icon('users') ?> <?= e(t('learner.ages', ['min' => $c['min_age'], 'max' => $c['max_age']])) ?></span>
        <span class="chip"><?= icon('clock') ?> <?= e(t('learner.weeks', ['n' => $c['duration_weeks']])) ?></span>
        <span class="chip"><?= icon('layers') ?> <?= e(count($mods['modules'])) ?> <?= e(t('learner.modules')) ?></span></p>
      <?php if ($content): ?><div class="tk-course-hero__progress"><?= svg_progress($pct, t('learner.progress', ['pct' => $pct])) ?><strong><?= e(t('learner.progress', ['pct' => $pct])) ?></strong></div><?php endif; ?></div>
    <div class="tk-course-hero__buy"><p><?= $inc ? e(t('learner.tk_owned')) : t_money('learner.tk_taster', ['fee' => (int) ($c['fee_minor'] ?? 0)]) ?></p>
      <?php if (!$inc && $canBuy && $fee !== ''): ?><form method="post" action="/handlers/cart"><?= csrf_field() ?><input type="hidden" name="action" value="add"><input type="hidden" name="course" value="<?= e($slug) ?>"><input type="hidden" name="return" value="/cart">
        <button class="btn btn--primary btn--sm" type="submit"><?= icon('cart') ?> <?= e(t('learner.tk_add')) ?></button></form>
      <?php elseif (!$inc): ?><small class="muted"><?= e(t('learner.tk_ask_parent')) ?></small><?php endif; ?></div>
  </section>
  <div class="tk-course">
  <div class="tk-course__side tk-accs">
    <details class="tk-acc" open><summary><?= icon('book') ?> <?= e(t('learner.tk_overview')) ?></summary><div class="tk-acc__body">
      <p><?= e($c['summary']) ?></p>
      <dl class="tk-facts"><div><dt><?= e(t('learner.tk_level')) ?></dt><dd><?= e(techkids_level_label($c)) ?></dd></div>
        <div><dt><?= e(t('marketing.course.ages')) ?></dt><dd><?= e($c['min_age']) ?>–<?= e($c['max_age']) ?></dd></div>
        <div><dt><?= e(t('learner.tk_length')) ?></dt><dd><?= e(t('learner.weeks', ['n' => $c['duration_weeks']])) ?></dd></div>
        <div><dt><?= e(t('learner.tk_runs')) ?></dt><dd><?= e($c['runtime']) ?></dd></div></dl>
      <?php if (!$content): ?><p class="callout"><?= e(t('learner.outline_course')) ?></p><?php endif; ?></div></details>
    <details class="tk-acc"><summary><?= icon('target') ?> <?= e(t('learner.what_you_learn')) ?></summary><div class="tk-acc__body">
      <ul class="feature-list"><?php foreach ($outline['Learning outcomes'] ?? [] as $o): ?><li class="feature-list__item"><?= icon('check') ?><span><?= e($o) ?></span></li><?php endforeach; ?></ul></div></details>
    <?php if (!empty($outline['Projects (Kanban milestones)'])): ?><details class="tk-acc"><summary><?= icon('kanban') ?> <?= e(t('learner.projects')) ?></summary><div class="tk-acc__body">
      <ul class="feature-list"><?php foreach ($outline['Projects (Kanban milestones)'] as $p): ?><li class="feature-list__item"><?= icon('kanban') ?><span><?= e($p) ?></span></li><?php endforeach; ?></ul></div></details><?php endif; ?>
    <details class="tk-acc"><summary><?= icon('tag') ?> <?= e(t('learner.price_title')) ?></summary><div class="tk-acc__body">
      <ul class="feature-list">
        <li class="feature-list__item"><?= icon('gift') ?><span><strong><?= e(t('learner.price_free')) ?></strong> <?= e(t('learner.price_free_course')) ?></span></li>
        <?php if ($fee !== ''): ?><li class="feature-list__item"><?= icon('tag') ?><span><strong><?= t_money('learner.tk_fee', ['fee' => (int) $c['fee_minor']]) ?></strong> <?= e(t('learner.tk_fee_note')) ?></span></li><?php endif; ?>
      </ul>
      <?php if ($inc): ?><p class="alert alert--success"><?= e(t('learner.tk_owned')) ?></p><?php endif; ?></div></details>
  </div>
  <section class="panel tk-course__main"><h2 class="panel__title"><?= e(t('learner.modules')) ?></h2><ol class="list-plain">
    <?php foreach ($mods['modules'] as $i => $mod): $passed = isset($done[(string) $i]); $open = $content && techkids_can_open($profile, $c, $i); ?>
      <li class="topic-row"><span class="topic-row__num<?= $passed ? ' is-met' : '' ?>"><?= $passed ? icon('check') : e($i + 1) ?></span>
        <div class="topic-row__body"><div><h3><?= e($mod['title']) ?></h3>
          <?php if (!empty($mod['summary'])): ?><small class="muted"><?= e($mod['summary']) ?><?= !empty($mod['minutes']) ? ' · ' . e(t('learner.topic_desc_minutes', ['n' => $mod['minutes']])) : '' ?></small><?php endif; ?></div><div class="topic-row__actions">
          <?php if (!$content): ?><span class="chip chip--draw"><?= e(t('learner.topic_soon')) ?></span>
          <?php elseif (!$open): ?><span class="chip chip--<?= e($c['tier']) ?>"><?= icon('lock') ?> <?= e(t('learner.tk_locked_chip')) ?></span>
          <?php else: ?><?php if ($passed): ?><span class="chip chip--win"><?= e(t('learner.module_passed')) ?></span><?php endif; ?>
            <a class="btn btn--<?= $passed ? 'secondary' : 'primary' ?> btn--sm" href="/learn/techkids/course?slug=<?= e($slug) ?>&amp;m=<?= e($i) ?>"><?= e(t($passed ? 'learner.module_open' : 'learner.module_start')) ?></a><?php endif; ?>
        </div></div></li>
    <?php endforeach; ?></ol>
    <?php if (!empty($mods['coming_later'])): ?><h3><?= e(t('learner.coming_later')) ?></h3>
      <ul class="list-plain"><?php foreach ($mods['coming_later'] as $later): ?><li class="row-card"><span><?= icon('clock') ?> <?= e($later) ?></span><span class="chip chip--draw"><?= e(t('learner.topic_soon')) ?></span></li><?php endforeach; ?></ul><?php endif; ?></section>
  </div>
<?php });
