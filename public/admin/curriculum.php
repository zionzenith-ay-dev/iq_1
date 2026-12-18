<?php
/**
 * IQSkool — Curriculum manager (/admin/curriculum, PL-081): for a chosen class (Elementary class group or category)
 * and subject, every topic with its term in the subject diary. Staff can move a topic to another term or hide it
 * (cur_topic_settings) and switch a subject on or off (cur_subjects.active); the reviewed subject.json is not changed.
 * The public /curriculum page and the learner's StudyMate both follow these settings. MindGames level paths are listed
 * read-only (reviewed content files). Roles: admin · Step 1.1 · cur_topics_save(), cur_subject_set_active()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/curriculum', function (array $user): void {
    $c = 'curriculum';
    $classes = curriculum_classes();
    $key = isset($classes[$_GET['class'] ?? '']) ? (string) $_GET['class'] : array_key_first($classes);
    $class = $classes[$key];
    $subjects = cur_admin_subjects($class['level']);
    $codes = array_column($subjects, 'code');
    $code = in_array($_GET['subject'] ?? '', $codes, true) ? (string) $_GET['subject'] : ($codes[0] ?? '');
    $current = $code !== '' ? array_values(array_filter($subjects, fn ($s) => $s['code'] === $code))[0] : null;
    $view = $code !== '' ? cur_admin_topics($class['level'], $code, $class['stage']) : null;
    $url = fn (array $q): string => '/admin/curriculum?' . http_build_query($q); ?>
  <section class="panel"><h2 class="panel__title"><?= icon('book') ?> <?= e(t("$c.admin_title")) ?></h2><p class="muted"><?= e(t("$c.admin_lead")) ?></p>
    <nav class="tabs-nav" aria-label="<?= e(t("$c.class")) ?>">
      <?php foreach ($classes as $k => $cl): ?><a href="<?= e($url(['class' => $k])) ?>"<?= $k === $key ? ' aria-current="page"' : '' ?>><?= e($cl['label']) ?></a><?php endforeach; ?>
    </nav>
  </section>

  <div class="curm-grid">
  <section class="panel curm-subjects" aria-labelledby="curm-subj"><h2 class="panel__title" id="curm-subj"><?= e(t("$c.admin_subjects")) ?></h2>
    <ul class="curm-list">
      <?php foreach ($subjects as $s): $on = (int) $s['active'] === 1; ?>
      <li class="curm-item<?= $s['code'] === $code ? ' curm-item--current' : '' ?>">
        <a href="<?= e($url(['class' => $key, 'subject' => $s['code']])) ?>"<?= $s['code'] === $code ? ' aria-current="true"' : '' ?>><?= e($s['name']) ?></a>
        <span class="badge badge--<?= $on ? 'own' : 'muted' ?>"><?= e(t($on ? "$c.admin_on" : "$c.admin_off")) ?></span>
        <form method="post" action="/handlers/admin-curriculum"><?= csrf_field() ?>
          <input type="hidden" name="action" value="subject"><input type="hidden" name="class" value="<?= e($key) ?>"><input type="hidden" name="subject" value="<?= e($s['code']) ?>"><input type="hidden" name="active" value="<?= $on ? 0 : 1 ?>">
          <button class="btn btn--sm btn--ghost" type="submit" aria-label="<?= e(t($on ? "$c.admin_turn_off" : "$c.admin_turn_on") . ': ' . $s['name']) ?>"><?= e(t($on ? "$c.admin_turn_off" : "$c.admin_turn_on")) ?></button>
        </form>
      </li>
      <?php endforeach; ?>
    </ul>
  </section>

  <section class="panel curm-topics" aria-labelledby="curm-top">
    <?php if ($view === null): ?><h2 class="panel__title" id="curm-top"><?= e(t("$c.admin_topic")) ?></h2><?php view('partials/empty-state', ['text' => t("$c.no_subjects")]); else: ?>
    <h2 class="panel__title" id="curm-top"><?= e($view['title']) ?> <small class="muted">· <?= e($class['label']) ?></small></h2>
    <?php if ($current !== null && (int) $current['active'] !== 1): ?><p class="alert alert--warning"><?= e(t("$c.admin_off_note")) ?></p><?php endif; ?>
    <p><a href="<?= e('/curriculum?' . http_build_query(['class' => $key, 'subject' => $code])) ?>"><?= icon('link') ?> <?= e(t("$c.admin_view_public")) ?></a></p>
    <form method="post" action="/handlers/admin-curriculum"><?= csrf_field() ?>
      <input type="hidden" name="action" value="topics"><input type="hidden" name="class" value="<?= e($key) ?>"><input type="hidden" name="subject" value="<?= e($code) ?>">
      <div class="table-scroll" tabindex="0" role="region" aria-labelledby="curm-top"><table class="table">
        <thead><tr><th scope="col"><?= e(t("$c.admin_topic")) ?></th><th scope="col"><?= e(t("$c.admin_term")) ?></th><th scope="col"><?= e(t("$c.admin_hide")) ?></th></tr></thead>
        <tbody>
        <?php foreach ($view['topics'] as $i => $tp): $id = 'curm-' . $i; ?>
          <tr class="<?= $tp['hidden'] ? 'curm-row--hidden' : '' ?>">
            <th scope="row"><label for="<?= e($id) ?>"><?= e($tp['title']) ?></label>
              <?php if ($tp['term'] !== null): ?> <span class="badge badge--pro"><?= e(t("$c.admin_moved")) ?></span><?php endif; ?>
              <?php if ($tp['hidden']): ?> <span class="badge badge--muted"><?= e(t("$c.admin_hidden")) ?></span><?php endif; ?></th>
            <td><select id="<?= e($id) ?>" name="term[<?= e($tp['code']) ?>]">
              <option value=""><?= e(t("$c.admin_as_reviewed", ['n' => $tp['default_term']])) ?></option>
              <?php for ($n = 1; $n <= SM_DIARY_TERMS; $n++): ?><option value="<?= $n ?>"<?= $tp['term'] === $n ? ' selected' : '' ?>><?= e(t("$c.term", ['n' => $n])) ?></option><?php endfor; ?>
            </select></td>
            <td><input type="checkbox" name="hidden[]" value="<?= e($tp['code']) ?>" aria-label="<?= e(t("$c.admin_hide") . ': ' . $tp['title']) ?>"<?= $tp['hidden'] ? ' checked' : '' ?>></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table></div>
      <button class="btn btn--primary" type="submit"><?= e(t("$c.admin_save")) ?></button>
    </form>
    <?php endif; ?>
  </section>
  </div>

  <section class="panel" aria-labelledby="curm-mg"><h2 class="panel__title" id="curm-mg"><?= icon('puzzle') ?> <?= e(t("$c.admin_mg")) ?></h2><p class="muted"><?= e(t("$c.admin_mg_lead")) ?></p>
    <ul class="curm-games">
      <?php foreach (CUR_MG_GAMES as $g): $mg = curriculum_mindgame($g); if ($mg === null) { continue; } ?>
      <li><a href="<?= e('/curriculum?' . http_build_query(['tab' => 'mindgames', 'game' => $g])) ?>"><strong><?= e(t("$c.game_" . str_replace('-', '_', $g))) ?></strong>
        <small><?php foreach ($mg['tracks'] as $tr): ?><?= e($tr['title']) ?>: <?= count($tr['levels']) ?> · <?php endforeach; ?><?= e(t("$c.levels_n", ['n' => array_sum(array_map(fn ($tr) => count($tr['levels']), $mg['tracks']))])) ?></small></a></li>
      <?php endforeach; ?>
    </ul>
  </section>
<?php });
