<?php
/**
 * IQSkool — My Studybox (/learn/studybox?tab=planner|diary|capacity|forum|roadmap, PL-080). Replaces "My roadmap" in
 * the menu (the roadmap is its last tab). Planner: a week strip of study sessions with study modes suited to the
 * learner's category, reminders and a planned-vs-done tracker by mode. My Diary: objectives, challenges, special
 * study moments and targets. Capacity Builder: skills, talents, hobbies and projects with progress and the next step.
 * Study Forum: pre-moderated questions and answers within the learner's category (first names only).
 * Forms post to /handlers/studybox. The right sidebar shows the learner card. Roles: learner (Pro and above) · Step 1.2
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/learn/studybox', function (array $user): void {
    $b = 'studybox';
    $profile = current_learner_profile();
    if ($profile === null) {
        echo '<section class="panel"><p class="muted">' . e(t('learner.no_profile')) . '</p></section>';
        return;
    }
    $level = sm_learner_level($profile);
    $tabs = array_keys(t_list("$b.tabs"));
    $tab = in_array($_GET['tab'] ?? '', $tabs, true) ? (string) $_GET['tab'] : 'planner';
    $thisMonday = date('Y-m-d', strtotime('monday this week', strtotime(gmdate('Y-m-d'))));
    $week = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['week'] ?? '')) ? date('Y-m-d', strtotime('monday this week', strtotime((string) $_GET['week']))) : $thisMonday;
    $tracker = sb_tracker($profile['id'], $level, $thisMonday);
    $modes = sb_modes($level);
    $subjects = sm_subjects($level);
    $subjectName = array_column($subjects, 'name', 'code');
    [$errors, $old] = form_state('studybox');
    dashboard_rail(sm_learner_rail($profile, $level));
    $field = fn (string $k, string $def = '') => e((string) ($old[$k] ?? $def)); ?>
  <section class="sb-hero sm-hero sm-hero--<?= e($level) ?>">
    <div class="sm-hero__text">
      <p class="sm-hero__tag"><?= icon('kanban') ?> <?= e(t("$b.hero_tag")) ?></p>
      <h2 class="sm-hero__title"><?= e(t("$b.title")) ?></h2>
      <p class="sm-hero__line"><?= e(t("$b.hero_line")) ?></p>
    </div>
    <div class="sb-ring" role="img" aria-label="<?= e(t("$b.week_done", ['done' => $tracker['done'], 'planned' => $tracker['planned']])) ?>">
      <svg viewBox="0 0 36 36" aria-hidden="true"><circle class="sb-ring__track" cx="18" cy="18" r="15.9"/><?php if ($tracker['pct'] > 0): ?><circle class="sb-ring__bar" cx="18" cy="18" r="15.9" pathLength="100" stroke-dasharray="<?= $tracker['pct'] ?> 100"/><?php endif; ?></svg>
      <span><strong><?= $tracker['pct'] ?>%</strong><small><?= e(t("$b.this_week")) ?></small></span>
    </div>
  </section>

  <nav class="sb-tabs" aria-label="<?= e(t("$b.title")) ?>">
    <?php foreach (t_list("$b.tabs") as $k => $label): ?>
      <a href="/learn/studybox?tab=<?= e($k) ?>"<?= $k === $tab ? ' aria-current="page"' : '' ?>><?= icon(t("$b.tab_icons.$k")) ?> <?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <?php foreach ($errors as $msg): ?><p class="alert alert--warning" role="alert"><?= e($msg) ?></p><?php endforeach; ?>

  <?php if ($tab === 'planner'):
    $items = sb_planner($profile['id'], $week, 7);
    $byDay = [];
    foreach ($items as $it) {
        $byDay[$it['planned_for']][] = $it;
    }
    $prev = date('Y-m-d', strtotime("$week -7 days"));
    $next = date('Y-m-d', strtotime("$week +7 days")); ?>
  <div class="sb-grid sb-grid--planner">
    <section class="panel sb-week" aria-labelledby="sb-week-h">
      <div class="sb-week__head">
        <h2 class="panel__title" id="sb-week-h"><?= icon('calendar') ?> <?= e($week === $thisMonday ? t("$b.planner_title") : format_date($week) . ' – ' . format_date(date('Y-m-d', strtotime("$week +6 days")))) ?></h2>
        <span class="sb-week__nav"><a class="btn btn--ghost btn--sm" href="/learn/studybox?tab=planner&amp;week=<?= e($prev) ?>">‹ <?= e(t("$b.prev_week")) ?></a>
          <?php if ($week !== $thisMonday): ?><a class="btn btn--ghost btn--sm" href="/learn/studybox?tab=planner"><?= e(t("$b.this_week")) ?></a><?php endif; ?>
          <a class="btn btn--ghost btn--sm" href="/learn/studybox?tab=planner&amp;week=<?= e($next) ?>"><?= e(t("$b.next_week")) ?> ›</a></span>
      </div>
      <ol class="sb-days">
        <?php for ($i = 0; $i < 7; $i++): $day = date('Y-m-d', strtotime("$week +$i days")); $isToday = $day === gmdate('Y-m-d'); ?>
          <li class="sb-day<?= $isToday ? ' sb-day--today' : '' ?>">
            <p class="sb-day__name"><strong><?= e(date('D', strtotime($day))) ?></strong> <?= e(date('j M', strtotime($day))) ?><?= $isToday ? '<br><span class="sb-chip">' . e(t("$b.today")) . '</span>' : '' ?></p>
            <div class="sb-day__items">
            <?php if (empty($byDay[$day])): ?><p class="sb-day__empty"><?= e(t("$b.nothing_planned")) ?></p><?php endif; ?>
            <?php foreach ($byDay[$day] ?? [] as $it): ?>
              <article class="sb-item sb-item--<?= e($it['status']) ?> sb-mode--<?= e($it['mode']) ?>">
                <p class="sb-item__top"><span class="sb-chip"><?= e(t("$b.modes.{$it['mode']}.name")) ?></span><?php if ($it['start_time']): ?><span><?= icon('clock') ?> <?= e(substr((string) $it['start_time'], 0, 5)) ?></span><?php endif; ?><span><?= e(t("$b.minutes_n", ['n' => $it['minutes']])) ?></span><?php if ($it['remind_at']): ?><span title="<?= e(t("$b.f_remind")) ?>"><?= icon('bell') ?></span><?php endif; ?></p>
                <h3 class="sb-item__title"><?= e($it['title']) ?></h3>
                <?php if ($it['subject_code']): ?><p class="sb-item__subject"><?= e($subjectName[$it['subject_code']] ?? $it['subject_code']) ?></p><?php endif; ?>
                <div class="sb-item__actions">
                  <?php if ($it['status'] === 'planned'): ?>
                    <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="plan_set"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><input type="hidden" name="status" value="done"><input type="hidden" name="week" value="<?= e($week) ?>">
                      <button class="btn btn--primary btn--sm" type="submit"><?= icon('check') ?> <?= e(t("$b.mark_done")) ?><span class="visually-hidden"> · <?= e($it['title']) ?></span></button></form>
                    <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="plan_set"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><input type="hidden" name="status" value="skipped"><input type="hidden" name="week" value="<?= e($week) ?>">
                      <button class="btn btn--ghost btn--sm" type="submit"><?= e(t("$b.mark_skip")) ?><span class="visually-hidden"> · <?= e($it['title']) ?></span></button></form>
                  <?php else: ?>
                    <span class="sb-status"><?= e(t("$b.status.{$it['status']}")) ?></span>
                    <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="plan_set"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><input type="hidden" name="status" value="planned"><input type="hidden" name="week" value="<?= e($week) ?>">
                      <button class="btn btn--ghost btn--sm" type="submit"><?= e(t("$b.undo")) ?><span class="visually-hidden"> · <?= e($it['title']) ?></span></button></form>
                  <?php endif; ?>
                  <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="plan_delete"><input type="hidden" name="id" value="<?= e($it['id']) ?>"><input type="hidden" name="week" value="<?= e($week) ?>">
                    <button class="btn btn--ghost btn--sm sb-x" type="submit" aria-label="<?= e(t("$b.delete")) ?> · <?= e($it['title']) ?>"><?= icon('x') ?></button></form>
                </div>
              </article>
            <?php endforeach; ?>
            </div>
          </li>
        <?php endfor; ?>
      </ol>
    </section>

    <div class="sb-side">
      <section class="panel" aria-labelledby="sb-add-h">
        <h2 class="panel__title" id="sb-add-h"><?= icon('edit') ?> <?= e(t("$b.add_title")) ?></h2>
        <form class="sb-form" method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="plan_add"><input type="hidden" name="week" value="<?= e($week) ?>">
          <label class="gp-field"><span><?= e(t("$b.f_title")) ?></span><input name="title" required maxlength="160" placeholder="<?= e(t("$b.f_title_ph")) ?>" value="<?= $field('title') ?>"></label>
          <label class="gp-field"><span><?= e(t("$b.f_subject")) ?></span><select name="subject"><option value=""><?= e(t("$b.f_no_subject")) ?></option><?php foreach ($subjects as $s): ?><option value="<?= e($s['code']) ?>"<?= ($old['subject'] ?? '') === $s['code'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
          <fieldset class="sb-modes"><legend><?= e(t("$b.f_mode")) ?></legend>
            <?php foreach ($modes as $i => $m): ?><label class="sb-mode sb-mode--<?= e($m) ?>"><input type="radio" name="mode" value="<?= e($m) ?>"<?= ($old['mode'] ?? $modes[0]) === $m ? ' checked' : '' ?>><span><strong><?= e(t("$b.modes.$m.name")) ?></strong><small><?= e(t("$b.modes.$m.hint")) ?></small></span></label><?php endforeach; ?>
          </fieldset>
          <div class="gp-pair">
            <label class="gp-field"><span><?= e(t("$b.f_date")) ?></span><input type="date" name="date" required value="<?= $field('date', max($week, gmdate('Y-m-d'))) ?>"></label>
            <label class="gp-field"><span><?= e(t("$b.f_time")) ?></span><input type="time" name="time" value="<?= $field('time') ?>"></label>
          </div>
          <div class="gp-pair">
            <label class="gp-field"><span><?= e(t("$b.f_minutes")) ?></span><input type="number" name="minutes" min="5" max="600" step="5" value="<?= $field('minutes', '30') ?>"></label>
            <label class="gp-field"><span><?= e(t("$b.f_remind")) ?></span><select name="remind"><?php foreach (t_list("$b.remind") as $v => $label): ?><option value="<?= e((string) $v) ?>"<?= (string) ($old['remind'] ?? '') === (string) $v ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></label>
          </div>
          <button class="btn btn--primary btn--block" type="submit"><?= e(t("$b.add")) ?></button>
        </form>
      </section>
      <section class="panel" aria-labelledby="sb-tr-h">
        <h2 class="panel__title" id="sb-tr-h"><?= icon('trend') ?> <?= e(t("$b.tracker_title")) ?></h2>
        <p class="muted sb-small"><?= e(t("$b.tracker_help")) ?></p>
        <ul class="rail-track">
          <?php foreach ($tracker['modes'] as $m => $row): $pct = $row['planned'] ? (int) round(100 * $row['done'] / $row['planned']) : 0; ?>
            <li><span><?= e(t("$b.modes.$m.name")) ?><strong><?= e(t("$b.tracker_row", $row)) ?></strong></span><?= svg_meter($pct, 'mastery') ?></li>
          <?php endforeach; ?>
        </ul>
      </section>
      <section class="panel" aria-labelledby="sb-rem-h">
        <h2 class="panel__title" id="sb-rem-h"><?= icon('bell') ?> <?= e(t("$b.reminders_title")) ?></h2>
        <?php $rem = sb_reminders($profile['id']); if ($rem === []): ?><p class="muted sb-small"><?= e(t("$b.reminders_none")) ?></p><?php endif; ?>
        <ul class="rail-links"><?php foreach ($rem as $r): ?><li><?= icon('bell') ?> <span><strong><?= e($r['title']) ?></strong><br><small class="muted"><?= e(t("$b.reminder_at", ['time' => substr((string) $r['start_time'], 0, 5), 'date' => format_date((string) $r['planned_for'])])) ?></small></span></li><?php endforeach; ?></ul>
      </section>
    </div>
  </div>

  <?php elseif ($tab === 'diary'): $entries = sb_diary($profile['id'], null, 80); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('edit') ?> <?= e(t("$b.diary_title")) ?></h2><p class="muted"><?= e(t("$b.diary_lead")) ?></p>
    <form class="sb-form sb-form--inline" method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="diary_add">
      <label class="gp-field"><span><?= e(t("$b.f_kind")) ?></span><select name="kind"><?php foreach (t_list("$b.kinds") as $k => $kd): ?><option value="<?= e($k) ?>"<?= ($old['kind'] ?? '') === $k ? ' selected' : '' ?>><?= e($kd['one']) ?></option><?php endforeach; ?></select></label>
      <label class="gp-field sb-form__grow"><span><?= e(t("$b.f_body")) ?></span><input name="body" required maxlength="600" value="<?= $field('body') ?>"></label>
      <label class="gp-field"><span><?= e(t("$b.f_entry_date")) ?></span><input type="date" name="date" value="<?= $field('date', gmdate('Y-m-d')) ?>"></label>
      <button class="btn btn--primary" type="submit"><?= e(t("$b.diary_add")) ?></button>
    </form>
  </section>
  <div class="sb-cards">
    <?php foreach (t_list("$b.kinds") as $k => $kd): $list = array_values(array_filter($entries, fn ($x) => $x['kind'] === $k)); ?>
    <section class="sb-card sb-card--<?= e($k) ?>" aria-labelledby="sb-k-<?= e($k) ?>">
      <h2 class="sb-card__title" id="sb-k-<?= e($k) ?>"><?= icon($kd['icon']) ?> <?= e($kd['name']) ?> <span class="sb-count"><?= count($list) ?></span></h2>
      <p class="sb-card__hint"><?= e($kd['hint']) ?></p>
      <?php if ($list === []): ?><p class="muted sb-small"><?= e(t("$b.diary_none")) ?></p><?php endif; ?>
      <ul class="sb-entries"><?php foreach ($list as $en): ?>
        <li class="<?= $en['achieved_at'] ? 'is-achieved' : '' ?>"><p><?= e($en['body']) ?></p>
          <span class="sb-entry__meta"><small><?= e(format_date((string) $en['entry_date'])) ?></small>
            <?php if (in_array($k, ['target', 'objective'], true)): ?>
              <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="diary_achieve"><input type="hidden" name="id" value="<?= e($en['id']) ?>"><input type="hidden" name="achieved" value="<?= $en['achieved_at'] ? '0' : '1' ?>">
                <button class="btn btn--ghost btn--sm" type="submit"><?= $en['achieved_at'] ? icon('check') . ' ' . e(t("$b.achieved")) : e(t("$b.mark_achieved")) ?></button></form>
            <?php endif; ?>
            <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="diary_delete"><input type="hidden" name="id" value="<?= e($en['id']) ?>">
              <button class="btn btn--ghost btn--sm sb-x" type="submit" aria-label="<?= e(t("$b.delete")) ?>"><?= icon('x') ?></button></form></span></li>
      <?php endforeach; ?></ul>
    </section>
    <?php endforeach; ?>
  </div>

  <?php elseif ($tab === 'capacity'): $cap = sb_capacity($profile['id']); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('trophy') ?> <?= e(t("$b.capacity_title")) ?></h2><p class="muted"><?= e(t("$b.capacity_lead")) ?></p></section>
  <div class="sb-cards">
    <?php foreach (t_list("$b.cap_kinds") as $k => $kd): ?>
    <section class="sb-card sb-card--<?= e($k) ?>" aria-labelledby="sb-c-<?= e($k) ?>">
      <h2 class="sb-card__title" id="sb-c-<?= e($k) ?>"><?= icon($kd['icon']) ?> <?= e($kd['name']) ?> <span class="sb-count"><?= count($cap[$k]) ?></span></h2>
      <p class="sb-card__hint"><?= e($kd['hint']) ?></p>
      <?php if ($cap[$k] === []): ?><p class="muted sb-small"><?= e(t("$b.cap_none")) ?></p><?php endif; ?>
      <ul class="sb-entries"><?php foreach ($cap[$k] as $c): ?>
        <li><p><strong><?= e($c['title']) ?></strong><?= $c['notes'] ? '<br><small class="muted">' . e($c['notes']) . '</small>' : '' ?></p>
          <span class="sb-cap__pct"><?= svg_meter((int) $c['progress_pct'], 'adv', $c['title'] . ' ' . (int) $c['progress_pct'] . '%') ?><b><?= (int) $c['progress_pct'] ?>%</b></span>
          <?php if ($c['next_step']): ?><p class="sb-small"><?= icon('chevron') ?> <?= e(t("$b.cap_next", ['step' => $c['next_step']])) ?></p><?php endif; ?>
          <details class="sb-edit"><summary><?= e(t("$b.cap_save")) ?><span class="visually-hidden"> · <?= e($c['title']) ?></span></summary>
            <form class="sb-form" method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="cap_update"><input type="hidden" name="id" value="<?= e($c['id']) ?>">
              <label class="gp-field"><span><?= e(t("$b.f_progress")) ?></span><input type="number" name="pct" min="0" max="100" step="5" value="<?= (int) $c['progress_pct'] ?>"></label>
              <label class="gp-field"><span><?= e(t("$b.f_next")) ?></span><input name="next_step" maxlength="200" value="<?= e((string) $c['next_step']) ?>"></label>
              <span class="sb-item__actions"><button class="btn btn--primary btn--sm" type="submit"><?= e(t("$b.cap_save")) ?></button></span>
            </form>
            <form method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="cap_delete"><input type="hidden" name="id" value="<?= e($c['id']) ?>"><button class="btn btn--ghost btn--sm" type="submit"><?= e(t("$b.delete")) ?></button></form>
          </details></li>
      <?php endforeach; ?></ul>
      <details class="sb-edit"><summary>+ <?= e(t("$b.cap_add")) ?> <?= e(mb_strtolower($kd['one'])) ?></summary>
        <form class="sb-form" method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="cap_add"><input type="hidden" name="kind" value="<?= e($k) ?>">
          <label class="gp-field"><span><?= e(t("$b.f_cap_title")) ?></span><input name="title" required maxlength="120"></label>
          <label class="gp-field"><span><?= e(t("$b.f_notes")) ?></span><input name="notes" maxlength="500"></label>
          <label class="gp-field"><span><?= e(t("$b.f_next")) ?></span><input name="next_step" maxlength="200"></label>
          <button class="btn btn--primary btn--sm" type="submit"><?= e(t("$b.cap_add")) ?></button>
        </form></details>
    </section>
    <?php endforeach; ?>
  </div>

  <?php elseif ($tab === 'forum'): $subject = in_array($_GET['subject'] ?? '', array_keys($subjectName), true) ? (string) $_GET['subject'] : ''; $threads = sb_forum($level, $profile['id'], $subject); ?>
  <div class="sb-grid sb-grid--forum">
    <section class="panel" aria-labelledby="sb-f-h">
      <div class="sb-week__head"><h2 class="panel__title" id="sb-f-h"><?= icon('message') ?> <?= e(t("$b.forum_title")) ?></h2>
        <form class="sb-filter" method="get" action="/learn/studybox"><input type="hidden" name="tab" value="forum">
          <label class="visually-hidden" for="sb-fs"><?= e(t("$b.forum_filter")) ?></label>
          <select id="sb-fs" name="subject"><option value=""><?= e(t("$b.forum_all")) ?></option><?php foreach ($subjects as $s): ?><option value="<?= e($s['code']) ?>"<?= $subject === $s['code'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select>
          <button class="btn btn--ghost btn--sm" type="submit"><?= e(t("$b.forum_show")) ?></button></form></div>
      <p class="muted"><?= e(t("$b.forum_lead", ['level' => t("pricingv2.level_names.$level")])) ?></p>
      <?php if ($threads === []): ?><p class="sb-empty"><?= icon('message') ?> <?= e(t("$b.forum_none")) ?></p><?php endif; ?>
      <ul class="sb-threads"><?php foreach ($threads as $th): ?>
        <li class="sb-thread<?= $th['moderation'] === 'pending' ? ' is-pending' : '' ?>">
          <p class="sb-thread__meta"><span class="rail-card__avatar sb-av" aria-hidden="true"><?= e(mb_substr((string) $th['first_name'], 0, 1)) ?></span><strong><?= e((string) $th['first_name']) ?></strong>
            <?php if ($th['subject_code']): ?><span class="sb-chip"><?= e($subjectName[$th['subject_code']] ?? $th['subject_code']) ?></span><?php endif; ?>
            <small class="muted"><?= e(format_date(substr((string) $th['created_at'], 0, 10))) ?></small>
            <?php if ($th['moderation'] === 'pending'): ?><span class="sb-pending"><?= e(t("$b.forum_pending")) ?></span><?php endif; ?></p>
          <p class="sb-thread__body"><?= nl2br(e($th['body'])) ?></p>
          <?php if ($th['replies'] !== []): ?><ul class="sb-replies"><?php foreach ($th['replies'] as $r): ?>
            <li<?= $r['moderation'] === 'pending' ? ' class="is-pending"' : '' ?>><p class="sb-thread__meta"><strong><?= e((string) $r['first_name']) ?></strong><?php if ($r['moderation'] === 'pending'): ?> <span class="sb-pending"><?= e(t("$b.forum_pending")) ?></span><?php endif; ?></p><p><?= nl2br(e($r['body'])) ?></p></li>
          <?php endforeach; ?></ul><?php endif; ?>
          <?php if ($th['moderation'] === 'approved'): ?>
          <details class="sb-edit"><summary><?= e(t("$b.forum_reply")) ?></summary>
            <form class="sb-form" method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="forum_post"><input type="hidden" name="parent" value="<?= e($th['id']) ?>">
              <label class="gp-field"><span class="visually-hidden"><?= e(t("$b.forum_reply")) ?></span><textarea name="body" rows="3" required maxlength="1000" placeholder="<?= e(t("$b.forum_reply_ph")) ?>"></textarea></label>
              <button class="btn btn--primary btn--sm" type="submit"><?= e(t("$b.forum_post")) ?></button></form></details>
          <?php endif; ?>
        </li>
      <?php endforeach; ?></ul>
    </section>
    <div class="sb-side">
      <section class="panel" aria-labelledby="sb-ask-h">
        <h2 class="panel__title" id="sb-ask-h"><?= icon('help') ?> <?= e(t("$b.forum_ask")) ?></h2>
        <form class="sb-form" method="post" action="/handlers/studybox"><?= csrf_field() ?><input type="hidden" name="op" value="forum_post">
          <label class="gp-field"><span><?= e(t("$b.f_subject")) ?></span><select name="subject"><option value=""><?= e(t("$b.f_no_subject")) ?></option><?php foreach ($subjects as $s): ?><option value="<?= e($s['code']) ?>"<?= $subject === $s['code'] ? ' selected' : '' ?>><?= e($s['name']) ?></option><?php endforeach; ?></select></label>
          <label class="gp-field"><span><?= e(t("$b.forum_ask")) ?></span><textarea name="body" rows="4" required maxlength="1000" placeholder="<?= e(t("$b.forum_ask_ph")) ?>"><?= $field('body') ?></textarea></label>
          <button class="btn btn--primary btn--block" type="submit"><?= e(t("$b.forum_post")) ?></button>
        </form>
        <p class="sb-rules"><?= icon('shield') ?> <?= e(t("$b.forum_rules")) ?></p>
      </section>
    </div>
  </div>

  <?php else: ?>
  <section class="panel sb-roadmap"><h2 class="panel__title"><?= icon('map') ?> <?= e(t("$b.roadmap_title")) ?></h2><p class="muted"><?= e(t("$b.roadmap_lead")) ?></p>
    <a class="btn btn--primary" href="/learn/studymate/roadmap"><?= e(t("$b.roadmap_open")) ?></a></section>
  <?php endif; ?>
<?php });
